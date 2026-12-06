<?php

namespace App\Console\Commands;

use App\Services\BackupManagerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ListBackups extends Command
{
    protected $signature = 'sapa:backup:list';

    protected $description = 'Daftar berkas backup SAPA JIWA';

    public function handle(BackupManagerService $manager): int
    {
        $directory = $manager->backupDirectory();

        if (! File::isDirectory($directory)) {
            $this->info('Belum ada backup.');

            return self::SUCCESS;
        }

        $files = collect(File::files($directory))
            ->filter(fn ($file): bool => preg_match('/\.(?:dump|dump\.enc|zip|zip\.enc)$/i', $file->getFilename()) === 1)
            ->sortByDesc(fn ($file): int => $file->getMTime())
            ->values();

        if ($files->isEmpty()) {
            $this->info('Belum ada backup.');

            return self::SUCCESS;
        }

        $this->table(
            ['Berkas', 'Terenkripsi', 'SHA-256', 'Ukuran (MB)', 'Waktu'],
            $files->map(fn ($file): array => [
                $file->getFilename(),
                str_ends_with(strtolower($file->getFilename()), '.enc') ? 'Ya (AES-256-GCM)' : 'Tidak',
                is_file($file->getPathname().'.sha256') ? 'Tersedia' : 'Tidak ada',
                number_format($file->getSize() / 1024 / 1024, 2),
                date('d/m/Y H:i', $file->getMTime()),
            ])->all(),
        );

        return self::SUCCESS;
    }
}
