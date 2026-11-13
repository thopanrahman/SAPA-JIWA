<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Backup harian database dan lampiran.
 *
 * Menyimpan dump PostgreSQL (format custom) dan arsip lampiran privat.
 * Retensi harian 30 hari; arsip bulanan 3 bulan (dibuat pada tanggal 1).
 * Jalankan terjadwal lewat scheduler.
 */
class BackupDatabase extends Command
{
    protected $signature = 'sapa:backup {--dry-run : Tampilkan rencana tanpa menjalankan}';

    protected $description = 'Backup database PostgreSQL dan lampiran privat SAPA JIWA';

    public function handle(): int
    {
        $connection = config('database.connections.pgsql');
        $directory = storage_path('app/'.config('sapa.backup.directory', 'backups'));
        $timestamp = now()->format('Ymd-His');
        $dumpPath = $directory.'/sapa_jiwa-'.$timestamp.'.dump';
        $zipPath = $directory.'/attachments-'.$timestamp.'.zip';
        $pgDump = (string) config('sapa.backup.pg_dump');

        $command = [
            $pgDump,
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--dbname='.$connection['database'],
            '--host='.$connection['host'],
            '--port='.(string) $connection['port'],
            '--username='.$connection['username'],
            '--file='.$dumpPath,
        ];

        if ($this->option('dry-run')) {
            $this->line('Rencana backup:');
            $this->line('  database : '.implode(' ', array_map(
                fn (string $part): string => str_starts_with($part, '--file=')
                    ? '--file=<backup>.dump'
                    : $part,
                $command,
            )));
            $this->line('  lampiran : '.$zipPath);
            $this->line('  folder   : '.$directory);

            return self::SUCCESS;
        }

        File::ensureDirectoryExists($directory);

        $result = Process::env(['PGPASSWORD' => (string) $connection['password']])
            ->timeout(600)
            ->run($command);

        if (! $result->successful()) {
            $this->error('pg_dump gagal.');
            $this->line($result->errorOutput());

            return self::FAILURE;
        }

        $this->archiveAttachments($zipPath);

        $this->pruneDaily($directory);
        $this->monthlyArchive($directory, $dumpPath, $zipPath);

        $this->logSummary('backup selesai', [
            'database' => $dumpPath,
            'attachments' => $zipPath,
        ]);

        $this->info('Backup selesai: '.basename($dumpPath));

        return self::SUCCESS;
    }

    private function archiveAttachments(string $zipPath): void
    {
        $source = Storage::disk('local')->path('attachments');
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat arsip lampiran.');
        }

        if (is_dir($source)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($files as $file) {
                if ($file->isFile()) {
                    $zip->addFile(
                        $file->getPathname(),
                        'attachments/'.substr($file->getPathname(), strlen($source) + 1),
                    );
                }
            }
        }

        $zip->close();
    }

    private function pruneDaily(string $directory): void
    {
        $deadline = now()->subDays((int) config('sapa.backup.daily_retention_days', 30))->getTimestamp();

        foreach (glob($directory.'/*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $deadline) {
                @unlink($file);
            }
        }
    }

    private function monthlyArchive(string $directory, string $dumpPath, string $zipPath): void
    {
        if (now()->day !== 1) {
            return;
        }

        $monthly = $directory.'/monthly';
        File::ensureDirectoryExists($monthly);

        @copy($dumpPath, $monthly.'/'.basename($dumpPath));
        @copy($zipPath, $monthly.'/'.basename($zipPath));

        $deadline = now()->subMonths((int) config('sapa.backup.monthly_retention_months', 3))->getTimestamp();

        foreach (glob($monthly.'/*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $deadline) {
                @unlink($file);
            }
        }
    }

    /**
     * @param  array<string, string>  $context
     */
    private function logSummary(string $message, array $context): void
    {
        $line = now()->toIso8601String().' '.$message.' '.json_encode($context).PHP_EOL;
        File::append(storage_path('logs/backup.log'), $line);
    }
}
