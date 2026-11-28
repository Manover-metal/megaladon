<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\ChatUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MakesSubscribers;
use Tests\TestCase;

/**
 * Удаление чата — soft delete «у себя»: у удалившего чат исчезает вместе с
 * историей, у собеседника остаётся всё, в базе ничего не стирается. Новое
 * сообщение собеседника возвращает чат, но только с новыми сообщениями.
 */
class ChatDeleteTest extends TestCase
{
    use RefreshDatabase, MakesSubscribers;

    private function as(User $user)
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('api')->plainTextToken);
    }

    private function chatBetween(User $a, User $b): Chat
    {
        $chat = Chat::create();
        $chat->members()->attach([$a->id, $b->id]);
        return $chat;
    }

    private function message(Chat $chat, User $author, string $text, int $minutesFromNow): ChatMessage
    {
        $at = now()->addMinutes($minutesFromNow);
        return ChatMessage::forceCreate([
            'chat_id' => $chat->id, 'user_id' => $author->id, 'message' => $text,
            'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    public function test_deleted_chat_disappears_for_deleter_and_stays_for_companion(): void
    {
        $me = $this->makeUser('+77001000001');
        $other = $this->makeUser('+77001000002');
        $chat = $this->chatBetween($me, $other);
        $this->message($chat, $other, 'Привет', -10);

        $this->as($me)->deleteJson("/api/chat/$chat->id")->assertOk();

        $this->as($me)->getJson('/api/chat')->assertOk()->assertJsonCount(0, 'list');
        $this->as($other)->getJson('/api/chat')->assertOk()->assertJsonCount(1, 'list');

        // Soft: запись и сообщения на месте, помечено только членство.
        $this->assertDatabaseHas('chats', ['id' => $chat->id]);
        $this->assertDatabaseCount('chat_messages', 1);
        $this->assertNotNull(ChatUser::where('chat_id', $chat->id)->where('user_id', $me->id)->value('deleted_at'));
        $this->assertNull(ChatUser::where('chat_id', $chat->id)->where('user_id', $other->id)->value('deleted_at'));
    }

    public function test_history_is_hidden_from_deleter_but_not_from_companion(): void
    {
        $me = $this->makeUser('+77001000001');
        $other = $this->makeUser('+77001000002');
        $chat = $this->chatBetween($me, $other);
        $this->message($chat, $other, 'Старое', -10);

        $this->as($me)->deleteJson("/api/chat/$chat->id")->assertOk();

        $this->as($me)->getJson("/api/chat/$chat->id")->assertOk()->assertJsonCount(0, 'list');
        $this->as($other)->getJson("/api/chat/$chat->id")->assertOk()->assertJsonCount(1, 'list');
    }

    public function test_new_message_brings_chat_back_with_only_new_messages(): void
    {
        $me = $this->makeUser('+77001000001');
        $other = $this->makeUser('+77001000002');
        $chat = $this->chatBetween($me, $other);
        $this->message($chat, $other, 'Старое', -10);

        $this->as($me)->deleteJson("/api/chat/$chat->id")->assertOk();
        $this->message($chat, $other, 'Новое', 10);

        $this->as($me)->getJson('/api/chat')->assertOk()
            ->assertJsonCount(1, 'list')
            ->assertJsonPath('list.0.unread_count', 1)
            ->assertJsonPath('list.0.lastMessage.message', 'Новое');

        $this->as($me)->getJson("/api/chat/$chat->id")->assertOk()
            ->assertJsonCount(1, 'list')
            ->assertJsonPath('list.0.message', 'Новое');
    }

    public function test_unread_count_in_list_counts_companion_messages(): void
    {
        $me = $this->makeUser('+77001000001');
        $other = $this->makeUser('+77001000002');
        $chat = $this->chatBetween($me, $other);
        $this->message($chat, $other, 'Раз', -10);
        $this->message($chat, $other, 'Два', -5);
        $this->message($chat, $me, 'Своё', -1);

        $this->as($me)->getJson('/api/chat')->assertOk()
            ->assertJsonPath('list.0.unread_count', 2);
        $this->as($other)->getJson('/api/chat')->assertOk()
            ->assertJsonPath('list.0.unread_count', 1);
    }

    public function test_only_members_can_delete_and_unknown_chat_is_404(): void
    {
        $me = $this->makeUser('+77001000001');
        $other = $this->makeUser('+77001000002');
        $stranger = $this->makeUser('+77001000003');
        $chat = $this->chatBetween($me, $other);

        $this->as($stranger)->deleteJson("/api/chat/$chat->id")->assertStatus(403);
        $this->as($me)->deleteJson('/api/chat/999999')->assertStatus(404);
        $this->assertNull(ChatUser::where('chat_id', $chat->id)->where('user_id', $me->id)->value('deleted_at'));
    }
}
