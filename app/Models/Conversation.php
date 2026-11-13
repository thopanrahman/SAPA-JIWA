<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ruang percakapan permanen seorang siswa.
 *
 * Dibuat setelah keluhan pertama dan tidak pernah ditutup. Satu siswa hanya
 * boleh memiliki satu percakapan (unique pada `student_user_id`).
 */
class Conversation extends Model
{
    protected $table = 'conversations';

    protected $primaryKey = 'conversation_id';

    protected $fillable = [
        'student_user_id',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id', 'user_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ConversationAssignment::class, 'conversation_id', 'conversation_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id', 'conversation_id');
    }

    public function visibilities(): HasMany
    {
        return $this->hasMany(ConversationVisibility::class, 'conversation_id', 'conversation_id');
    }

    public function activeAssignment(): ?ConversationAssignment
    {
        return $this->assignments()->whereNull('ended_at')->first();
    }
}
