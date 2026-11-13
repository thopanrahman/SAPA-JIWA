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
    public const SCAN_STATUSES = ['quarantined', 'clean', 'rejected', 'error'];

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
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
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
        return $this->scan_status === 'clean';
    }

    /**
     * @return array<string, mixed>
     */
    public function toChatPayload(): array
    {
        return [
            'id' => $this->attachment_id,
            'name' => $this->original_name,
            'mime' => $this->mime_type_detected,
            'size' => $this->size_bytes,
            'available' => $this->isAvailable(),
            'download_url' => route('attachments.download', $this),
        ];
    }
}
