<?php

namespace App\Policies;

use App\Models\MotivationalMessage;
use App\Models\User;

/**
 * Otorisasi pesan motivasi V2.
 *
 * Pesan motivasi dikelola melalui source code/seed. Semua pengguna hanya
 * dapat membacanya.
 */
class MotivationalMessagePolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function delete(User $actor, MotivationalMessage $message): bool
    {
        return false;
    }
}
