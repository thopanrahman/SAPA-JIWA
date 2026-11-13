<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penyembunyian percakapan oleh satu akun. Pesan baru memunculkannya kembali.
 */
class ConversationVisibility extends Model
{
    protected $table = 'conversation_visibilities';

    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'user_id',
        'hidden_at',
    ];

    protected function casts(): array
    {
        return [
            'hidden_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id', 'conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
