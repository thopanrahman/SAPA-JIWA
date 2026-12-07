<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lampiran pesan. File disimpan privat (storage_key), bukan di public web root.
 */
class Attachment extends Model
{
    public const SCAN_PENDING = 'pending';

    public const SCAN_CLEAN = 'clean';

    public const SCAN_INFECTED = 'infected';

    public const SCAN_FAILED = 'failed';

    // Nilai lama dipertahankan demi kompatibilitas mundur dengan baris/seeder/test eksisting.
    public const SCAN_QUARANTINED = 'quarantined';

    public const SCAN_REJECTED = 'rejected';

    public const SCAN_ERROR = 'error';

    public const SCAN_STATUSES = [
        self::SCAN_PENDING,
        self::SCAN_CLEAN,
        self::SCAN_INFECTED,
        self::SCAN_FAILED,
        self::SCAN_QUARANTINED,
        self::SCAN_REJECTED,
        self::SCAN_ERROR,
    ];

    protected $table = 'attachments';

    protected $primaryKey = 'attachment_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'message_id',
        'storage_key',
        'original_name',
        'mime_type_detected',
        'size_bytes',
        'scan_status',
        'scanned_at',
        'scan_engine',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'scanned_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id', 'message_id');
    }

    public function visibilities(): HasMany
    {
        return $this->hasMany(AttachmentVisibility::class, 'attachment_id', 'attachment_id');
    }

    public function isAvailable(): bool
    {
        return $this->scan_status === self::SCAN_CLEAN;
    }

    public function isPending(): bool
    {
        return in_array($this->scan_status, [self::SCAN_PENDING, self::SCAN_QUARANTINED], true);
    }

    /**
     * Memastikan storage_key menunjuk lokasi lampiran terverifikasi di dalam
     * direktori `attachments/` tanpa manipulasi path traversal maupun mengarah
     * ke direktori sementara/karantina.
     */
    public function hasSafePublishedStorageKey(): bool
    {
        $key = (string) $this->storage_key;

        if ($key === '' || str_contains($key, "\0") || str_contains($key, '\\') || str_contains($key, '..') || str_contains($key, '//')) {
            return false;
        }

        return preg_match('#^attachments/[A-Za-z0-9/_-]+\.[A-Za-z0-9]{1,10}$#', $key) === 1;
    }

    /**
     * Status pemindaian generik yang aman untuk ditampilkan di UI percakapan
     * tanpa membocorkan detail deteksi malware kepada pengguna.
     */
    public function publicScanStatus(): string
    {
        if ($this->isAvailable()) {
            return self::SCAN_CLEAN;
        }

        if ($this->isPending()) {
            return self::SCAN_PENDING;
        }

        return 'unavailable';
    }

    public function isImage(): bool
    {
        return in_array(strtolower((string) $this->mime_type_detected), [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ], true);
    }

    public function humanSize(): string
    {
        $bytes = max(0, (int) $this->size_bytes);

        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0).' KB';
        }

        return $bytes.' B';
    }

    public function typeLabel(): string
    {
        $ext = strtoupper((string) pathinfo((string) $this->original_name, PATHINFO_EXTENSION));

        return $ext !== '' ? $ext : 'FILE';
    }

    /**
     * @return array<string, mixed>
     */
    public function toChatPayload(): array
    {
        $available = $this->isAvailable() && $this->hasSafePublishedStorageKey();
        $isImage = $this->isImage();

        return [
            'id' => $this->attachment_id,
            'name' => $this->original_name,
            'mime' => $this->mime_type_detected,
            'size' => $this->size_bytes,
            'size_label' => $this->humanSize(),
            'type_label' => $this->typeLabel(),
            'is_image' => $isImage,
            'scan_status' => $this->publicScanStatus(),
            'available' => $available,
            'download_url' => $available ? route('attachments.download', $this) : null,
            'preview_url' => ($available && $isImage) ? route('attachments.download', ['attachment' => $this, 'inline' => 1]) : null,
        ];
    }
}
