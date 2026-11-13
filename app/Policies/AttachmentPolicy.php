<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Otorisasi lampiran: mengikuti akses pesan induknya.
 *
 * File disimpan privat dan hanya dapat diunduh melalui route terotorisasi.
 */
class AttachmentPolicy
{
    public function download(User $actor, Attachment $attachment): bool
    {
        $message = $attachment->message;

        if ($message === null) {
            return false;
        }

        return Gate::forUser($actor)->allows('view', $message);
    }

    public function hide(User $actor, Attachment $attachment): bool
    {
        return $this->download($actor, $attachment);
    }
}
