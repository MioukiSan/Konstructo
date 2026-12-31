<?php

namespace Tests\Feature;

use App\Events\NewMessage;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatRealtimeTest extends TestCase
{
    use RefreshDatabase;

    private function createHubUser(string $email, string $firstName = 'Test', string $lastName = 'User'): User
    {
        return User::create([
            'hub_user_id' => (string) Str::uuid(),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'username' => 'user_' . Str::lower(Str::random(8)),
            'role' => 'applicant',
            'approval_status' => 'approved',
            'email_verified_at' => now(),
        ]);
    }

    private function hubSession(): array
    {
        return [
            'hub_session_verified_at' => now()->timestamp,
            'hub_credentials_version' => 1,
        ];
    }

    public function test_broadcasting_auth_route_is_registered(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->uri());

        $this->assertTrue($routes->contains('broadcasting/auth'));
    }

    public function test_posting_message_dispatches_new_message_event_with_expected_channels_and_payload(): void
    {
        Event::fake([NewMessage::class]);

        $sender = $this->createHubUser('sender@example.com', 'Sender', 'One');
        $recipient = $this->createHubUser('recipient@example.com', 'Recipient', 'Two');

        $conversation = Conversation::create(['type' => 'private']);
        $conversation->participants()->attach([$sender->id, $recipient->id]);

        $response = $this
            ->actingAs($sender)
            ->withSession($this->hubSession())
            ->postJson("/conversations/{$conversation->id}/messages", [
                'content' => 'Hello realtime',
            ]);

        $response->assertOk()
            ->assertJsonPath('content', 'Hello realtime')
            ->assertJsonPath('user_id', $sender->id);

        Event::assertDispatched(NewMessage::class, function (NewMessage $event) use ($conversation, $sender, $recipient) {
            $channels = collect($event->broadcastOn())->map(fn ($channel) => $channel->name)->all();
            $payload = $event->broadcastWith();

            return in_array("private-conversation.{$conversation->id}", $channels, true)
                && in_array("private-chat.user.{$recipient->id}", $channels, true)
                && ! in_array("private-chat.user.{$sender->id}", $channels, true)
                && $payload['conversation_id'] === $conversation->id
                && $payload['user_id'] === $sender->id
                && $payload['content'] === 'Hello realtime'
                && $payload['user_name'] === $sender->full_name;
        });
    }

    public function test_creating_conversation_with_message_dispatches_new_message_event(): void
    {
        Event::fake([NewMessage::class]);

        $sender = $this->createHubUser('creator@example.com', 'Creator', 'One');
        $recipient = $this->createHubUser('target@example.com', 'Target', 'Two');

        $response = $this
            ->actingAs($sender)
            ->withSession($this->hubSession())
            ->postJson('/conversations', [
                'user_id' => $recipient->id,
                'message' => 'First message',
            ]);

        $response->assertOk()
            ->assertJsonPath('message.content', 'First message');

        $conversationId = $response->json('conversation_id');

        Event::assertDispatched(NewMessage::class, function (NewMessage $event) use ($conversationId, $sender, $recipient) {
            $channels = collect($event->broadcastOn())->map(fn ($channel) => $channel->name)->all();

            return in_array("private-conversation.{$conversationId}", $channels, true)
                && in_array("private-chat.user.{$recipient->id}", $channels, true)
                && $event->broadcastWith()['user_id'] === $sender->id;
        });
    }

    public function test_channel_authorization_allows_participants_and_denies_outsiders(): void
    {
        $participant = $this->createHubUser('p1@example.com');
        $otherParticipant = $this->createHubUser('p2@example.com');
        $outsider = $this->createHubUser('outsider@example.com');

        $conversation = Conversation::create(['type' => 'private']);
        $conversation->participants()->attach([$participant->id, $otherParticipant->id]);

        $channels = Broadcast::getChannels();
        $conversationCallback = $channels->get('conversation.{conversationId}');
        $userCallback = $channels->get('chat.user.{userId}');

        $this->assertNotNull($conversationCallback);
        $this->assertNotNull($userCallback);

        $this->assertTrue($conversationCallback($participant, $conversation->id));
        $this->assertTrue($conversationCallback($otherParticipant, $conversation->id));
        $this->assertFalse($conversationCallback($outsider, $conversation->id));

        $this->assertTrue($userCallback($participant, $participant->id));
        $this->assertFalse($userCallback($outsider, $participant->id));
    }
}
