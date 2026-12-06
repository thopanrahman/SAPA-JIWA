<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageVisibility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Chat V2 adalah ruang pribadi pemilik akun; tidak ada penerima lintas akun.
 */
class MessageAccessTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pemilik_dapat_mengirim_pesan_tanpa_penugasan_guru(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)
            ->post(route('messages.store', $conversation), ['content' => 'Halo ruang cerita.'])
            ->assertRedirect();

        $message = Message::firstOrFail();
        $this->assertSame($owner->user_id, $message->sender_user_id);
        $this->assertNull($message->assignment_id);
        $this->assertSame('Halo ruang cerita.', $message->content);
    }

    public function test_guru_juga_memiliki_ruang_pesan_pribadi(): void
    {
        $owner = $this->makeUser(User::ROLE_TEACHER);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($owner)
            ->postJson(route('messages.store', $conversation), ['content' => 'Pesan dari akun guru.'])
            ->assertOk()
            ->assertJsonPath('message.content', 'Pesan dari akun guru.');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->conversation_id,
            'sender_user_id' => $owner->user_id,
            'assignment_id' => null,
        ]);
    }

    public function test_pengirim_dapat_mengedit_pesan_dan_penanda_diedit_tersimpan(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);
        $message = $this->send($owner, $conversation, 'Pesan awal.');

        $this->actingAs($owner)
            ->patch(route('messages.update', $message), ['content' => 'Pesan setelah diedit.'])
            ->assertRedirect();

        $message->refresh();
        $this->assertSame('Pesan setelah diedit.', $message->content);
        $this->assertNotNull($message->edited_at);

        $this->actingAs($owner)
            ->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('Pesan setelah diedit.')
            ->assertSee('Diedit');
    }

    public function test_pengguna_lain_tidak_dapat_mengedit_pesan(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);
        $message = $this->send($owner, $conversation, 'Pesan milik pemilik ruang.');

        $this->actingAs($other)
            ->patch(route('messages.update', $message), ['content' => 'Diubah pengguna lain.'])
            ->assertForbidden();

        $this->assertSame('Pesan milik pemilik ruang.', $message->fresh()->content);
    }

    public function test_pesan_dapat_disembunyikan_lalu_ditampilkan_kembali(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);
        $message = $this->send($owner, $conversation, 'Pesan yang akan disembunyikan.');

        $this->actingAs($owner)
            ->post(route('messages.hide', $message))
            ->assertRedirect();

        $this->assertDatabaseHas('message_visibilities', [
            'message_id' => $message->message_id,
            'user_id' => $owner->user_id,
        ]);

        $this->actingAs($owner)
            ->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('Pesan yang Anda sembunyikan');

        $this->actingAs($owner)->post(route('messages.hide', $message));

        $this->assertSame(0, MessageVisibility::count());
    }

    public function test_pengguna_lain_tidak_dapat_menyembunyikan_pesan(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);
        $message = $this->send($owner, $conversation, 'Pesan pribadi.');

        $this->actingAs($other)
            ->post(route('messages.hide', $message))
            ->assertForbidden();

        $this->assertSame(0, MessageVisibility::count());
    }

    public function test_pesan_tidak_dapat_dikirim_ke_percakapan_orang_lain(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_TEACHER);
        $conversation = Conversation::create(['student_user_id' => $owner->user_id]);

        $this->actingAs($other)
            ->post(route('messages.store', $conversation), ['content' => 'Halo.'])
            ->assertForbidden();

        $this->assertSame(0, Message::count());
    }

    private function send(User $sender, Conversation $conversation, string $content): Message
    {
        $this->actingAs($sender)->post(route('messages.store', $conversation), ['content' => $content]);

        return Message::latest('message_id')->firstOrFail();
    }
}
