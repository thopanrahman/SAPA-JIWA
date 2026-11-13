<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pesan motivasi untuk siswa. `source_type` membedakan buatan Guru BK dari
 * pesan bawaan sistem.
 */
class MotivationalMessage extends Model
{
    public const SOURCE_COUNSELOR = 'counselor';

    public const SOURCE_SYSTEM = 'system';

    protected $table = 'motivational_messages';

    protected $primaryKey = 'motivation_id';

    public $timestamps = false;

    protected $fillable = [
        'author_id',
        'content',
        'source_type',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id', 'user_id');
    }
}
