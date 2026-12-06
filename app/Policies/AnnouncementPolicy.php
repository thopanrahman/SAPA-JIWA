<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

/**
 * Otorisasi pengumuman V2.
 *
 * Pengumuman dikelola melalui source code/seed, bukan melalui aplikasi.
 * Semua pengguna hanya dapat membaca pengumuman yang sudah diterbitkan.
 */
class AnnouncementPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Announcement $announcement): bool
    {
        return $announcement->published_at !== null && $announcement->published_at->isPast();
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, Announcement $announcement): bool
    {
        return false;
    }

    public function delete(User $actor, Announcement $announcement): bool
    {
        return false;
    }
}
