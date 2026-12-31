<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendHubNotification;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use UnexpectedValueException;

class HubNotificationService
{
    public function isConfigured(): bool
    {
        $url = rtrim((string) (config('services.hub.internal_url') ?: config('services.hub.url')), '/');
        $secret = (string) config('services.hub.client_secret', '');

        return $url !== '' && $secret !== '';
    }

    /**
     * Queue a notification for delivery via Ligao Hub with automatic retry on failure.
     *
     * @param  list<string>  $recipientHubUserIds
     * @param  array<string, mixed>  $actionData
     */
    public function queue(
        array $recipientHubUserIds,
        string $title,
        string $message,
        string $type = 'konstrukto_update',
        array $actionData = [],
        bool $sendEmail = true,
        ?string $emailSubject = null,
        ?string $emailActionUrl = null,
        ?string $emailActionLabel = null,
        ?string $deduplicationKey = null,
        bool $async = true,
    ): bool {
        $ids = $this->filterValidUuids($recipientHubUserIds);
        if ($ids === [] || ! $this->isConfigured()) {
            return false;
        }

        SendHubNotification::dispatch([
            'recipientHubUserIds' => $ids,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'actionData' => $actionData,
            'sendEmail' => $sendEmail,
            'emailSubject' => $emailSubject,
            'emailActionUrl' => $emailActionUrl,
            'emailActionLabel' => $emailActionLabel,
            'deduplicationKey' => $deduplicationKey,
            'async' => $async,
        ]);

        return true;
    }

    /**
     * Dispatch a notification synchronously to Ligao Hub's centralized endpoint.
     *
     * @param  list<string>  $recipientHubUserIds
     * @param  array<string, mixed>  $actionData
     */
    public function dispatch(
        array $recipientHubUserIds,
        string $title,
        string $message,
        string $type = 'konstrukto_update',
        array $actionData = [],
        bool $sendEmail = true,
        ?string $emailSubject = null,
        ?string $emailActionUrl = null,
        ?string $emailActionLabel = null,
        ?string $deduplicationKey = null,
        bool $async = true,
    ): bool {
        $ids = $this->filterValidUuids($recipientHubUserIds);
        if ($ids === [] || ! $this->isConfigured()) {
            return false;
        }

        $payload = [
            'recipient_user_ids' => $ids,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'action_data' => $actionData,
            'send_email' => $sendEmail,
            'async' => $async,
        ];

        if ($emailSubject !== null && $emailSubject !== '') {
            $payload['email_subject'] = $emailSubject;
        }
        if ($emailActionUrl !== null && $emailActionUrl !== '') {
            $payload['email_action_url'] = $emailActionUrl;
        }
        if ($emailActionLabel !== null && $emailActionLabel !== '') {
            $payload['email_action_label'] = $emailActionLabel;
        }
        if ($deduplicationKey !== null && $deduplicationKey !== '') {
            $payload['deduplication_key'] = $deduplicationKey;
        }

        try {
            $response = $this->hubRequest()->post('notifications', $payload);

            if (! $response->successful()) {
                Log::warning('HubNotificationService dispatch error.', [
                    'status' => $response->status(),
                    'type' => $type,
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('HubNotificationService dispatch failed: '.$e->getMessage(), [
                'type' => $type,
            ]);

            return false;
        }
    }

    /**
     * Read or mark notifications in the centralized Ligao Hub inbox.
     *
     * @return array{notifications: list<array<string, mixed>>, unread_count: int}
     */
    public function inbox(string $hubUserId, ?string $readTarget = null): array
    {
        if (! Str::isUuid($hubUserId)) {
            throw new UnexpectedValueException('Invalid Hub user ID.');
        }

        $path = "konstrukto/notifications/{$hubUserId}";
        $hub = $this->hubRequest();
        $response = match ($readTarget) {
            null => $hub->get($path),
            'all' => $hub->post("{$path}/read-all"),
            default => $hub->post("{$path}/{$readTarget}/read"),
        };

        $data = $response->json();
        if (! $response->successful() || ! is_array($data)
            || ! is_array($data['notifications'] ?? null) || ! array_is_list($data['notifications'])
            || ! is_int($data['unread_count'] ?? null)) {
            if ($readTarget !== null && $readTarget !== 'all' && $response->notFound()) {
                abort(404);
            }

            throw new UnexpectedValueException('Hub notification inbox returned an invalid response.');
        }

        $notifications = array_map(static function (mixed $item): mixed {
            if (! is_array($item)) {
                return $item;
            }

            if (empty($item['url'])) {
                $targetRoute = data_get($item, 'action_data.target_route');
                if (is_string($targetRoute) && str_starts_with($targetRoute, '/') && ! str_starts_with($targetRoute, '//')) {
                    $item['url'] = $targetRoute;
                }
            }

            return $item;
        }, $data['notifications']);

        return [
            'notifications' => $notifications,
            'unread_count' => $data['unread_count'],
        ];
    }

    private function hubRequest(): PendingRequest
    {
        $url = rtrim((string) (config('services.hub.internal_url') ?: config('services.hub.url')), '/');
        $secret = (string) config('services.hub.client_secret', '');

        if ($url === '' || $secret === '') {
            throw new UnexpectedValueException('Hub notification service is not configured.');
        }

        return Http::baseUrl("{$url}/api/v1/internal")
            ->acceptJson()
            ->withToken($secret)
            ->connectTimeout(3)
            ->timeout(10);
    }

    /**
     * @param  list<string>  $recipientHubUserIds
     * @return list<string>
     */
    private function filterValidUuids(array $recipientHubUserIds): array
    {
        return array_values(array_unique(array_filter(
            $recipientHubUserIds,
            static fn (mixed $id): bool => is_string($id) && Str::isUuid($id),
        )));
    }
}
