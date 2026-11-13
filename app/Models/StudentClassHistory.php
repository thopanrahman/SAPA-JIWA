<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat perpindahan kelas seorang siswa.
 */
class StudentClassHistory extends Model
{
    protected $table = 'student_class_histories';

    protected $primaryKey = 'history_id';

    public $timestamps = false;

    protected $fillable = [
        'student_roster_id',
        'class_id',
        'started_at',
        'ended_at',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function roster(): BelongsTo
    {
        return $this->belongsTo(StudentRoster::class, 'student_roster_id', 'student_roster_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id', 'class_id');
    }
}
