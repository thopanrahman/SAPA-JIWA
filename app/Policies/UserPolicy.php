<?php

namespace App\Policies;

use App\Models\User;

/**
 * Otorisasi akun pengguna.
 *
 * Pengelola Sistem mengelola akun; setiap pengguna boleh melihat data akunnya
 * sendiri, tetapi tidak boleh mengubah role atau akun lain.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin();
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->isSystemAdmin() || $actor->user_id === $target->user_id;
    }

    public function create(User $actor): bool
    {
        return $actor->isSystemAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isSystemAdmin() || $actor->user_id === $target->user_id;
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->isSystemAdmin() && $actor->user_id !== $target->user_id;
    }

    public function changeRole(User $actor): bool
    {
        return $actor->isSystemAdmin();
    }
}
