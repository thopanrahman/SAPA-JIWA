<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pengiriman keluhan siswa.
 *
 * Keluhan bersifat immutable: dibuat sekali, tanpa update/delete. Keluhan
 * pertama juga membuat ruang percakapan permanen siswa (satu per siswa).
 */
class ComplaintService
{
    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * @param  array{feeling: string, category: string, content: string, is_urgent?: bool}  $data
     */
    public function submit(User $student, array $data): Complaint
    {
        return DB::transaction(function () use ($student, $data): Complaint {
            $complaint = Complaint::create([
                'student_user_id' => $student->user_id,
                'feeling' => $data['feeling'],
                'category' => $data['category'],
                'content' => trim($data['content']),
                'is_urgent' => (bool) ($data['is_urgent'] ?? false),
            ]);

            // Satu ruang percakapan permanen per siswa, dibuat setelah keluhan
            // pertama. `insertOrIgnore` = ON CONFLICT DO NOTHING pada unique
            // student_user_id, sehingga submit bersamaan tidak melempar error.
            Conversation::query()->insertOrIgnore([
                'student_user_id' => $student->user_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            AuditLogger::log(
                'complaint.submitted',
                $student,
                'complaints',
                (string) $complaint->complaint_id,
                [
                    'category' => $complaint->category,
                    'is_urgent' => $complaint->is_urgent,
                ],
            );

            $this->notifications->complaintSubmitted($complaint);

            return $complaint;
        });
    }
}
