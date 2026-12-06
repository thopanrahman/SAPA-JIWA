<?php

namespace App\Console\Commands;

use App\Contracts\MalwareScanner;
use Illuminate\Console\Command;

/**
 * Pemeriksaan kesehatan koneksi daemon ClamAV untuk verifikasi staging/operasional.
 *
 * Perintah ini hanya memeriksa konfigurasi dan mengirim PING melalui kontrak
 * MalwareScanner; tidak pernah menyalakan layanan ClamAV maupun mengubah data.
 */
class CheckClamAvHealth extends Command
{
    protected $signature = 'sapa:clamav:health';

    protected $description = 'Periksa status konfigurasi dan kesehatan koneksi daemon ClamAV';

    public function handle(MalwareScanner $scanner): int
    {
        $enabled = (bool) config('sapa.clamav.enabled', false);
        $isProduction = app()->isProduction();
        $allowBypass = (bool) config('sapa.clamav.allow_bypass_in_non_production', false);
        $socket = trim((string) config('sapa.clamav.socket', ''));
        $transport = $socket !== '' ? 'unix_socket' : 'tcp';

        $this->line(sprintf(
            'ClamAV config | env=%s | enabled=%s | transport=%s | engine=%s',
            (string) config('app.env'),
            $enabled ? 'true' : 'false',
            $transport,
            $scanner->engineName(),
        ));

        if (! $enabled) {
            if (! $isProduction && $allowBypass) {
                $this->warn('ClamAV nonaktif dengan bypass eksplisit non-produksi. Jangan gunakan konfigurasi ini di produksi.');

                return self::SUCCESS;
            }

            $this->error('ClamAV tidak aktif. Kebijakan fail-closed akan menolak unggahan lampiran.');

            return self::FAILURE;
        }

        if ($scanner->ping()) {
            $this->info('Daemon ClamAV merespons PONG dan siap memindai lampiran.');

            return self::SUCCESS;
        }

        $this->error('Daemon ClamAV tidak merespons PONG. Unggahan lampiran akan ditolak sementara (fail-closed).');

        return self::FAILURE;
    }
}
