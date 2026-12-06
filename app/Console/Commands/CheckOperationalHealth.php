<?php

namespace App\Console\Commands;

use App\Services\BackupManagerService;
use Illuminate\Console\Command;

/**
 * Pemeriksaan kesehatan operasional backup (jadwal terlewat & kapasitas disk).
 * Dijalankan berkala oleh Laravel Scheduler untuk memicu SystemAlert bila perlu.
 */
class CheckOperationalHealth extends Command
{
    protected $signature = 'sapa:ops:check';

    protected $description = 'Periksa jadwal backup terlewat dan kapasitas penyimpanan backup';

    public function handle(BackupManagerService $manager): int
    {
        $result = $manager->checkOperationalHealth();

        $this->line(sprintf(
            'Pemeriksaan operasional selesai | missed_backup=%s | disk_warning=%s | disk_used=%s%%',
            $result['missed_backup'] ? 'yes' : 'no',
            $result['disk_warning'] ? 'yes' : 'no',
            $result['disk_used_percent'] !== null ? number_format($result['disk_used_percent'], 1) : 'n/a',
        ));

        return self::SUCCESS;
    }
}
