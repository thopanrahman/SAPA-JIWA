<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengiriman dan pengeditan pesan chat V2.
 *
 * Pesan boleh dikirim tanpa penugasan Guru BK. Jika ada assignment lama yang
 * masih aktif, pesan tetap dicatat pada assignment tersebut agar data historis
 * tidak kehilangan relasi. Isi pesan tidak pernah ditulis ke log atau audit.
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

            $isOwner = (int) $conversation->student_user_id === (int) $sender->user_id;

            if (! $isOwner) {
                throw ValidationException::withMessages([
                    'content' => 'Anda tidak berhak mengirim pesan pada percakapan ini.',
                ]);
            }

            $message = new Message([
                'conversation_id' => $conversation->conversation_id,
                'assignment_id' => $assignment?->assignment_id,
                'sender_user_id' => $sender->user_id,
                'content' => trim($data['content']),
                'is_urgent' => (bool) ($data['is_urgent'] ?? false),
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
     * Tandai pesan yang ditujukan kepada pemilik ruang sebagai sudah dibaca.
     *
     * @return int jumlah pesan yang diperbarui
     */
    public function markRead(Conversation $conversation, User $viewer): int
    {
        if ((int) $conversation->student_user_id !== (int) $viewer->user_id) {
            return 0;
        }

        return Message::query()
            ->where('conversation_id', $conversation->conversation_id)
            ->where('sender_user_id', '!=', $viewer->user_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
