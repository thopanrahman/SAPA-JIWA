<?php

namespace App\Services;

use App\Models\ActivationCodeUsage;
use App\Models\Attachment;
use App\Models\DeletionLedgerEntry;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Penghapusan permanen data siswa.
 *
 * Dilakukan setelah konfirmasi Guru BK. Roster sekolah dipertahankan, tetapi
 * tautan akun dilepas. Riwayat SAPA JIWA (keluhan, percakapan, pesan,
 * lampiran, notifikasi, persetujuan) terhapus melalui cascade database.
 * Deletion ledger menyimpan referensi pseudonim agar data tidak hidup kembali
 * setelah restore backup.
 */
class StudentDeletionService
{
    public function delete(StudentRoster $roster, User $actor, ?string $reason = null): DeletionLedgerEntry
    {
        $files = [];

        $entry = DB::transaction(function () use ($roster, $actor, $reason, &$files): DeletionLedgerEntry {
            $locked = StudentRoster::query()
                ->whereKey($roster->student_roster_id)
                ->lockForUpdate()
                ->firstOrFail();

            $user = $locked->user_id
                ? User::query()->whereKey($locked->user_id)->lockForUpdate()->first()
                : null;

            if ($user === null) {
                throw ValidationException::withMessages([
                    'confirm' => 'Roster ini belum memiliki akun SAPA JIWA untuk dihapus.',
                ]);
            }

            $files = Attachment::query()
                ->whereHas('message.conversation', fn ($query) => $query->where('student_user_id', $user->user_id))
                ->pluck('storage_key')
                ->all();

            // Identitas pada pemakaian kode aktivasi dianonimkan; agregat kuota
            // tetap utuh. Roster sebagai data induk sekolah tidak dihapus.
            ActivationCodeUsage::query()
                ->where('student_roster_id', $locked->student_roster_id)
                ->update(['student_roster_id' => null]);

            $reference = 'del-'.substr(
                hash('sha256', $user->user_id.'|'.config('app.key')),
                0,
                32,
            );

            $entry = new DeletionLedgerEntry([
                'subject_reference' => $reference,
                'deletion_scope' => 'full-student-history',
                'performed_by' => $actor->user_id,
                'result' => 'completed',
            ]);
            $entry->deleted_at = now();
            $entry->save();

            AuditLogger::log('student.deleted', $actor, 'users', $reference, [
                'roster_id' => $locked->student_roster_id,
                'reason_provided' => $reason !== null && trim($reason) !== '',
            ]);

            // Cascade: keluhan, percakapan, assignment, pesan, lampiran,
            // notifikasi, persetujuan privasi, tabel visibilitas.
            $user->delete();

            return $entry;
        });

        // Berkas lampiran dihapus setelah transaksi berhasil.
        if ($files !== []) {
            Storage::disk('local')->delete($files);
        }

        return $entry;
    }
}
