<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat eksekusi proses backup dan restore SAPA JIWA.
 */
class BackupRun extends Model
{
    public const OP_BACKUP = 'backup';

    public const OP_RESTORE = 'restore';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $table = 'backup_runs';

    protected $primaryKey = 'backup_run_id';

    protected $fillable = [
        'operation',
        'status',
        'trigger_source',
        'actor_user_id',
        'db_filename',
        'db_size_bytes',
        'db_sha256',
        'attachments_filename',
        'attachments_size_bytes',
        'attachments_sha256',
        'is_encrypted',
        'encryption_algorithm',
        'checksum_verified',
        'offsite_status',
        'offsite_target',
        'pre_restore_backup_file',
        'error_summary',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'db_size_bytes' => 'integer',
            'attachments_size_bytes' => 'integer',
            'is_encrypted' => 'boolean',
            'checksum_verified' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id', 'user_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_FAILED => 'Gagal',
            default => 'Sedang Berjalan',
        };
    }

    public function operationLabel(): string
    {
        return $this->operation === self::OP_RESTORE ? 'Restore Database' : 'Backup Sistem';
    }

    public function offsiteStatusLabel(): string
    {
        return match ($this->offsite_status) {
            'synced' => 'Tersalin Off-Site',
            'failed' => 'Sinkronisasi Off-Site Gagal',
            default => 'Belum Dikonfigurasi',
        };
    }
}
