<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Layanan pengelolaan roster siswa dan mutasi/perpindahan kelas.
 *
 * Digunakan bersama oleh alur impor massal (RosterImportService) dan
 * alur perpindahan individual Pengelola Sistem (RosterController).
 */
class RosterService
{
    /**
     * Memindahkan siswa ke kelas baru dan memperbarui riwayat perpindahan kelas.
     *
     * Menjamin constraint PostgreSQL: CHECK (ended_at IS NULL OR ended_at > started_at)
     * tidak pernah dilanggar, bahkan jika perpindahan dilakukan dalam detik yang sama.
     */
    public function transferClass(
        StudentRoster $roster,
        int $newClassId,
        string $source = 'manual-transfer',
        ?Carbon $at = null,
    ): bool {
        $oldClassId = (int) $roster->class_id;
        $newClassId = (int) $newClassId;

        if ($oldClassId === $newClassId) {
            return false;
        }

        $now = $at ? $at->copy() : Carbon::now();

        // started_at/ended_at bertipe timestamp(0), jadi pembanding dilakukan
        // pada presisi detik agar CHECK (ended_at > started_at) tidak dilanggar
        // walau perpindahan terjadi pada detik yang sama.
        $openStartedAt = StudentClassHistory::query()
            ->where('student_roster_id', $roster->student_roster_id)
            ->whereNull('ended_at')
            ->max('started_at');

        $endedAt = $now->copy()->startOfSecond();

        if ($openStartedAt !== null) {
            $floor = Carbon::parse($openStartedAt)->startOfSecond();

            if ($endedAt->lte($floor)) {
                $endedAt = $floor->copy()->addSecond();
            }
        }

        StudentClassHistory::query()
            ->where('student_roster_id', $roster->student_roster_id)
            ->whereNull('ended_at')
            ->update(['ended_at' => $endedAt]);

        $history = new StudentClassHistory([
            'student_roster_id' => $roster->student_roster_id,
            'class_id' => $newClassId,
            'source' => $source,
        ]);
        $history->started_at = $endedAt->copy();
        $history->save();

        $roster->class_id = $newClassId;
        $roster->save();

        return true;
    }

    /**
     * Membuka riwayat kelas pertama untuk siswa baru.
     */
    public function openInitialHistory(
        StudentRoster $roster,
        int $classId,
        string $source = 'input-manual',
        ?Carbon $at = null,
    ): StudentClassHistory {
        $history = new StudentClassHistory([
            'student_roster_id' => $roster->student_roster_id,
            'class_id' => $classId,
            'source' => $source,
        ]);
        $history->started_at = $at ? $at->copy() : Carbon::now();
        $history->save();

        return $history;
    }

    /**
     * Memperbarui data roster siswa (nama resmi, kelas, status) oleh Pengelola Sistem.
     *
     * @param  array{student_name?: string, class_id?: int, student_status?: string}  $data
     *
     * @throws ValidationException
     */
    public function update(StudentRoster $roster, array $data, User $actor): StudentRoster
    {
        return DB::transaction(function () use ($roster, $data, $actor): StudentRoster {
            $oldClassId = (int) $roster->class_id;
            $newClassId = isset($data['class_id']) ? (int) $data['class_id'] : $oldClassId;
            $oldStatus = (string) $roster->student_status;
            $newStatus = isset($data['student_status']) ? (string) $data['student_status'] : $oldStatus;
            $oldName = (string) $roster->student_name;
            $newName = isset($data['student_name']) ? trim((string) $data['student_name']) : $oldName;

            $classChanged = ($newClassId !== $oldClassId);
            $statusChanged = ($newStatus !== $oldStatus);
            $nameChanged = ($newName !== $oldName);

            // Validasi kelas tujuan jika berpindah
            if ($classChanged) {
                $targetClass = SchoolClass::query()->find($newClassId);
                if ($targetClass === null || ! $targetClass->is_active) {
                    throw ValidationException::withMessages([
                        'class_id' => 'Kelas tujuan tidak ditemukan atau sedang tidak aktif.',
                    ]);
                }

                $this->transferClass($roster, $newClassId, 'manual-transfer');
            }

            $isGraduated = ($newStatus === 'graduated');
            $roster->student_name = $newName;
            $roster->student_status = $newStatus;

            if ($isGraduated) {
                $roster->graduated_at = $roster->graduated_at ?? Carbon::now();
            } elseif ($statusChanged) {
                $roster->graduated_at = null;
            }

            $roster->save();

            // Siswa nonaktif/lulus: akun dinonaktifkan, siswa aktif kembali: akun diaktifkan
            if ($roster->user_id !== null && $statusChanged) {
                User::query()->whereKey($roster->user_id)->update([
                    'is_active' => ($newStatus === 'active'),
                ]);
            }

            // Catat audit log untuk perpindahan kelas
            if ($classChanged) {
                AuditLogger::log(
                    'roster.moved',
                    $actor,
                    'student_rosters',
                    (string) $roster->student_roster_id,
                    [
                        'nis' => $roster->nis,
                        'from_class_id' => $oldClassId,
                        'to_class_id' => $newClassId,
                        'source' => 'manual-transfer',
                    ]
                );
            }

            // Catat audit log untuk pembaruan data roster (nama/status).
            if ($nameChanged || $statusChanged) {
                AuditLogger::log(
                    'roster.updated',
                    $actor,
                    'student_rosters',
                    (string) $roster->student_roster_id,
                    [
                        'nis' => $roster->nis,
                        'old_name' => $oldName,
                        'new_name' => $newName,
                        'old_status' => $oldStatus,
                        'new_status' => $newStatus,
                        'class_id' => $newClassId,
                    ]
                );
            }

            return $roster->fresh(['schoolClass', 'classHistories.schoolClass']);
        });
    }
}
