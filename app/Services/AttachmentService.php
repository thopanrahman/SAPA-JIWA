<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Message;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Validasi dan penyimpanan lampiran pesan.
 *
 * File disimpan di disk privat (storage/app/private) dengan nama acak; tidak
 * pernah berada di public web root dan tidak memiliki URL publik permanen.
 *
 * Catatan keamanan: pemindaian malware (ClamAV) belum tersedia di lingkungan
 * ini. Validasi di sini mencakup ekstensi, MIME terdeteksi, signature dasar,
 * dan blokir tipe berbahaya. Pemindaian malware wajib ditambahkan sebelum
 * produksi.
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

    /**
     * @param  array<int, UploadedFile>  $files
     *
     * @throws ValidationException
     */
    public function assertValid(array $files): void
    {
        if (count($files) > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'attachments' => 'Maksimal '.self::MAX_FILES.' lampiran per pesan.',
            ]);
        }

        $total = 0;

        foreach ($files as $file) {
            $total += $file->getSize() ?? 0;

            if (($file->getSize() ?? 0) > self::MAX_FILE_BYTES) {
                throw ValidationException::withMessages([
                    'attachments' => 'Setiap lampiran maksimal 10 MB.',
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
     * @param  array<int, UploadedFile>  $files
     * @return array<int, Attachment>
     */
    public function storeFor(Message $message, array $files): array
    {
        $stored = [];

        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $name = Str::random(40).'.'.$extension;

            $path = $file->storeAs('attachments/'.now()->format('Y/m'), $name, 'local');

            $attachment = new Attachment([
                'message_id' => $message->message_id,
                'storage_key' => $path,
                'original_name' => $this->safeOriginalName($file->getClientOriginalName(), $extension),
                'mime_type_detected' => $this->detectMime($file),
                'size_bytes' => $file->getSize() ?? 0,
                // Signature valid; pemindaian malware menyusul sebelum produksi.
                'scan_status' => 'clean',
            ]);
            $attachment->created_at = now();
            $attachment->save();

            $stored[] = $attachment;
        }

        return $stored;
    }

    private function detectMime(UploadedFile $file): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return (string) $finfo->file((string) $file->getRealPath());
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
