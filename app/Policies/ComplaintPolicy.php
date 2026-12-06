<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

/**
 * Otorisasi keluhan V2.
 *
 * Keluhan bersifat immutable dan hanya dapat dilihat pemiliknya. Tidak ada
 * role yang memiliki akses membaca keluhan pengguna lain.
 */
class ComplaintPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Complaint $complaint): bool
    {
        return (int) $complaint->student_user_id === (int) $actor->user_id;
    }

    public function create(User $actor): bool
    {
        return true;
    }

    public function update(User $actor, Complaint $complaint): bool
    {
        return false;
    }

    public function delete(User $actor, Complaint $complaint): bool
    {
        return false;
    }

    /**
     * Menyembunyikan dari tampilan akun sendiri (bukan penghapusan global).
     */
    public function hide(User $actor, Complaint $complaint): bool
    {
        return $this->view($actor, $complaint);
    }
}
