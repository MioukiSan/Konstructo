<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\HubNotificationService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class SendHubNotification implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 5;

    /**
     * @param  array<string, mixed>  $notification
     */
    public function __construct(public array $notification) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(HubNotificationService $notifications): void
    {
        if (! $notifications->dispatch(...$this->notification)) {
            throw new RuntimeException('Hub did not confirm notification delivery.');
        }
    }
}
