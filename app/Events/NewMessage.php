<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewMessage implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct(Message $message)
    {
        $this->message = $message->loadMissing(['user', 'conversation.participants']);
    }

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('conversation.' . $this->message->conversation_id),
        ];

        $participants = $this->message->conversation?->participants ?? collect();
        foreach ($participants as $participant) {
            if ((int) $participant->id !== (int) $this->message->user_id) {
                $channels[] = new PrivateChannel('chat.user.' . $participant->id);
            }
        }

        return $channels;
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'user_id' => $this->message->user_id,
            'user_name' => $this->message->user?->full_name ?? 'Unknown',
            'content' => $this->message->content,
            'created_at' => $this->message->created_at->toISOString(),
            'type' => $this->message->type
        ];
    }
}