<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pesan chat.
 *
 * Tidak memiliki `complaint_id`: keluhan dan pesan adalah entitas terpisah.
 * `assignment_id` opsional karena simulasi V2 tidak menugaskan Guru BK.
 */
class Message extends Model
{
    protected $table = 'messages';

    protected $primaryKey = 'message_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'conversation_id',
        'assignment_id',
        'sender_user_id',
        'content',
        'is_urgent',
        'edited_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_urgent' => 'boolean',
            'created_at' => 'datetime',
            'edited_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id', 'conversation_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ConversationAssignment::class, 'assignment_id', 'assignment_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id', 'user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'message_id', 'message_id');
    }

    public function visibilities(): HasMany
    {
        return $this->hasMany(MessageVisibility::class, 'message_id', 'message_id');
    }

    public function isEdited(): bool
    {
        return $this->edited_at !== null;
    }

    /**
     * Bentuk data pesan untuk UI chat dan broadcast WebSocket.
     *
     * Jangan menambahkan data di luar kebutuhan tampilan; isi pesan tidak boleh
     * disalin ke notifikasi atau log.
     *
     * @return array<string, mixed>
     */
    public function toChatPayload(): array
    {
        return [
            'id' => $this->message_id,
            'conversation_id' => $this->conversation_id,
            'content' => $this->content,
            'is_urgent' => (bool) $this->is_urgent,
            'edited_at' => $this->edited_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'created_at_label' => $this->created_at?->format('d/m/Y H:i'),
            'sender' => [
                'id' => $this->sender_user_id,
                'name' => $this->relationLoaded('sender') ? $this->sender?->name : null,
                'role' => $this->relationLoaded('sender') ? $this->sender?->role : null,
                'avatar_url' => $this->relationLoaded('sender') ? $this->sender?->avatarUrl() : null,
            ],
            'attachments' => $this->relationLoaded('attachments')
                ? $this->attachments->map(fn (Attachment $attachment): array => $attachment->toChatPayload())->all()
                : [],
        ];
    }
}
