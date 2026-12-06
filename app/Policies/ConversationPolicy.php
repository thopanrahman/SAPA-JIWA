<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

/**
 * Otorisasi ruang cerita V2.
 *
 * Setiap pengguna hanya dapat mengakses percakapannya sendiri. Tidak ada role
 * yang memiliki akses lintas pengguna.
 */
class ConversationPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Conversation $conversation): bool
    {
        return (int) $conversation->student_user_id === (int) $actor->user_id;
    }

    public function create(User $actor): bool
    {
        return true;
    }

    public function sendMessage(User $actor, Conversation $conversation): bool
    {
        return $this->view($actor, $conversation);
    }

    /**
     * Menyembunyikan percakapan hanya dari tampilan akun sendiri.
     */
    public function hide(User $actor, Conversation $conversation): bool
    {
        return $this->view($actor, $conversation);
    }
}
