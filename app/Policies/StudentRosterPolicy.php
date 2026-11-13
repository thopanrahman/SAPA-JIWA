<?php

namespace App\Policies;

use App\Models\StudentRoster;
use App\Models\User;

/**
 * Otorisasi data roster.
 *
 * Pengelola dapat mengubah roster; Guru BK hanya membaca; siswa hanya boleh
 * melihat roster miliknya sendiri (dan tidak pernah lewat ID milik siswa lain).
 */
class StudentRosterPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin() || $actor->isCounselor();
    }

    public function view(User $actor, StudentRoster $roster): bool
    {
        if ($actor->isSystemAdmin() || $actor->isCounselor()) {
            return true;
        }

        return $actor->isStudent() && $roster->user_id === $actor->user_id;
    }

    public function create(User $actor): bool
    {
        return $actor->isSystemAdmin();
    }

    public function update(User $actor, StudentRoster $roster): bool
    {
        return $actor->isSystemAdmin();
    }

    public function delete(User $actor, StudentRoster $roster): bool
    {
        return $actor->isSystemAdmin();
    }

    /**
     * Penghapusan permanen data siswa dilakukan setelah konfirmasi Guru BK.
     */
    public function deleteData(User $actor, StudentRoster $roster): bool
    {
        return $actor->isCounselor();
    }
}
