<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat perubahan status dan catatan penanganan untuk setiap kendala sistem.
 */
class SystemAlertHistory extends Model
{
    protected $table = 'system_alert_histories';

    protected $primaryKey = 'history_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'alert_id',
        'actor_user_id',
        'action_type',
        'from_status',
        'to_status',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(SystemAlert::class, 'alert_id', 'alert_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id', 'user_id');
    }

    public function actionLabel(): string
    {
        return match ($this->action_type) {
            'created' => 'Kendala dicatat',
            'occurrence_incremented' => 'Kejadian berulang terdeteksi',
            'read' => 'Ditandai sudah dibaca',
            'status_changed' => 'Status penanganan diubah',
            'note_added' => 'Catatan penanganan ditambahkan',
            default => $this->action_type,
        };
    }
}
