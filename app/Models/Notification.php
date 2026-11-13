<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi internal website.
 *
 * Isi `message` harus teks generik; jangan menyalin isi keluhan/chat ke sini.
 */
class Notification extends Model
{
    protected $table = 'notifications';

    protected $primaryKey = 'notification_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
