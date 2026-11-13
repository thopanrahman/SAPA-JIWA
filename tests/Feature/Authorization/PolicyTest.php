<?php

namespace Tests\Feature\Authorization;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Menguji policy kunci: kepemilikan data dan batas periode assignment.
 */
class PolicyTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_keluhan_hanya_dapat_dilihat_pemilik_dan_guru_bk(): void
    {
        $owner = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $complaint = Complaint::create([
            'student_user_id' => $owner->user_id,
            'feeling' => 'sedih',
            'category' => 'akademik',
            'content' => 'Keluhan uji policy.',
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $complaint));
        $this->assertFalse(Gate::forUser($other)->allows('view', $complaint));
        $this->assertTrue(Gate::forUser($counselor)->allows('view', $complaint));

        $this->assertFalse(Gate::forUser($owner)->allows('update', $complaint));
        $this->assertFalse(Gate::forUser($counselor)->allows('update', $complaint));
        $this->assertFalse(Gate::forUser($counselor)->allows('delete', $complaint));
    }

    public function test_guru_bk_baru_tidak_membaca_pesan_sebelum_assignment(): void
    {
        [$student, $oldCounselor, $newCounselor, $conversation, $oldMessage, $newMessage] = $this->buildReassignedConversation();

        $this->assertTrue(Gate::forUser($oldCounselor)->allows('view', $oldMessage));
        $this->assertFalse(Gate::forUser($oldCounselor)->allows('view', $newMessage));

        $this->assertTrue(Gate::forUser($newCounselor)->allows('view', $newMessage));
        $this->assertFalse(Gate::forUser($newCounselor)->allows('view', $oldMessage));

        $this->assertTrue(Gate::forUser($student)->allows('view', $oldMessage));
        $this->assertTrue(Gate::forUser($student)->allows('view', $newMessage));
    }

    public function test_hanya_guru_bk_dengan_assignment_aktif_yang_boleh_mengirim_pesan(): void
    {
        [, $oldCounselor, $newCounselor, $conversation] = $this->buildReassignedConversation();

        $this->assertFalse(Gate::forUser($oldCounselor)->allows('sendMessage', $conversation));
        $this->assertTrue(Gate::forUser($newCounselor)->allows('sendMessage', $conversation));
    }

    public function test_siswa_lain_tidak_dapat_melihat_percakapan(): void
    {
        [$student, , , $conversation] = $this->buildReassignedConversation();
        $otherStudent = $this->makeUser(User::ROLE_STUDENT);

        $this->assertTrue(Gate::forUser($student)->allows('view', $conversation));
        $this->assertFalse(Gate::forUser($otherStudent)->allows('view', $conversation));
    }

    public function test_pesan_hanya_dapat_diedit_pengirim(): void
    {
        [$student, , , , $oldMessage] = $this->buildReassignedConversation();

        $this->assertTrue(Gate::forUser($student)->allows('update', $oldMessage));
        $this->assertFalse(Gate::forUser($this->makeUser(User::ROLE_COUNSELOR))->allows('update', $oldMessage));
    }

    public function test_pengguna_hanya_boleh_melihat_akunnya_sendiri(): void
    {
        $actor = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);

        $this->assertTrue(Gate::forUser($actor)->allows('view', $actor));
        $this->assertFalse(Gate::forUser($actor)->allows('view', $other));
        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', User::class));
    }

    /**
     * @return array{0: User, 1: User, 2: User, 3: Conversation, 4: Message, 5: Message}
     */
    private function buildReassignedConversation(): array
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $oldCounselor = $this->makeUser(User::ROLE_COUNSELOR);
        $newCounselor = $this->makeUser(User::ROLE_COUNSELOR);

        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $first = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $oldCounselor->user_id,
        ]);
        $first->assigned_at = now()->subDays(20);
        $first->ended_at = now()->subDays(5);
        $first->save();

        $second = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $newCounselor->user_id,
        ]);
        $second->assigned_at = now()->subDays(5);
        $second->save();

        $oldMessage = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => $first->assignment_id,
            'sender_user_id' => $student->user_id,
            'content' => 'Pesan lama.',
        ]);
        $oldMessage->created_at = now()->subDays(10);
        $oldMessage->save();

        $newMessage = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => $second->assignment_id,
            'sender_user_id' => $student->user_id,
            'content' => 'Pesan baru.',
        ]);
        $newMessage->created_at = now()->subDays(1);
        $newMessage->save();

        return [$student, $oldCounselor, $newCounselor, $conversation, $oldMessage, $newMessage];
    }
}
