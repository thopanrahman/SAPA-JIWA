<?php

namespace App\Policies;

use App\Models\SystemAlert;
use App\Models\User;

/**
 * Otorisasi Sistem Notifikasi Kendala.
 *
 * Tidak ada peran administratif di V2. Kedua role hanya diizinkan mengirim
 * laporan kendala manual dan melihat riwayat laporan miliknya sendiri.
 */
class SystemAlertPolicy
{
    public function viewAny(User $actor): bool
    {
        return false;
    }

    public function view(User $actor, SystemAlert $alert): bool
    {
        return false;
    }

    public function update(User $actor, SystemAlert $alert): bool
    {
        return false;
    }

    public function createManual(User $actor): bool
    {
        return true;
    }

    public function delete(User $actor, SystemAlert $alert): bool
    {
        return false;
    }
}
