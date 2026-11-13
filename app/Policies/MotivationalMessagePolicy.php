<?php

namespace App\Policies;

use App\Models\MotivationalMessage;
use App\Models\User;

/**
 * Otorisasi pesan motivasi: Guru BK membuat, semua peran membaca.
 */
class MotivationalMessagePolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->isCounselor();
    }

    public function delete(User $actor, MotivationalMessage $message): bool
    {
        return $actor->isCounselor();
    }
}
