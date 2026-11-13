<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penugasan Guru BK pada percakapan siswa.
 *
 * Aturan: satu siswa memilih Guru BK saat pertama membuka chat dan dapat
 * berganti tanpa persetujuan. Perpindahan menutup assignment lama lalu membuat
 * assignment baru secara transaksional; database menolak periode tumpang tindih.
 */
class AssignmentService
{
    public function assign(Conversation $conversation, User $teacher, User $actor): ConversationAssignment
    {
        if (! $teacher->isCounselor() || ! $teacher->is_active) {
            throw ValidationException::withMessages([
                'teacher_user_id' => 'Guru BK tidak tersedia.',
            ]);
        }

        return DB::transaction(function () use ($conversation, $teacher, $actor): ConversationAssignment {
            Conversation::query()->whereKey($conversation->conversation_id)->lockForUpdate()->first();

            $active = ConversationAssignment::query()
                ->where('conversation_id', $conversation->conversation_id)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($active !== null && $active->teacher_user_id === $teacher->user_id) {
                return $active;
            }

            // Batas waktu dihitung pada presisi detik karena binding timestamp
            // Laravel membuang mikrodetik. CHECK (ended_at > assigned_at) dan
            // exclusion constraint tetap terpenuhi.
            $boundary = now()->startOfSecond();

            if ($active !== null) {
                if ($boundary->lessThanOrEqualTo($active->assigned_at->copy()->startOfSecond())) {
                    $boundary = $active->assigned_at->copy()->startOfSecond()->addSecond();
                }

                $active->forceFill(['ended_at' => $boundary])->save();

                AuditLogger::log(
                    'assignment.ended',
                    $actor,
                    'conversation_assignments',
                    (string) $active->assignment_id,
                    ['conversation_id' => $conversation->conversation_id],
                );
            }

            $assignment = new ConversationAssignment([
                'conversation_id' => $conversation->conversation_id,
                'teacher_user_id' => $teacher->user_id,
                'assigned_by' => $actor->user_id,
            ]);
            $assignment->assigned_at = $boundary;
            $assignment->save();

            AuditLogger::log(
                'assignment.created',
                $actor,
                'conversation_assignments',
                (string) $assignment->assignment_id,
                [
                    'conversation_id' => $conversation->conversation_id,
                    'teacher_user_id' => $teacher->user_id,
                ],
            );

            return $assignment;
        });
    }

    public function activeAssignment(Conversation $conversation): ?ConversationAssignment
    {
        return ConversationAssignment::query()
            ->where('conversation_id', $conversation->conversation_id)
            ->whereNull('ended_at')
            ->first();
    }
}
