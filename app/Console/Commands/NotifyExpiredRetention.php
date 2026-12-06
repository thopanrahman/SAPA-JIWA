<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\StudentRoster;
use App\Models\User;
use App\Services\SystemAlertService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Memberi tahu Guru BK bahwa masa retensi data siswa lulus telah berakhir.
 *
 * Penghapusan tetap keputusan manual Guru BK, bukan otomatis.
 */
class NotifyExpiredRetention extends Command
{
    protected $signature = 'sapa:retention-notify';

    protected $description = 'Beri tahu Guru BK tentang data siswa lulus yang masa retensinya berakhir';

    public function handle(): int
    {
        try {
            $deadline = now()->subYears((int) config('sapa.retention.years_after_graduation', 1));

            $rosters = StudentRoster::query()
                ->where('student_status', 'graduated')
                ->whereNotNull('graduated_at')
                ->where('graduated_at', '<=', $deadline)
                ->whereNotNull('user_id')
                ->get();

            $counselors = User::query()
                ->where('role', User::ROLE_COUNSELOR)
                ->where('is_active', true)
                ->get();

            $created = 0;

            foreach ($rosters as $roster) {
                $title = 'Masa retensi data berakhir';
                $message = "Masa retensi data siswa {$roster->student_name} telah berakhir. Tinjau apakah data akan dihapus permanen.";

                foreach ($counselors as $counselor) {
                    $exists = Notification::query()
                        ->where('user_id', $counselor->user_id)
                        ->where('title', $title)
                        ->where('message', $message)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    Notification::create([
                        'user_id' => $counselor->user_id,
                        'title' => $title,
                        'message' => $message,
                    ]);

                    $created++;
                }
            }

            $this->info("Notifikasi retensi dibuat: {$created}.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            app(SystemAlertService::class)->recordSchedulerFailure(
                'sapa:retention-notify',
                $exception->getMessage(),
            );
            $this->error('Gagal menjalankan pemeriksaan retensi data.');

            return self::FAILURE;
        }
    }
}
