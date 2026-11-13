<?php

namespace App\Policies;

use App\Models\ActivationCode;
use App\Models\User;

/**
 * Otorisasi kode aktivasi.
 *
 * Guru BK membuat dan mencabut kode kelas; Pengelola dapat melihat riwayatnya
 * untuk keperluan operasional.
 */
class ActivationCodePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isCounselor() || $actor->isSystemAdmin();
    }

    public function view(User $actor, ActivationCode $code): bool
    {
        return $actor->isCounselor() || $actor->isSystemAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isCounselor();
    }

    public function revoke(User $actor, ActivationCode $code): bool
    {
        return $actor->isCounselor() || $actor->isSystemAdmin();
    }
}
