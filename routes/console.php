<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup harian database + lampiran; arsip bulanan dibuat otomatis oleh perintah.
Schedule::command('sapa:backup')->dailyAt('01:00');

// Pemberitahuan masa retensi data siswa lulus (keputusan hapus tetap manual).
Schedule::command('sapa:retention-notify')->dailyAt('07:00');
