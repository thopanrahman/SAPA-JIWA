<?php

namespace App\Services;

use App\Contracts\MalwareScanner;
use App\Models\Attachment;
use App\Models\Message;
use App\Models\User;
use App\Services\Malware\MalwareScanResult;
use App\Services\Malware\StagedAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Validasi, pemindaian malware fail-closed (ClamAV), karantina aman, dan
 * penyimpanan privat lampiran pesan.
 *
 * Alur aman:
 * 1. Validasi jumlah, ukuran, ekstensi whitelist, MIME `finfo`, dan magic-byte.
 * 2. Staging sementara di disk privat (`storage/app/private/attachments-staging`)
 *    yang tidak dapat diakses pengguna maupun ikut ter-backup.
 * 3. Pemindaian malware satu kali per berkas melalui kontrak `MalwareScanner`
 *    dengan kebijakan fail-closed mutlak.
 * 4. Berkas terinfeksi ditolak & dikarantina ke `attachments-quarantine` (atau
 *    dihapus sesuai konfigurasi); berkas gagal pindai ditolak sementara & seluruh
 *    berkas sementara langsung dibersihkan.
 * 5. Hanya berkas berstatus `clean` yang dipindahkan ke `attachments/YYYY/MM`
 *    dan dicatat di tabel `attachments`.
 */
class AttachmentService
{
    public const MAX_FILES = 5;

    public const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public const MAX_TOTAL_BYTES = 50 * 1024 * 1024;

    private const ALLOWED = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'txt' => ['text/plain'],
        'csv' => ['text/plain', 'text/csv', 'application/csv'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
    ];

    public function __construct(
        private readonly ?MalwareScanner $scanner = null,
    ) {}

    public function maxFiles(): int
    {
        $configured = app(SystemSettingsService::class)->getInt('upload_max_files', self::MAX_FILES);

        return max(1, min(self::MAX_FILES, $configured));
    }

    public function maxFileBytes(): int
    {
        $configuredMb = app(SystemSettingsService::class)->getInt('upload_max_file_mb', 10);
        $safeMb = max(1, min(10, $configuredMb));

        return $safeMb * 1024 * 1024;
    }

    /**
     * Validasi awal berkas (jumlah, ukuran, ekstensi, MIME, dan signature dasar).
     *
     * @param  array<int, UploadedFile>  $files
     *
     * @throws ValidationException
     */
    public function assertValid(array $files): void
    {
        $maxFiles = $this->maxFiles();
        $maxFileBytes = $this->maxFileBytes();
        $maxFileMb = (int) round($maxFileBytes / 1024 / 1024);

        if (count($files) > $maxFiles) {
            throw ValidationException::withMessages([
                'attachments' => 'Maksimal '.$maxFiles.' lampiran per pesan.',
            ]);
        }

        $total = 0;

        foreach ($files as $file) {
            $size = (int) ($file->getSize() ?? 0);
            $total += $size;

            if ($size > $maxFileBytes) {
                throw ValidationException::withMessages([
                    'attachments' => "Setiap lampiran maksimal {$maxFileMb} MB.",
                ]);
            }

            $extension = strtolower($file->getClientOriginalExtension());

            if (! isset(self::ALLOWED[$extension])) {
                throw ValidationException::withMessages([
                    'attachments' => "Tipe berkas .{$extension} tidak diizinkan.",
                ]);
            }

            $detected = $this->detectMime($file);

            if (! in_array($detected, self::ALLOWED[$extension], true)) {
                throw ValidationException::withMessages([
                    'attachments' => 'Isi berkas tidak sesuai dengan ekstensinya.',
                ]);
            }

            $this->assertSignatureMatches($file, $extension, $detected);
        }

        if ($total > self::MAX_TOTAL_BYTES) {
            throw ValidationException::withMessages([
                'attachments' => 'Total ukuran lampiran maksimal 50 MB per pengiriman.',
            ]);
        }
    }

