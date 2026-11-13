<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengiriman dan pengeditan pesan chat.
 *
 * Pesan selalu terhubung ke assignment aktif saat dikirim; isi pesan tidak
 * pernah ditulis ke log atau audit.
 */
class MessageService
{
    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * @param  array{content: string, is_urgent?: bool}  $data
     */
    public function send(Conversation $conversation, User $sender, array $data): Message
    {
        return DB::transaction(function () use ($conversation, $sender, $data): Message {
            $assignment = ConversationAssignment::query()
                ->where('conversation_id', $conversation->conversation_id)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                throw ValidationException::withMessages([
                    'content' => 'Belum ada Guru BK yang ditugaskan pada percakapan ini.',
                ]);
            }

            $isStudentOwner = $sender->isStudent()
                && $conversation->student_user_id === $sender->user_id;

            $isAssignedCounselor = $sender->isCounselor()
                && $assignment->teacher_user_id === $sender->user_id;

            if (! $isStudentOwner && ! $isAssignedCounselor) {
                throw ValidationException::withMessages([
                    'content' => 'Anda tidak berhak mengirim pesan pada percakapan ini.',
                ]);
            }

            $message = new Message([
                'conversation_id' => $conversation->conversation_id,
                'assignment_id' => $assignment->assignment_id,
                'sender_user_id' => $sender->user_id,
                'content' => trim($data['content']),
                // Hanya siswa yang boleh menandai pesan sebagai prioritas.
                'is_urgent' => $sender->isStudent() && (bool) ($data['is_urgent'] ?? false),
            ]);
            $message->created_at = now();
            $message->save();

            $conversation->forceFill(['updated_at' => now()])->save();

            $this->notifications->messageSent($conversation, $sender, (bool) $message->is_urgent);

            return $message;
        });
    }

    public function edit(Message $message, string $content): Message
    {
        $message->forceFill([
            'content' => trim($content),
            'edited_at' => now(),
        ])->save();

        return $message;
    }

    /**
     * Tandai pesan yang ditujukan kepada pengguna sebagai sudah dibaca.
     *
     * @return int jumlah pesan yang diperbarui
     */
    public function markRead(Conversation $conversation, User $viewer): int
    {
        if ($viewer->isStudent()) {
            return Message::query()
                ->where('conversation_id', $conversation->conversation_id)
                ->where('sender_user_id', '!=', $viewer->user_id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $assignmentIds = ConversationAssignment::query()
            ->where('conversation_id', $conversation->conversation_id)
            ->where('teacher_user_id', $viewer->user_id)
            ->pluck('assignment_id');

        if ($assignmentIds->isEmpty()) {
            return 0;
        }

        return Message::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->where('sender_user_id', '!=', $viewer->user_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
