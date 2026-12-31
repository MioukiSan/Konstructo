<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class HubRbacRestrictionTest extends TestCase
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
            'staff_roles' => ['staff', 'department_admin'],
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

    public function test_non_konstrukto_department_staff_resolves_to_applicant_and_cannot_access_staff_routes(): void
    {
        $pnpUuid = (string) Str::uuid();

        Http::fake([
            'http://hub.internal/oauth/ticket/exchange' => Http::response([
                'user' => [
                    'sub' => $pnpUuid,
                    'hub_user_id' => $pnpUuid,
                    'name' => 'PNP Officer',
                    'email' => 'pnp@ligao.gov.ph',
                    'roles' => ['department_admin'],
                    'departments' => ['PNP'],
                    'department' => 'PNP',
                    'credentials_version' => 1,
                ],
            ]),
        ]);

        $this->get('/auth/sso-callback?ticket=t-pnp')->assertRedirect(route('applicant.dashboard'));

        $user = User::query()->where('hub_user_id', $pnpUuid)->firstOrFail();
        $this->assertSame('applicant', $user->role);
        $this->assertNull($user->profile?->position);

        $this->actingAs($user)
            ->withSession([
                'hub_user_id' => $pnpUuid,
                'hub_credentials_version' => 1,
                'hub_session_verified_at' => now()->timestamp,
                'hub_roles' => ['department_admin'],
                'hub_departments' => ['PNP'],
            ])
            ->get('/staff/position/check')
            ->assertForbidden();
    }

    public function test_bfp_staff_resolves_to_staff_with_bfp_position(): void
    {
        $bfpUuid = (string) Str::uuid();

        Http::fake([
            'http://hub.internal/oauth/ticket/exchange' => Http::response([
                'user' => [
                    'sub' => $bfpUuid,
                    'hub_user_id' => $bfpUuid,
                    'name' => 'BFP Officer',
                    'email' => 'bfp@ligao.gov.ph',
                    'roles' => ['staff'],
                    'departments' => ['BFP'],
                    'department' => 'BFP',
                    'credentials_version' => 1,
                ],
            ]),
        ]);

        $this->get('/auth/sso-callback?ticket=t-bfp')->assertRedirect(route('staff.dashboard'));

        $user = User::query()->where('hub_user_id', $bfpUuid)->firstOrFail();
        $this->assertSame('staff', $user->role);
        $this->assertSame('BFP', strtoupper((string) $user->profile?->position));
        $this->assertTrue((bool) $user->profile?->isBFP());
    }

    public function test_position_update_blocks_cross_department_claims(): void
    {
        $hubUserId = (string) Str::uuid();
        $user = User::create([
            'hub_user_id' => $hubUserId,
            'first_name' => 'BFP',
            'last_name' => 'Staff',
            'email' => 'bfp-pos@example.com',
            'username' => 'bfp_pos',
            'role' => 'staff',
            'hub_roles' => ['department_admin'],
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);
        $user->profile()->create(['position' => 'BFP']);

        Http::fake([
            'http://hub.internal/oauth/introspect' => Http::response([
                'active' => true,
                'status' => 'active',
                'credentials_version' => 1,
                'can_access_konstrukto' => true,
                'roles' => ['department_admin'],
                'departments' => ['BFP'],
                'department' => 'BFP',
            ]),
        ]);

        $session = [
            'hub_user_id' => $hubUserId,
            'hub_credentials_version' => 1,
            'hub_session_verified_at' => now()->timestamp,
            'hub_roles' => ['department_admin'],
            'hub_departments' => ['BFP'],
            'hub_department' => 'BFP',
        ];

        $this->actingAs($user)->withSession($session)
            ->postJson('/staff/position/update', ['position' => 'cpdo'])
            ->assertForbidden();

        $this->actingAs($user)->withSession($session)
            ->postJson('/staff/position/update', ['position' => 'mayor'])
            ->assertForbidden();

        $this->actingAs($user)->withSession($session)
            ->postJson('/staff/position/update', ['position' => 'BFP'])
            ->assertOk()
            ->assertJsonPath('position', 'BFP');
    }

    public function test_hub_introspect_downgrades_revoked_staff_to_applicant_and_clears_position(): void
    {
        $hubUserId = (string) Str::uuid();
        $user = User::create([
            'hub_user_id' => $hubUserId,
            'first_name' => 'Former',
            'last_name' => 'Staff',
            'email' => 'former@example.com',
            'username' => 'former_staff',
            'role' => 'staff',
            'hub_roles' => ['staff'],
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);
        $user->profile()->create(['position' => 'BFP']);

        Http::fake([
            'http://hub.internal/oauth/introspect' => Http::response([
                'active' => true,
                'status' => 'active',
                'credentials_version' => 1,
                'can_access_konstrukto' => true,
                'roles' => [],
                'departments' => [],
                'department' => null,
            ]),
        ]);

        $this->actingAs($user)
            ->withSession([
                'hub_user_id' => $hubUserId,
                'hub_credentials_version' => 1,
                'hub_session_verified_at' => now()->subMinutes(10)->timestamp,
                'hub_roles' => ['staff'],
                'hub_departments' => ['BFP'],
            ])
            ->get('/staff/position/check')
            ->assertForbidden();

        $fresh = $user->fresh();
        $this->assertSame('applicant', $fresh->role);
        $this->assertNull($fresh->profile?->position);
    }
}
