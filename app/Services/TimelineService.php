<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Menggabungkan keluhan dan pesan menjadi satu timeline tampilan.
 *
 * Data tetap disimpan terpisah; penggabungan hanya terjadi di lapisan tampilan.
 */
class TimelineService
{
    /**
     * @return Collection<int, array{type: string, at: \Illuminate\Support\Carbon, complaint?: Complaint, message?: Message}>
     */
    public function forStudent(Conversation $conversation, User $student): Collection
    {
        $complaints = Complaint::query()
            ->where('student_user_id', $student->user_id)
            // Keluhan yang disembunyikan siswa tidak muncul di timeline-nya.
            ->whereDoesntHave('visibilities', fn ($query) => $query->where('user_id', $student->user_id))
            ->get()
            ->map(fn (Complaint $complaint): array => [
                'type' => 'complaint',
                'at' => $complaint->created_at,
                'complaint' => $complaint,
            ]);

        $messages = Message::query()
            ->where('conversation_id', $conversation->conversation_id)
            ->with(['sender', 'attachments'])
            ->get()
            ->map(fn (Message $message): array => [
                'type' => 'message',
                'at' => $message->created_at,
                'message' => $message,
            ]);

        return $complaints->concat($messages)->sortBy('at')->values();
    }

    /**
     * Guru BK melihat semua keluhan, tetapi hanya pesan pada assignment miliknya.
     *
     * @return Collection<int, array{type: string, at: \Illuminate\Support\Carbon, complaint?: Complaint, message?: Message}>
     */
    public function forCounselor(Conversation $conversation, User $counselor): Collection
    {
        $complaints = Complaint::query()
            ->where('student_user_id', $conversation->student_user_id)
            ->get()
            ->map(fn (Complaint $complaint): array => [
                'type' => 'complaint',
                'at' => $complaint->created_at,
                'complaint' => $complaint,
            ]);

        $assignmentIds = ConversationAssignment::query()
            ->where('conversation_id', $conversation->conversation_id)
            ->where('teacher_user_id', $counselor->user_id)
            ->pluck('assignment_id');

        $messages = Message::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->with(['sender', 'attachments'])
            ->get()
            ->map(fn (Message $message): array => [
                'type' => 'message',
                'at' => $message->created_at,
                'message' => $message,
            ]);

        return $complaints->concat($messages)->sortBy('at')->values();
    }
}
