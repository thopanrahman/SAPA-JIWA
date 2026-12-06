<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

/**
 * Otorisasi pesan chat V2.
 *
 * Pengguna hanya dapat membaca pesan pada percakapannya sendiri dan hanya
 * dapat mengedit pesan yang ia kirim. Tidak ada akses lintas pengguna.
 */
class MessagePolicy
{
    public function view(User $actor, Message $message): bool
    {
        if ((int) $message->sender_user_id === (int) $actor->user_id) {
            return true;
        }

        return $message->conversation()
            ->where('student_user_id', $actor->user_id)
            ->exists();
    }

    /**
     * Hanya pengirim yang boleh mengedit pesan sendiri.
     */
    public function update(User $actor, Message $message): bool
    {
        return (int) $message->sender_user_id === (int) $actor->user_id;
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
        return $this->view($actor, $message);
    }
}
