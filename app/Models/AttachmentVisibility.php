<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penyembunyian lampiran oleh satu akun. File dan akses pihak lain tetap utuh.
 */
class AttachmentVisibility extends Model
{
    protected $table = 'attachment_visibilities';

    public $timestamps = false;

    protected $fillable = [
        'attachment_id',
        'user_id',
        'hidden_at',
    ];

    protected function casts(): array
    {
        return [
            'hidden_at' => 'datetime',
        ];
    }

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
