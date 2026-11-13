<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

/**
 * Otorisasi kelas.
 */
class SchoolClassPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSystemAdmin();
    }

    public function view(User $actor, SchoolClass $class): bool
    {
        return $actor->isSystemAdmin() || $actor->isCounselor();
    }

    public function create(User $actor): bool
    {
        return $actor->isSystemAdmin();
    }

    public function update(User $actor, SchoolClass $class): bool
    {
        return $actor->isSystemAdmin();
    }

    public function delete(User $actor, SchoolClass $class): bool
    {
        return $actor->isSystemAdmin();
    }
}
