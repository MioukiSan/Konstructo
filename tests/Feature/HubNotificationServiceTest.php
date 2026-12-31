<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendHubNotification;
use App\Services\HubNotificationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class HubNotificationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.hub.url' => 'http://hub.local',
            'services.hub.internal_url' => 'http://hub.local',
            'services.hub.client_secret' => 'konstrukto-secret',
        ]);
    }

    public function test_dispatches_centralized_notification_with_email_flag_to_hub(): void
    {
        $hubUserId = (string) Str::uuid();

        Http::fake([
            'http://hub.local/api/v1/internal/notifications' => Http::response([
                'status' => 'queued',
                'queued' => true,
            ], 202),
        ]);

        $ok = app(HubNotificationService::class)->dispatch(
            recipientHubUserIds: [$hubUserId, 'invalid-uuid'],
            title: 'Application Approved',
            message: 'Your permit is approved.',
            type: 'konstrukto_application_status',
            actionData: ['application_id' => 42, 'target_route' => '/applicant/application-details/42'],
            sendEmail: true,
            emailSubject: 'Permit Approved',
            emailActionUrl: 'https://konstrukto.ligao.gov.ph/applicant/application-details/42',
            deduplicationKey: 'konstrukto:app:42:approved',
        );

        $this->assertTrue($ok);

        Http::assertSent(function ($request) use ($hubUserId): bool {
            return $request->url() === 'http://hub.local/api/v1/internal/notifications'
                && $request->hasHeader('Authorization', 'Bearer konstrukto-secret')
                && $request['recipient_user_ids'] === [$hubUserId]
                && $request['send_email'] === true
                && $request['email_subject'] === 'Permit Approved'
                && $request['async'] === true;
        });
    }

    public function test_queued_job_throws_for_retry_when_hub_fails(): void
    {
        Http::fake([
            'http://hub.local/api/v1/internal/notifications' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $job = new SendHubNotification([
            'recipientHubUserIds' => [(string) Str::uuid()],
            'title' => 'Retry Test',
            'message' => 'Should retry.',
        ]);

        $this->expectException(RuntimeException::class);
        $job->handle(app(HubNotificationService::class));
    }

    public function test_reads_hub_inbox_and_resolves_target_route(): void
    {
        $hubUserId = (string) Str::uuid();

        Http::fake([
            "http://hub.local/api/v1/internal/konstrukto/notifications/{$hubUserId}" => Http::response([
                'notifications' => [[
                    'id' => (string) Str::uuid(),
                    'title' => 'Payment Verified',
                    'message' => 'OR verified.',
                    'type' => 'konstrukto_payment_proof_verified',
                    'read' => false,
                    'created_at' => now()->toIso8601String(),
                    'url' => null,
                    'action_data' => ['target_route' => '/applicant/application-details/5'],
                ]],
                'unread_count' => 1,
            ], 200),
        ]);

        $inbox = app(HubNotificationService::class)->inbox($hubUserId);

        $this->assertSame(1, $inbox['unread_count']);
        $this->assertSame('/applicant/application-details/5', $inbox['notifications'][0]['url']);
    }
}
