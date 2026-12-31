<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\HubNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationController extends Controller
{
    public function __construct(
        private ?HubNotificationService $hubNotifications = null,
    ) {
        $this->middleware('auth');
        $this->hubNotifications ??= app(HubNotificationService::class);
    }

    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->shouldUseHubInbox($user)) {
            try {
                $inbox = $this->hubNotifications->inbox((string) $user->hub_user_id);

                return response()->json([
                    'success' => true,
                    'notifications' => $this->formatHubNotifications($inbox['notifications']),
                    'unread_count' => $inbox['unread_count'],
                ]);
            } catch (Throwable $e) {
                Log::warning('Hub inbox fetch failed; falling back to local notifications.', [
                    'user_id' => $user->id,
                    'exception' => $e::class,
                ]);
            }
        }
        
        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($notification) {
                $data = $notification->data;
                $type = $data['type'] ?? 'info';
                
                return [
                    'id' => $notification->id,
                    'type' => $type,
                    'title' => $data['title'] ?? 'Notification',
                    'message' => $data['message'] ?? '',
                    'details' => $data['details'] ?? null,
                    'link' => $data['link'] ?? null,
                    'application_id' => $data['application_id'] ?? null,
                    'read_at' => $notification->read_at,
                    'time' => $this->formatTime($notification->created_at),
                ];
            });

        $unreadCount = $user->unreadNotifications->count();

        return response()->json([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    public function unreadCount()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->shouldUseHubInbox($user)) {
            try {
                $inbox = $this->hubNotifications->inbox((string) $user->hub_user_id);

                return response()->json([
                    'count' => $inbox['unread_count'],
                ]);
            } catch (Throwable $e) {
                Log::warning('Hub unread count fetch failed; falling back to local count.', [
                    'user_id' => $user->id,
                    'exception' => $e::class,
                ]);
            }
        }

        $count = $user->unreadNotifications->count();
        
        return response()->json([
            'count' => $count
        ]);
    }

    public function markAsRead($id)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->shouldUseHubInbox($user)) {
            try {
                $this->hubNotifications->inbox((string) $user->hub_user_id, (string) $id);

                return response()->json(['success' => true]);
            } catch (Throwable $e) {
                Log::warning('Hub markAsRead failed; falling back to local notification.', [
                    'user_id' => $user->id,
                    'exception' => $e::class,
                ]);
            }
        }

        $notification = $user->notifications()->where('id', $id)->first();
        
        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json(['success' => true]);
    }

    public function markAllAsRead()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->shouldUseHubInbox($user)) {
            try {
                $this->hubNotifications->inbox((string) $user->hub_user_id, 'all');

                return response()->json(['success' => true]);
            } catch (Throwable $e) {
                Log::warning('Hub markAllAsRead failed; falling back to local notifications.', [
                    'user_id' => $user->id,
                    'exception' => $e::class,
                ]);
            }
        }

        $user->unreadNotifications->markAsRead();
        
        return response()->json(['success' => true]);
    }

    private function shouldUseHubInbox(User $user): bool
    {
        return (bool) config('services.hub.centralized_notifications', true)
            && ! empty($user->hub_user_id)
            && $this->hubNotifications->isConfigured();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function formatHubNotifications(array $items): array
    {
        return array_values(array_map(function (array $item): array {
            $createdAt = isset($item['created_at']) ? Carbon::parse((string) $item['created_at']) : Carbon::now();
            $isRead = (bool) ($item['read'] ?? false);

            return [
                'id' => $item['id'] ?? null,
                'type' => $item['type'] ?? 'info',
                'title' => $item['title'] ?? 'Notification',
                'message' => $item['message'] ?? '',
                'details' => data_get($item, 'action_data.details'),
                'link' => $item['url'] ?? data_get($item, 'action_data.target_route'),
                'application_id' => data_get($item, 'action_data.application_id'),
                'read_at' => $isRead ? ($item['created_at'] ?? now()->toIso8601String()) : null,
                'time' => $this->formatTime($createdAt),
            ];
        }, $items));
    }

    private function formatTime($date)
    {
        $now = Carbon::now();
        $diff = $date->diffInMinutes($now);

        if ($diff < 1) {
            return 'Just now';
        } elseif ($diff < 60) {
            $minutes = floor($diff);
            return $minutes . ' ' . ($minutes === 1 ? 'min' : 'mins') . ' ago';
        } elseif ($diff < 1440) {
            $hours = floor($diff / 60);
            return $hours . ' ' . ($hours === 1 ? 'hour' : 'hours') . ' ago';
        } elseif ($diff < 10080) {
            $days = floor($diff / 1440);
            return $days . ' ' . ($days === 1 ? 'day' : 'days') . ' ago';
        } else {
            return $date->format('M d, Y');
        }
    }
}