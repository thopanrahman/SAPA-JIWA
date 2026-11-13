<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persetujuan kebijakan privasi. Satu record per versi kebijakan per pengguna.
 */
class PrivacyConsent extends Model
{
    protected $table = 'privacy_consents';

    protected $primaryKey = 'consent_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'policy_version',
        'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
