<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelas sekolah pada satu tahun ajaran.
 *
 * Nama model "SchoolClass" karena `Class` adalah reserved word PHP.
 */
class SchoolClass extends Model
{
    protected $table = 'classes';

    protected $primaryKey = 'class_id';

    protected $fillable = [
        'class_name',
        'academic_year',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function rosters(): HasMany
    {
        return $this->hasMany(StudentRoster::class, 'class_id', 'class_id');
    }

    public function activationCodes(): HasMany
    {
        return $this->hasMany(ActivationCode::class, 'class_id', 'class_id');
    }

    public function classHistories(): HasMany
    {
        return $this->hasMany(StudentClassHistory::class, 'class_id', 'class_id');
    }
}
