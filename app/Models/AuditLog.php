<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit log append-only.
 *
 * Trigger database menolak UPDATE/DELETE. Jangan pernah menulis password atau
 * isi keluhan/chat ke `metadata`.
 */
class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $primaryKey = 'audit_log_id';

    public $timestamps = false;

    protected $fillable = [
        'actor_user_id',
        'occurred_at',
        'action',
        'target_type',
        'target_id',
        'result',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id', 'user_id');
    }
}
