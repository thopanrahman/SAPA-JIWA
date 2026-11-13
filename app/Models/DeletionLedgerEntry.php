<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Deletion ledger: catatan minimal penghapusan permanen.
 *
 * `subject_reference` adalah referensi pseudonim, bukan identitas siswa.
 */
class DeletionLedgerEntry extends Model
{
    protected $table = 'deletion_ledger_entries';

    protected $primaryKey = 'deletion_id';

    public $timestamps = false;

    protected $fillable = [
        'subject_reference',
        'deleted_at',
        'deletion_scope',
        'performed_by',
        'result',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by', 'user_id');
    }
}
