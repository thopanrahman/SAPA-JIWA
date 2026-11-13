<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Keluhan siswa.
 *
 * Bersifat immutable: tidak ada `updated_at`, dan tidak ada relasi ke tabel
 * messages. Penyembunyian hanya dilakukan lewat tabel visibilitas.
 */
class Complaint extends Model
{
    public const FEELINGS = ['senang', 'sedih', 'marah', 'cemas', 'kecewa', 'bingung', 'lelah'];

    public const CATEGORIES = ['akademik', 'pertemanan', 'keluarga', 'lingkungan', 'pribadi'];

    protected $table = 'complaints';

    protected $primaryKey = 'complaint_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'student_user_id',
        'feeling',
        'category',
        'content',
        'is_urgent',
    ];

    protected function casts(): array
    {
        return [
            'is_urgent' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id', 'user_id');
    }

    public function visibilities(): HasMany
    {
        return $this->hasMany(ComplaintVisibility::class, 'complaint_id', 'complaint_id');
    }
}
