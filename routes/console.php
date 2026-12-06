<?php

use App\Services\SystemSettingsService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$backupTime = '01:00';
try {
    $configuredTime = app(SystemSettingsService::class)->getString('backup_schedule_time', '01:00');
    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $configuredTime) === 1) {
        $backupTime = $configuredTime;
    }
} catch (Throwable) {
    $backupTime = '01:00';
}

// Backup harian database + lampiran; arsip bulanan dibuat otomatis pada tanggal 1.
Schedule::command('sapa:backup')->dailyAt($backupTime);

// Pemeriksaan operasional berkala: deteksi jadwal backup terlewat & kapasitas disk.
Schedule::command('sapa:ops:check')->hourly();

// Pemberitahuan masa retensi data siswa lulus (keputusan hapus tetap manual).
Schedule::command('sapa:retention-notify')->dailyAt('07:00');
