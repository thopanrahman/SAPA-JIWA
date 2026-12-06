<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\SystemAlert;
use App\Models\User;

/**
 * Notifikasi internal website.
 *
 * Isi notifikasi selalu generik: tidak memuat isi keluhan, isi pesan, maupun
 * data pribadi. Pada V2 tidak ada peran pendamping atau administrator, sehingga
 * keluhan dan pesan tidak menghasilkan notifikasi lintas pengguna.
 */
class NotificationService
{
    /**
     * Keluhan disimpan sebagai cerita pribadi; tidak ada penerima lintas akun.
     */
    public function complaintSubmitted(Complaint $complaint): void
    {
        // Sengaja tidak membuat notifikasi untuk akun lain.
    }

    /**
     * Pesan hanya milik pemilik ruang; tidak ada penerima lintas akun.
     */
    public function messageSent(Conversation $conversation, User $sender, bool $isUrgent = false): void
    {
        // Sengaja tidak membuat notifikasi untuk akun lain.
    }

    /**
     * Kendala sistem tetap dicatat, tanpa peran administrator di V2.
     */
    public function systemAlertCreated(SystemAlert $alert): void
    {
        // Tidak ada penerima administratif pada V2.
    }
}
