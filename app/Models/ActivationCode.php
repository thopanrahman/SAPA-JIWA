<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kode aktivasi registrasi siswa untuk satu kelas.
 *
 * Yang disimpan hanya hash kode; plaintext hanya ditampilkan sekali saat kode
 * dibuat. Satu kelas hanya boleh memiliki satu kode aktif (ditegakkan partial
 * unique index).
 */
class ActivationCode extends Model
{
    protected $table = 'activation_codes';

    protected $primaryKey = 'activation_code_id';

    public $timestamps = false;

    protected $fillable = [
        'class_id',
        'created_by',
        'code_hash',
        'max_uses',
        'used_count',
        'created_at',
        'expires_at',
        'revoked_at',
        'revocation_reason',
    ];

    protected $hidden = [
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'max_uses' => 'integer',
            'used_count' => 'integer',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id', 'class_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(ActivationCodeUsage::class, 'activation_code_id', 'activation_code_id');
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at->isFuture()
            && $this->used_count < $this->max_uses;
    }
}
