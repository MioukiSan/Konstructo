<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.hub.url' => 'http://hub.test',
            'services.hub.internal_url' => 'http://hub.internal',
            'services.hub.client_id' => 'konstrukto',
            'services.hub.client_secret' => 'test-secret',
            'services.hub.session_lifetime_seconds' => 300,
        ]);
    }

    private function createHubUser(): User
    {
        return User::create([
            'hub_user_id' => (string) Str::uuid(),
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'juan@example.com',
            'username' => 'juan_'.Str::lower(Str::random(6)),
            'role' => 'applicant',
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = $this->createHubUser();

        $response = $this
            ->actingAs($user)
            ->withSession([
                'hub_session_verified_at' => now()->timestamp,
                'hub_credentials_version' => 1,
            ])
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = $this->createHubUser();

        Http::fake([
            'http://hub.internal/oauth/introspect' => Http::response([
                'active' => true,
                'status' => 'active',
                'credentials_version' => 1,
                'can_access_konstrukto' => true,
                'roles' => ['citizen'],
            ]),
        ]);

        $response = $this
            ->actingAs($user)
            ->withSession([
                'hub_session_verified_at' => now()->timestamp,
                'hub_credentials_version' => 1,
            ])
            ->put('/profile', [
                'first_name' => 'Updated',
                'last_name' => 'User',
                'phone_number' => '+639171234567',
                'zip_code' => '4504',
                'address' => 'Ligao City',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $user->refresh();

        $this->assertSame('Updated', $user->first_name);
        $this->assertSame('User', $user->last_name);
        $this->assertSame('+639171234567', $user->phone_number);
    }

    public function test_legacy_local_account_deletion_route_is_not_available(): void
    {
        $user = $this->createHubUser();

        Http::fake([
            'http://hub.internal/oauth/introspect' => Http::response([
                'active' => true,
                'status' => 'active',
                'credentials_version' => 1,
                'can_access_konstrukto' => true,
                'roles' => ['citizen'],
            ]),
        ]);

        $this->actingAs($user)
            ->withSession([
                'hub_session_verified_at' => now()->timestamp,
                'hub_credentials_version' => 1,
            ])
            ->delete('/profile')
            ->assertStatus(405);
    }
}
