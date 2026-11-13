<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Periode penugasan Guru BK pada satu percakapan.
 *
 * Database menolak periode yang tumpang tindih (exclusion constraint), sehingga
 * aturan "tidak ada assignment aktif ganda" tetap berlaku walau ada request
 * bersamaan.
 */
class ConversationAssignment extends Model
{
    protected $table = 'conversation_assignments';

    protected $primaryKey = 'assignment_id';

    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'teacher_user_id',
        'assigned_at',
        'ended_at',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id', 'conversation_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id', 'user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by', 'user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'assignment_id', 'assignment_id');
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }
}
