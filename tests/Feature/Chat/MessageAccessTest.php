<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageVisibility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class MessageAccessTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pengirim_dapat_mengedit_pesan_dan_penanda_diedit_tersimpan(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();

        $message = $this->send($student, $conversation, 'Pesan awal.');

        $this->actingAs($student)
            ->patch(route('messages.update', $message), ['content' => 'Pesan setelah diedit.'])
            ->assertRedirect();

        $message->refresh();
        $this->assertSame('Pesan setelah diedit.', $message->content);
        $this->assertNotNull($message->edited_at);

        $this->actingAs($counselor)
            ->get(route('counselor.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Pesan setelah diedit.')
            ->assertSee('Diedit');
    }

    public function test_pengguna_lain_tidak_dapat_mengedit_pesan(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();
        $message = $this->send($student, $conversation, 'Pesan milik siswa.');

        $this->actingAs($counselor)
            ->patch(route('messages.update', $message), ['content' => 'Diubah BK.'])
            ->assertForbidden();
    }

    public function test_pesan_dapat_disembunyikan_per_akun_tanpa_menghilangkan_untuk_pihak_lain(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();
        $message = $this->send($student, $conversation, 'Pesan yang akan disembunyikan.');

        $this->actingAs($student)
            ->post(route('messages.hide', $message))
            ->assertRedirect();

        $this->assertDatabaseHas('message_visibilities', [
            'message_id' => $message->message_id,
            'user_id' => $student->user_id,
        ]);

        $this->actingAs($student)
            ->get(route('student.conversation.show'))
            ->assertOk()
            ->assertSee('Pesan yang Anda sembunyikan');

        $this->actingAs($counselor)
            ->get(route('counselor.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Pesan yang akan disembunyikan.');
    }

    public function test_pesan_dapat_ditampilkan_kembali(): void
    {
        [$student, , $conversation] = $this->assignedConversation();
        $message = $this->send($student, $conversation, 'Pesan uji.');

        $this->actingAs($student)->post(route('messages.hide', $message));
        $this->actingAs($student)->post(route('messages.hide', $message));

        $this->assertSame(0, MessageVisibility::count());
    }

    public function test_pesan_dari_guru_bk_ditandai_terbaca_saat_siswa_membuka(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();
        $message = $this->send($counselor, $conversation, 'Balasan Guru BK.');

        $this->assertNull($message->read_at);

        $this->actingAs($student)->get(route('student.conversation.show'))->assertOk();

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_pesan_siswa_ditandai_terbaca_saat_guru_bk_membuka(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();
        $message = $this->send($student, $conversation, 'Pesan siswa.');

        $this->actingAs($counselor)->get(route('counselor.conversations.show', $conversation))->assertOk();

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_siswa_tidak_dapat_mengirim_pesan_sebelum_memilih_guru_bk(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($student)
            ->post(route('messages.store', $conversation), ['content' => 'Halo.'])
            ->assertForbidden();

        $this->assertSame(0, Message::count());
    }

    /**
     * @return array{0: User, 1: User, 2: Conversation}
     */
    private function assignedConversation(): array
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $counselor->user_id]);

        return [$student, $counselor, $conversation];
    }

    private function send(User $sender, Conversation $conversation, string $content): Message
    {
        $this->actingAs($sender)->post(route('messages.store', $conversation), ['content' => $content]);

        return Message::latest('message_id')->firstOrFail();
    }
}
