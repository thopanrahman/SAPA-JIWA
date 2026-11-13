<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

/**
 * Otorisasi keluhan.
 *
 * Keluhan bersifat immutable: tidak ada izin update/delete untuk role mana pun.
 * Guru BK membaca semua keluhan lama sesuai PRD; siswa hanya keluhannya sendiri.
 */
class ComplaintPolicy
{
    public function viewAny(User $actor): bool
    {
        // Siswa melihat daftar keluhannya sendiri; Guru BK melihat semua;
        // Pengelola memiliki akses operasional yang diaudit.
        return true;
    }

    public function view(User $actor, Complaint $complaint): bool
    {
        if ($actor->isSystemAdmin() || $actor->isCounselor()) {
            return true;
        }

        return $complaint->student_user_id === $actor->user_id;
    }

    public function create(User $actor): bool
    {
        return $actor->isStudent();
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
        return $complaint->student_user_id === $actor->user_id;
    }
}
