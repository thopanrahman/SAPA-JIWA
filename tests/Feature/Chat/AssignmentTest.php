<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_siswa_tanpa_percakapan_diarahkan_membuat_keluhan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)
            ->get(route('student.conversation.show'))
            ->assertRedirect(route('student.complaints.create'));
    }

    public function test_siswa_memilih_guru_bk_dan_dapat_menggantinya(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $first = $this->makeUser(User::ROLE_COUNSELOR);
        $second = $this->makeUser(User::ROLE_COUNSELOR);

        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $first->user_id])
            ->assertRedirect(route('student.conversation.show'));

        $this->assertDatabaseHas('conversation_assignments', [
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $first->user_id,
            'ended_at' => null,
        ]);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $second->user_id]);

        $this->assertSame(
            1,
            $conversation->assignments()->whereNull('ended_at')->count(),
        );
        $this->assertSame(2, $conversation->assignments()->count());
        $this->assertNotNull(
            $conversation->assignments()->where('teacher_user_id', $first->user_id)->first()->ended_at,
        );
    }

    public function test_guru_bk_tidak_dapat_dipilih_sebagai_penerima_jika_bukan_role_bk(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $otherStudent = $this->makeUser(User::ROLE_STUDENT);
        Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $otherStudent->user_id])
            ->assertSessionHasErrors('teacher_user_id');
    }

    public function test_guru_bk_tanpa_assignment_tidak_dapat_membuka_percakapan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($counselor)
            ->get(route('counselor.conversations.show', $conversation))
            ->assertForbidden();
    }

    public function test_pesan_tersimpan_dengan_assignment_yang_berlaku(): void
    {
        [$student, $counselor, $conversation] = $this->assignedConversation();

        $this->actingAs($student)
            ->post(route('messages.store', $conversation), ['content' => 'Halo Bu, saya ingin bercerita.'])
            ->assertRedirect();

        $message = Message::first();
        $this->assertNotNull($message);
        $this->assertSame($conversation->conversation_id, $message->conversation_id);
        $this->assertNotNull($message->assignment_id);
        $this->assertSame($student->user_id, $message->sender_user_id);
    }

    public function test_guru_bk_lama_dan_baru_hanya_melihat_pesan_periode_masing_masing(): void
    {
        [$student, $old, $conversation] = $this->assignedConversation();
        $new = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($student)->post(route('messages.store', $conversation), ['content' => 'Pesan untuk BK lama.']);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $new->user_id]);

        $this->actingAs($student)->post(route('messages.store', $conversation), ['content' => 'Pesan untuk BK baru.']);

        $this->actingAs($old)
            ->get(route('counselor.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Pesan untuk BK lama.')
            ->assertDontSee('Pesan untuk BK baru.');

        $this->actingAs($new)
            ->get(route('counselor.conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Pesan untuk BK baru.')
            ->assertDontSee('Pesan untuk BK lama.');
    }

    public function test_guru_bk_lama_tidak_dapat_mengirim_pesan_setelah_assignment_berakhir(): void
    {
        [$student, $old, $conversation] = $this->assignedConversation();
        $new = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($student)
            ->post(route('student.conversation.assign'), ['teacher_user_id' => $new->user_id]);

        $this->actingAs($old)
            ->post(route('messages.store', $conversation), ['content' => 'Pesan dari BK lama.'])
            ->assertForbidden();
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
}
