<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Notifikasi internal website.
 *
 * Isi notifikasi selalu generik: tidak memuat isi keluhan, isi pesan, maupun
 * data pribadi siswa. Notifikasi hanya memberi tahu bahwa ada aktivitas baru.
 */
class NotificationService
{
    /**
     * Keluhan baru: semua Guru BK aktif diberi tahu. Prioritas memakai judul
     * berbeda, tetapi tetap tanpa isi keluhan.
     */
    public function complaintSubmitted(Complaint $complaint): void
    {
        $counselors = User::query()
            ->where('role', User::ROLE_COUNSELOR)
            ->where('is_active', true)
            ->get();

        $title = $complaint->is_urgent
            ? 'Laporan membutuhkan perhatian khusus'
            : 'Ada keluhan baru';

        $message = $complaint->is_urgent
            ? 'Ada keluhan yang ditandai prioritas. Buka daftar keluhan untuk menindaklanjuti.'
            : 'Ada keluhan baru dari siswa. Buka daftar keluhan untuk membacanya.';

        DB::transaction(function () use ($counselors, $title, $message): void {
            foreach ($counselors as $counselor) {
                Notification::create([
                    'user_id' => $counselor->user_id,
                    'title' => $title,
                    'message' => $message,
                ]);
            }
        });
    }

    /**
     * Pesan baru: hanya penerima yang berhak (Guru BK aktif atau siswa).
     */
    public function messageSent(Conversation $conversation, User $sender, bool $isUrgent = false): void
    {
        if ($sender->isStudent()) {
            $recipient = $conversation->assignments()
                ->whereNull('ended_at')
                ->with('teacher')
                ->first()
                ?->teacher;
        } else {
            $recipient = $conversation->student;
        }

        if ($recipient === null || ! $recipient->is_active || $recipient->user_id === $sender->user_id) {
            return;
        }

        $title = $sender->isStudent() ? 'Ada pesan baru dari siswa' : 'Guru BK mengirimkan balasan baru';
        $message = $isUrgent
            ? 'Ada pesan baru yang ditandai prioritas. Buka percakapan untuk membacanya.'
            : 'Ada pesan baru. Buka percakapan untuk membacanya.';

        Notification::create([
            'user_id' => $recipient->user_id,
            'title' => $title,
            'message' => $message,
        ]);
    }
}
