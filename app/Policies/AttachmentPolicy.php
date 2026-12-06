<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Otorisasi lampiran V2: mengikuti akses pesan induknya.
 *
 * File disimpan privat dan hanya dapat diunduh oleh pemilik percakapan atau
 * pengirim pesan yang bersangkutan.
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
