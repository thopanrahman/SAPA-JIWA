<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Penulis audit log.
 *
 * Jangan pernah mengirim password, isi keluhan, atau isi chat ke metadata.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata  metadata non-sensitif
     */
    public static function log(
        string $action,
        ?User $actor,
        ?string $targetType = null,
        ?string $targetId = null,
        array $metadata = [],
        string $result = 'success',
    ): AuditLog {
        return AuditLog::create([
            'actor_user_id' => $actor?->user_id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'result' => $result,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
