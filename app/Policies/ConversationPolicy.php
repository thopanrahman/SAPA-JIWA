<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

/**
 * Otorisasi percakapan.
 *
 * Siswa hanya percakapannya sendiri. Guru BK hanya percakapan yang pernah
 * ditugaskan kepadanya; mengirim pesan hanya selama assignment aktif.
 */
class ConversationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin() || $actor->isCounselor();
    }

    public function view(User $actor, Conversation $conversation): bool
    {
        if ($actor->isSystemAdmin()) {
            return true;
        }

        if ($conversation->student_user_id === $actor->user_id) {
            return true;
        }

        return $actor->isCounselor()
            && $conversation->assignments()->where('teacher_user_id', $actor->user_id)->exists();
    }

    public function create(User $actor): bool
    {
        return $actor->isStudent();
    }

    /**
     * Mengirim pesan hanya pada assignment yang masih aktif.
     */
    public function sendMessage(User $actor, Conversation $conversation): bool
    {
        $hasActiveAssignment = $conversation->assignments()
            ->whereNull('ended_at')
            ->exists();

        if (! $hasActiveAssignment) {
            return false;
        }

        if ($conversation->student_user_id === $actor->user_id) {
            return true;
        }

        return $actor->isCounselor()
            && $conversation->assignments()
                ->where('teacher_user_id', $actor->user_id)
                ->whereNull('ended_at')
                ->exists();
    }

    /**
     * Menyembunyikan percakapan hanya dari tampilan akun sendiri.
     */
    public function hide(User $actor, Conversation $conversation): bool
    {
        return $this->view($actor, $conversation) && ! $actor->isSystemAdmin();
    }
}
