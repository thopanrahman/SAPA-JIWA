<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data induk siswa dari roster resmi sekolah.
 *
 * Roster terpisah dari akun SAPA JIWA: `user_id` boleh kosong dan tautannya
 * dihapus (bukan roster-nya) ketika akun siswa dihapus permanen.
 */
class StudentRoster extends Model
{
    protected $table = 'student_rosters';

    protected $primaryKey = 'student_roster_id';

    protected $fillable = [
        'nis',
        'student_name',
        'class_id',
        'student_status',
        'graduated_at',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'graduated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id', 'class_id');
    }

    public function classHistories(): HasMany
    {
        return $this->hasMany(StudentClassHistory::class, 'student_roster_id', 'student_roster_id');
    }

    public function activationCodeUsages(): HasMany
    {
        return $this->hasMany(ActivationCodeUsage::class, 'student_roster_id', 'student_roster_id');
    }
}
