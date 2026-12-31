<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class HubSsoAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.hub', [
            'url' => 'http://hub.test',
            'internal_url' => 'http://hub.internal',
            'client_id' => 'konstrukto',
            'client_secret' => 'test-secret',
            'session_lifetime_seconds' => 300,
            'admin_roles' => ['hub_superadmin'],
        ]);

        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('user_profiles');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('hub_user_id')->nullable()->unique();
            $table->json('hub_roles')->nullable();
            $table->timestamp('migration_verified_at')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('suffix')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('email')->unique();
            $table->string('zip_code')->nullable();
            $table->text('address')->nullable();
            $table->string('username')->unique();
            $table->string('password')->nullable();
            $table->string('role')->default('applicant');
            $table->string('avatar')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('approval_status')->default('approved');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('position')->nullable();
            $table->string('specialization')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->string('two_factor_secret')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('session_id')->unique();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('device_info')->nullable();
            $table->timestamp('login_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('logout_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->text('description')->nullable();
            $table->text('metadata')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });
    }

    public function test_login_redirects_to_hub_oauth_authorize_with_pkce(): void
    {
        $response = $this->get('/login');

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('http://hub.test/oauth/authorize?', $location);
        $this->assertStringContainsString('client_id=konstrukto', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertNotEmpty(session('oauth_state'));
        $this->assertNotEmpty(session('oauth_code_verifier'));
    }

    public function test_web_oauth_callback_provisions_applicant_by_default(): void
    {
        $hubUserId = (string) Str::uuid();

        Http::fake([
            'http://hub.internal/oauth/token' => Http::response([
                'access_token' => 'hub-token',
                'user' => [
                    'sub' => $hubUserId,
                    'hub_user_id' => $hubUserId,
                    'username' => 'juan',
                    'name' => 'Juan Dela Cruz',
                    'first_name' => 'Juan',
                    'last_name' => 'Dela Cruz',
                    'email' => 'juan@example.com',
                    'roles' => ['citizen'],
                    'credentials_version' => 1,
                    'status' => 'active',
                ],
            ]),
        ]);

        $response = $this->withSession([
            'oauth_state' => 'valid-state',
            'oauth_code_verifier' => str_repeat('a', 64),
        ])->get('/auth/sso/callback?code=auth-code&state=valid-state');

        $response->assertRedirect(route('applicant.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'hub_user_id' => $hubUserId,
            'email' => 'juan@example.com',
            'role' => 'applicant',
            'approval_status' => 'approved',
        ]);
    }

    public function test_mobile_webview_ticket_callback_logs_in_without_relogin(): void
    {
        $hubUserId = (string) Str::uuid();

        Http::fake([
            'http://hub.internal/oauth/ticket/exchange' => Http::response([
                'user' => [
                    'sub' => $hubUserId,
                    'hub_user_id' => $hubUserId,
                    'username' => 'mobile_citizen',
                    'name' => 'Maria Santos',
                    'first_name' => 'Maria',
                    'last_name' => 'Santos',
                    'email' => 'maria@example.com',
                    'roles' => ['citizen'],
                    'credentials_version' => 2,
                    'status' => 'active',
                ],
            ]),
        ]);

        $response = $this->get('/auth/sso-callback?ticket=one-time-ticket');

        $response->assertRedirect(route('applicant.dashboard'));
        $this->assertAuthenticated();
        $this->assertTrue((bool) session('hub_in_app_webview'));
        $this->assertSame(2, session('hub_credentials_version'));
    }

    public function test_admin_role_is_only_granted_to_configured_admins_and_staff_role_is_preserved(): void
    {
        $adminUuid = (string) Str::uuid();
        $staffUuid = (string) Str::uuid();

        $staff = User::create([
            'hub_user_id' => $staffUuid,
            'first_name' => 'Engr',
            'last_name' => 'Staff',
            'email' => 'staff@konstrukto.test',
            'username' => 'engr_staff',
            'role' => 'staff',
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);
        $staff->profile()->create(['position' => 'engineer']);

        Http::fake([
            'http://hub.internal/oauth/ticket/exchange' => Http::sequence()
                ->push([
                    'user' => [
                        'sub' => $adminUuid,
                        'hub_user_id' => $adminUuid,
                        'name' => 'Super Admin',
                        'email' => 'super@ligao.gov.ph',
                        'roles' => ['hub_superadmin'],
                        'credentials_version' => 1,
                    ],
                ])
                ->push([
                    'user' => [
                        'sub' => $staffUuid,
                        'hub_user_id' => $staffUuid,
                        'name' => 'Engr Staff',
                        'email' => 'staff@konstrukto.test',
                        'roles' => ['department_admin'],
                        'departments' => ['ENGINEERING'],
                        'department' => 'ENGINEERING',
                        'credentials_version' => 1,
                    ],
                ]),
        ]);

        $this->get('/auth/sso-callback?ticket=t1')->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('users', ['hub_user_id' => $adminUuid, 'role' => 'admin']);

        auth()->logout();
        $this->get('/auth/sso-callback?ticket=t2')->assertRedirect(route('staff.dashboard'));
        $this->assertSame('staff', $staff->fresh()->role);
    }

    public function test_new_hub_staff_user_is_provisioned_as_staff_with_department_position(): void
    {
        $cpdoUuid = (string) Str::uuid();

        Http::fake([
            'http://hub.internal/oauth/ticket/exchange' => Http::response([
                'user' => [
                    'sub' => $cpdoUuid,
                    'hub_user_id' => $cpdoUuid,
                    'name' => 'CPDO Reviewer',
                    'email' => 'cpdo@ligao.gov.ph',
                    'roles' => ['staff'],
                    'department' => 'CPDO',
                    'credentials_version' => 1,
                ],
            ]),
        ]);

        $this->get('/auth/sso-callback?ticket=t-cpdo')->assertRedirect(route('staff.dashboard'));

        $user = User::query()->where('hub_user_id', $cpdoUuid)->firstOrFail();
        $this->assertSame('staff', $user->role);
        $this->assertSame('cpdo', $user->profile?->position);
        $this->assertSame('CPDO', session('hub_department'));
    }

    public function test_ensure_hub_session_valid_revokes_session_when_hub_credentials_version_changes(): void
    {
        $hubUserId = (string) Str::uuid();
        $user = User::create([
            'hub_user_id' => $hubUserId,
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'username' => 'testuser',
            'role' => 'applicant',
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);

        Http::fake([
            'http://hub.internal/oauth/introspect' => Http::response([
                'active' => true,
                'status' => 'active',
                'credentials_version' => 99,
                'can_access_konstrukto' => true,
                'roles' => [],
            ]),
        ]);

        $this->actingAs($user)
            ->withSession([
                'hub_user_id' => $hubUserId,
                'hub_credentials_version' => 1,
                'hub_session_verified_at' => now()->subMinutes(10)->timestamp,
            ])
            ->get('/applicant/dashboard')
            ->assertStatus(401);

        $this->assertGuest();
    }

    public function test_logout_redirects_to_hub_for_web_and_root_for_mobile_webview(): void
    {
        $hubUserId = (string) Str::uuid();
        $user = User::create([
            'hub_user_id' => $hubUserId,
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'logout@example.com',
            'username' => 'logoutuser',
            'role' => 'applicant',
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);

        $webLogout = $this->actingAs($user)
            ->withSession(['hub_in_app_webview' => false])
            ->post('/logout');

        $webLogout->assertRedirect();
        $this->assertStringStartsWith('http://hub.test/logout/spoke?', $webLogout->headers->get('Location'));
        $this->assertGuest();

        $mobileLogout = $this->actingAs($user)
            ->withSession(['hub_in_app_webview' => true])
            ->post('/logout');

        $mobileLogout->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_legacy_local_auth_routes_are_removed(): void
    {
        $this->post('/login')->assertStatus(405);
        $this->post('/register')->assertStatus(405);
        $this->post('/forgot-password/send-code')->assertNotFound();
        $this->post('/admin/users/1/reset-password')->assertNotFound();
        $this->get('/admin/users')->assertNotFound();
    }
}
