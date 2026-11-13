<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan pemakaian kode aktivasi.
 *
 * `student_roster_id` nullable agar tautan identitas dapat dilepas saat akun
 * siswa dihapus permanen tanpa kehilangan agregat kuota.
 */
class ActivationCodeUsage extends Model
{
    protected $table = 'activation_code_usages';

    protected $primaryKey = 'usage_id';

    public $timestamps = false;

    protected $fillable = [
        'activation_code_id',
        'student_roster_id',
        'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
        ];
    }

    public function activationCode(): BelongsTo
    {
        return $this->belongsTo(ActivationCode::class, 'activation_code_id', 'activation_code_id');
    }

    public function roster(): BelongsTo
    {
        return $this->belongsTo(StudentRoster::class, 'student_roster_id', 'student_roster_id');
    }
}