    /**
     * Memvalidasi, menempatkan sementara di area staging privat, dan memindai
     * setiap berkas satu kali melalui MalwareScanner sebelum pesan/lampiran
     * dipublikasikan.
     *
     * @param  array<int, UploadedFile>  $files
     * @return list<StagedAttachment>
     *
     * @throws ValidationException
     */
    public function prepareAndScan(array $files, ?User $actor = null): array
    {
        if ($files === []) {
            return [];
        }

        $this->assertValid($files);

        $disk = Storage::disk('local');
        $stagingDir = $this->stagingDirectory();
        $scanner = $this->scanner();

        /** @var list<StagedAttachment> $staged */
        $staged = [];
        /** @var list<string> $trackedStagingKeys */
        $trackedStagingKeys = [];

        try {
            foreach ($files as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                $detectedMime = $this->detectMime($file);
                $sizeBytes = (int) ($file->getSize() ?? 0);
                $originalName = $this->safeOriginalName($file->getClientOriginalName(), $extension);
                $tempName = Str::random(40).'.'.$extension;

                try {
                    $stagingKey = $disk->putFileAs($stagingDir, $file, $tempName);
                } catch (Throwable $exception) {
                    $this->deleteStagingKeys($trackedStagingKeys);
                    app(SystemAlertService::class)->recordStorageFailure(
                        'attachment.staging',
                        $actor,
                        $exception->getMessage(),
                    );

                    throw new RuntimeException('Gagal menyiapkan ruang pemindaian lampiran privat.', previous: $exception);
                }

                if ($stagingKey === false || ! is_string($stagingKey) || $stagingKey === '') {
                    $this->deleteStagingKeys($trackedStagingKeys);
                    app(SystemAlertService::class)->recordStorageFailure(
                        'attachment.staging',
                        $actor,
                        'Operasi staging disk lokal mengembalikan false.',
                    );

                    throw new RuntimeException('Gagal menyiapkan ruang pemindaian lampiran privat.');
                }

                $trackedStagingKeys[] = $stagingKey;
                $absoluteStagingPath = $disk->path($stagingKey);

                try {
                    $result = $scanner->scanFile($absoluteStagingPath);
                } catch (Throwable $exception) {
                    $result = MalwareScanResult::error(
                        'Pengecualian tak terduga saat memindai: '.class_basename($exception),
                        $scanner->engineName(),
                    );
                }

                if ($result->isClean()) {
                    $staged[] = new StagedAttachment(
                        stagingKey: $stagingKey,
                        extension: $extension,
                        originalName: $originalName,
                        mimeTypeDetected: $detectedMime,
                        sizeBytes: $sizeBytes,
                        scanEngine: $result->engine,
                        scannedAt: now(),
                    );

                    continue;
                }

                if ($result->isInfected()) {
                    // Pisahkan kunci berkas terinfeksi untuk dikarantina/dihapus secara khusus,
                    // lalu bersihkan seluruh berkas staging lain pada batch yang sama.
                    $otherKeys = array_values(array_filter(
                        $trackedStagingKeys,
                        static fn (string $key): bool => $key !== $stagingKey,
                    ));
                    $this->deleteStagingKeys($otherKeys);

                    $this->handleInfectedStagedFile(
                        stagingKey: $stagingKey,
                        extension: $extension,
                        detectedMime: $detectedMime,
                        sizeBytes: $sizeBytes,
                        result: $result,
                        actor: $actor,
                    );

                    throw ValidationException::withMessages([
                        'attachments' => 'Lampiran ditolak karena gagal pemeriksaan keamanan berkas. Pastikan berkas aman sebelum mengunggah ulang.',
                    ]);
                }

                // Fail-closed: unavailable, timeout, invalid_response, atau error tidak pernah dianggap bersih.
                $this->deleteStagingKeys($trackedStagingKeys);
                $this->handleFailedScan(
                    result: $result,
                    extension: $extension,
                    sizeBytes: $sizeBytes,
                    actor: $actor,
                );

                throw ValidationException::withMessages([
                    'attachments' => 'Layanan pemeriksaan keamanan lampiran sedang tidak tersedia. Unggahan lampiran ditolak sementara, silakan coba beberapa saat lagi.',
                ]);
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->deleteStagingKeys($trackedStagingKeys);

            throw $exception;
        }

        return $staged;
    }

    public function attachmentsDiskName(): string
    {
        return (string) config('sapa.storage.attachments_disk', 'local');
    }

    /**
     * Mempublikasikan batch lampiran yang sudah terverifikasi `clean` dari
     * area staging lokal ke penyimpanan privat (S3 atau disk lokal) lalu
     * menyimpannya ke database.
     *
     * @param  list<StagedAttachment>  $stagedAttachments
     * @return array<int, Attachment>
     */
    public function publishStaged(Message $message, array $stagedAttachments): array
    {
        if ($stagedAttachments === []) {
            return [];
        }

        $stagingDisk = Storage::disk('local');
        $targetDiskName = $this->attachmentsDiskName();
        $targetDisk = Storage::disk($targetDiskName);
        $publishedKeys = [];
        $remainingStaging = array_map(
            static fn (StagedAttachment $item): string => $item->stagingKey,
            $stagedAttachments,
        );

        try {
            $records = [];

            foreach ($stagedAttachments as $item) {
                $targetDirectory = 'attachments/'.now()->format('Y/m');
                $targetKey = $targetDirectory.'/'.Str::random(40).'.'.$item->extension;

                try {
                    if ($targetDiskName === 'local') {
                        $moved = $targetDisk->move($item->stagingKey, $targetKey);
                    } else {
                        $stream = @fopen($stagingDisk->path($item->stagingKey), 'rb');
                        if ($stream === false) {
                            $moved = false;
                        } else {
                            try {
                                $moved = (bool) $targetDisk->put($targetKey, $stream, ['visibility' => 'private']);
                            } finally {
                                if (is_resource($stream)) {
                                    fclose($stream);
                                }
                            }
                        }

                        if ($moved) {
                            $this->deleteStagingKeys([$item->stagingKey]);
                        }
                    }
                } catch (Throwable $exception) {
                    app(SystemAlertService::class)->recordStorageFailure(
                        'attachment.publish',
                        $message->sender,
                        $exception->getMessage(),
                    );

                    throw new RuntimeException('Gagal menyimpan berkas lampiran ke penyimpanan privat.', previous: $exception);
                }

                if (! $moved) {
                    app(SystemAlertService::class)->recordStorageFailure(
                        'attachment.publish',
                        $message->sender,
                        'Operasi pemindahan berkas dari staging ke penyimpanan privat gagal.',
                    );

                    throw new RuntimeException('Gagal menyimpan berkas lampiran ke penyimpanan privat.');
                }

                $publishedKeys[] = $targetKey;
                $remainingStaging = array_values(array_filter(
                    $remainingStaging,
                    static fn (string $key): bool => $key !== $item->stagingKey,
                ));

                $records[] = [
                    'storage_key' => $targetKey,
                    'item' => $item,
                ];
            }

            return DB::transaction(function () use ($message, $records): array {
                $stored = [];

                foreach ($records as $entry) {
                    /** @var StagedAttachment $item */
                    $item = $entry['item'];

                    $attachment = new Attachment([
                        'message_id' => $message->message_id,
                        'storage_key' => $entry['storage_key'],
                        'original_name' => $item->originalName,
                        'mime_type_detected' => $item->mimeTypeDetected,
                        'size_bytes' => $item->sizeBytes,
                        'scan_status' => Attachment::SCAN_CLEAN,
                        'scanned_at' => $item->scannedAt,
                        'scan_engine' => Str::limit($item->scanEngine, 50, ''),
                    ]);
                    $attachment->created_at = now();
                    $attachment->save();

                    $stored[] = $attachment;
                }

                return $stored;
            });
        } catch (Throwable $exception) {
            if ($publishedKeys !== []) {
                try {
                    $targetDisk->delete($publishedKeys);
                } catch (Throwable) {
                    // Abaikan error sekunder saat rollback penyimpanan.
                }
            }

            $this->deleteStagingKeys($remainingStaging);

            throw $exception;
        }
    }

    /**
     * Membersihkan seluruh berkas sementara di staging (dipanggil saat proses
     * penyimpanan pesan gagal setelah pemindaian selesai).
     *
     * @param  list<StagedAttachment>  $stagedAttachments
     */
    public function cleanupStaged(array $stagedAttachments): void
    {
        if ($stagedAttachments === []) {
            return;
        }

        $keys = array_map(
            static fn (StagedAttachment $item): string => $item->stagingKey,
            $stagedAttachments,
        );

        $this->deleteStagingKeys($keys);
    }

    /**
     * Validasi, pindai, dan simpan lampiran langsung untuk pesan yang sudah ada.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, Attachment>
     */
    public function storeFor(Message $message, array $files): array
    {
        $staged = $this->prepareAndScan($files, $message->sender);

        try {
            return $this->publishStaged($message, $staged);
        } catch (Throwable $exception) {
            $this->cleanupStaged($staged);

            throw $exception;
        }
    }

    private function handleInfectedStagedFile(
        string $stagingKey,
        string $extension,
        string $detectedMime,
        int $sizeBytes,
        MalwareScanResult $result,
        ?User $actor,
    ): void {
        $disk = Storage::disk('local');
        $quarantineId = 'QRT-'.now()->format('YmdHis').'-'.strtoupper(Str::random(8));
        $configuredAction = strtolower(trim((string) config('sapa.clamav.infected_action', 'quarantine')));
        $action = $configuredAction === 'delete' ? 'delete' : 'quarantine';

        if ($action === 'quarantine') {
            $quarantineDir = $this->quarantineDirectory();
            $quarantineKey = $quarantineDir.'/'.now()->format('Y/m').'/'.$quarantineId.'.quarantine';

            $moved = false;

            try {
                $moved = $disk->move($stagingKey, $quarantineKey);
            } catch (Throwable) {
                $moved = false;
            }

            if (! $moved) {
                // Jika pemindahan ke karantina gagal, hapus berkas staging segera agar tidak tertinggal.
                $this->deleteStagingKeys([$stagingKey]);
                $action = 'delete';
            }
        } else {
            $this->deleteStagingKeys([$stagingKey]);
        }

        // Catat peristiwa operasional tanpa isi berkas, nama berkas asli, atau isi pesan percakapan.
        try {
            Log::warning('Pemindaian malware mendeteksi berkas berbahaya dan menolak unggahan.', [
                'event' => 'attachment.malware_detected',
                'quarantine_id' => $quarantineId,
                'quarantine_action' => $action,
                'engine' => $result->engine,
                'signature' => $result->signature,
                'extension' => $extension,
                'mime_type' => $detectedMime,
                'size_bytes' => $sizeBytes,
                'duration_ms' => $result->durationMs,
                'actor_role' => $actor?->role ?? 'unknown',
            ]);
        } catch (Throwable) {
            // Fail-safe logger.
        }

        try {
            AuditLogger::log(
                'attachment.malware_rejected',
                $actor,
                'attachments',
                $quarantineId,
                [
                    'quarantine_id' => $quarantineId,
                    'quarantine_action' => $action,
                    'scan_status' => Attachment::SCAN_INFECTED,
                    'engine' => $result->engine,
                    'extension' => $extension,
                    'size_bytes' => $sizeBytes,
                ],
                result: 'rejected',
            );
        } catch (Throwable) {
            // Fail-safe audit log.
        }

        app(SystemAlertService::class)->recordMalwareDetected(
            actor: $actor,
            quarantineId: $quarantineId,
            extension: $extension,
            sizeBytes: $sizeBytes,
            quarantineAction: $action,
        );
    }

    private function handleFailedScan(
        MalwareScanResult $result,
        string $extension,
        int $sizeBytes,
        ?User $actor,
    ): void {
        try {
            Log::error('Pemindaian malware gagal dijalankan; unggahan ditolak sementara (fail-closed).', [
                'event' => 'attachment.scan_failed',
                'scan_status' => $result->status,
                'engine' => $result->engine,
                'reason' => AlertSanitizer::sanitizeText((string) ($result->reason ?? ''), 250),
                'extension' => $extension,
                'size_bytes' => $sizeBytes,
                'duration_ms' => $result->durationMs,
                'actor_role' => $actor?->role ?? 'unknown',
            ]);
        } catch (Throwable) {
            // Fail-safe logger.
        }

        try {
            AuditLogger::log(
                'attachment.scan_failed',
                $actor,
                'attachments',
                null,
                [
                    'scan_status' => Attachment::SCAN_FAILED,
                    'scanner_result' => $result->status,
                    'engine' => $result->engine,
                    'extension' => $extension,
                    'size_bytes' => $sizeBytes,
                ],
                result: 'failed',
            );
        } catch (Throwable) {
            // Fail-safe audit log.
        }

        app(SystemAlertService::class)->recordMalwareScanFailure(
            scanStatus: $result->status,
            rawReason: $result->reason,
            actor: $actor,
        );
    }

    /**
     * @param  list<string>  $keys
     */
    private function deleteStagingKeys(array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $prefix = $this->stagingDirectory().'/';
        $safeKeys = array_values(array_filter(
            $keys,
            static fn (string $key): bool => str_starts_with($key, $prefix)
                && ! str_contains($key, '..')
                && ! str_contains($key, '\\')
                && ! str_contains($key, "\0"),
        ));

        if ($safeKeys === []) {
            return;
        }

        try {
            Storage::disk('local')->delete($safeKeys);
        } catch (Throwable) {
            // Abaikan error sekunder saat pembersihan staging.
        }
    }

    private function stagingDirectory(): string
    {
        $configured = trim((string) config('sapa.clamav.staging_directory', 'attachments-staging'), "/\\ \t\n\r");

        if ($configured === '' || $configured === 'attachments' || str_starts_with($configured, 'attachments/') || str_contains($configured, '..')) {
            return 'attachments-staging';
        }

        return $configured;
    }

    private function quarantineDirectory(): string
    {
        $configured = trim((string) config('sapa.clamav.quarantine_directory', 'attachments-quarantine'), "/\\ \t\n\r");

        if ($configured === '' || $configured === 'attachments' || str_starts_with($configured, 'attachments/') || str_contains($configured, '..')) {
            return 'attachments-quarantine';
        }

        return $configured;
    }

    private function scanner(): MalwareScanner
    {
        return $this->scanner ?? app(MalwareScanner::class);
    }

    private function detectMime(UploadedFile $file): string
    {
        $realPath = (string) $file->getRealPath();

        if ($realPath === '' || ! is_file($realPath) || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                'attachments' => 'Berkas lampiran tidak dapat dibaca atau ditolak oleh keamanan sistem.',
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = @$finfo->file($realPath);

        if (! is_string($detected) || $detected === '') {
            throw ValidationException::withMessages([
                'attachments' => 'Berkas lampiran tidak dapat diverifikasi keamanannya.',
            ]);
        }

        return $detected;
    }

    private function assertSignatureMatches(UploadedFile $file, string $extension, string $detected): void
    {
        $path = (string) $file->getRealPath();

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            if (@getimagesize($path) === false) {
                throw ValidationException::withMessages([
                    'attachments' => 'Berkas gambar tidak valid.',
                ]);
            }

            return;
        }

        if ($extension === 'pdf') {
            $header = (string) file_get_contents($path, false, null, 0, 5);

            if ($header !== '%PDF-') {
                throw ValidationException::withMessages([
                    'attachments' => 'Berkas PDF tidak valid.',
                ]);
            }

            return;
        }

        if (in_array($extension, ['docx', 'xlsx', 'pptx', 'zip'], true)) {
            $header = (string) file_get_contents($path, false, null, 0, 2);

            if ($header !== 'PK') {
                throw ValidationException::withMessages([
                    'attachments' => 'Berkas arsip tidak valid.',
                ]);
            }
        }
    }

    private function safeOriginalName(string $original, string $extension): string
    {
        $base = pathinfo($original, PATHINFO_FILENAME);
        $safe = Str::of($base)->ascii()->replaceMatches('/[^A-Za-z0-9 _.-]/', '')->limit(100, '')->trim()->toString();

        if ($safe === '') {
            $safe = 'lampiran';
        }

        return $safe.'.'.$extension;
    }
}
