<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

/**
 * Otorisasi pesan chat.
 *
 * Akses Guru BK ditentukan assignment pesan, bukan sekadar percakapan:
 * Guru BK baru tidak membaca pesan lama, Guru BK lama tidak membaca pesan
 * setelah assignment berakhir.
 */
class MessagePolicy
{
    public function view(User $actor, Message $message): bool
    {
        if ($actor->isSystemAdmin()) {
            return true;
        }

        if ($message->sender_user_id === $actor->user_id) {
            return true;
        }

        if ($message->conversation()->where('student_user_id', $actor->user_id)->exists()) {
            return true;
        }

        return $actor->isCounselor()
            && $message->assignment()->where('teacher_user_id', $actor->user_id)->exists();
    }

    /**
     * Hanya pengirim yang boleh mengedit pesan sendiri.
     */
    public function update(User $actor, Message $message): bool
    {
        return $message->sender_user_id === $actor->user_id;
    }

    /**
     * Penghapusan pesan bukan operasi global; gunakan penyembunyian per akun.
     */
    public function delete(User $actor, Message $message): bool
    {
        return false;
    }

    public function hide(User $actor, Message $message): bool
    {
        return $this->view($actor, $message) && ! $actor->isSystemAdmin();
    }
}
