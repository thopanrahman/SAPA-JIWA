<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

/**
 * Otorisasi pengumuman.
 *
 * Guru BK membuat, mengubah, dan menghapus pengumuman. Siswa hanya membaca
 * pengumuman yang sudah diterbitkan.
 */
class AnnouncementPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Announcement $announcement): bool
    {
        if ($actor->isCounselor() || $actor->isSystemAdmin()) {
            return true;
        }

        return $announcement->published_at !== null && $announcement->published_at->isPast();
    }

    public function create(User $actor): bool
    {
        return $actor->isCounselor();
    }

    public function update(User $actor, Announcement $announcement): bool
    {
        return $actor->isCounselor();
    }

    public function delete(User $actor, Announcement $announcement): bool
    {
        return $actor->isCounselor();
    }
}
