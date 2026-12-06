<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Helper presentasi Audit Log untuk antarmuka investigasi Pengelola Sistem.
 *
 * Menerjemahkan kode aksi, kategori, role, serta mengekstrak perbandingan
 * sebelum dan sesudah dari metadata non-sensitif yang benar-benar tersimpan.
 */
class AuditPresenter
{
    /**
     * Daftar kategori aktivitas yang digunakan pada filter Audit Log.
     *
     * @return array<string, array{label: string, prefixes: list<string>}>
     */
    public static function categories(): array
    {
        return [
            'auth' => [
                'label' => 'Autentikasi & Privasi',
                'prefixes' => ['auth.', 'email.', 'password.', 'privacy.'],
            ],
            'user' => [
                'label' => 'Manajemen Akun & Profil',
                'prefixes' => ['user.', 'profile.', 'student.'],
            ],
            'class' => [
                'label' => 'Manajemen Kelas',
                'prefixes' => ['class.'],
            ],
            'roster' => [
                'label' => 'Roster Siswa',
                'prefixes' => ['roster.'],
            ],
            'counseling' => [
                'label' => 'Aktivitas Layanan BK',
                'prefixes' => ['complaint.', 'assignment.', 'activation_code.', 'announcement.', 'motivation.', 'report.'],
            ],
            'backup' => [
                'label' => 'Backup & Pemulihan',
                'prefixes' => ['backup.', 'restore.'],
            ],
            'alerts' => [
                'label' => 'Notifikasi Kendala',
                'prefixes' => ['alert.'],
            ],
            'attachments' => [
                'label' => 'Keamanan Lampiran',
                'prefixes' => ['attachment.'],
            ],
            'settings' => [
                'label' => 'Pengaturan Sistem',
                'prefixes' => ['settings.'],
            ],
        ];
    }

    public static function actionLabel(string $action): string
    {
        return match ($action) {
            'auth.login' => 'Login ke Aplikasi',
            'auth.login_failed' => 'Percobaan Login Gagal',
            'auth.lockout' => 'Penguncian Percobaan Login',
            'auth.logout' => 'Logout dari Aplikasi',
            'email.verified' => 'Verifikasi Email',
            'password.changed' => 'Perubahan Password',
            'password.reset' => 'Reset Password',
            'privacy.consent.accepted' => 'Persetujuan Kebijakan Privasi',
            'profile.updated' => 'Pembaruan Profil Sendiri',
            'profile.email_changed' => 'Perubahan Email Profil',
            'user.created' => 'Pembuatan Akun Guru BK',
            'user.activated' => 'Pengaktifan Akun Pengguna',
            'user.deactivated' => 'Penonaktifan Akun Pengguna',
            'student.registered' => 'Registrasi Akun Siswa',
            'student.deleted' => 'Penghapusan Permanen Data Siswa',
            'class.created' => 'Penambahan Kelas Baru',
            'class.updated' => 'Perubahan Data Kelas',
            'roster.created' => 'Penambahan Roster Manual',
            'roster.updated' => 'Pembaruan Data Roster',
            'roster.moved' => 'Perpindahan Kelas Siswa',
            'roster.imported' => 'Impor Massal Roster',
            'activation_code.created' => 'Pembuatan Kode Aktivasi',
            'activation_code.revoked' => 'Pencabutan Kode Aktivasi',
            'assignment.created' => 'Penugasan Guru BK',
            'assignment.ended' => 'Pengakhiran Penugasan Guru BK',
            'complaint.submitted' => 'Pengiriman Keluhan Siswa',
            'complaint.hidden' => 'Penyembunyian Keluhan (Per Akun)',
            'complaint.unhidden' => 'Penampilan Kembali Keluhan',
            'announcement.created' => 'Pembuatan Pengumuman',
            'announcement.updated' => 'Pembaruan Pengumuman',
            'announcement.deleted' => 'Penghapusan Pengumuman',
            'motivation.created' => 'Pembuatan Pesan Motivasi',
            'motivation.deleted' => 'Penghapusan Pesan Motivasi',
            'report.exported' => 'Ekspor Laporan BK',
            'report.individual.viewed' => 'Akses Laporan Individu Siswa',
            'alert.created' => 'Deteksi Kendala Otomatis',
            'alert.reported' => 'Laporan Kendala Manual',
            'alert.read' => 'Kendala Ditandai Dibaca',
            'alert.read_all' => 'Semua Kendala Ditandai Dibaca',
            'alert.status_changed' => 'Perubahan Status Kendala',
            'alert.note_added' => 'Penambahan Catatan Penanganan',
            'alert.resolved' => 'Penyelesaian Kendala',
            'alert.dismissed' => 'Penutupan Kendala (Tanpa Tindakan)',
            'backup.started' => 'Mulai Proses Backup',
            'backup.completed' => 'Backup Selesai',
            'backup.failed' => 'Backup Gagal',
            'backup.verified' => 'Verifikasi Integritas Backup',
            'restore.started' => 'Mulai Proses Pemulihan Data',
            'restore.completed' => 'Pemulihan Data Selesai',
            'restore.failed' => 'Pemulihan Data Gagal',
            'restore.blocked' => 'Permintaan Restore Web Dibatasi',
            'attachment.malware_rejected' => 'Penolakan Lampiran Terindikasi Malware',
            'attachment.scan_failed' => 'Kegagalan Pemindaian Malware (Fail-Closed)',
            'settings.updated' => 'Perubahan Pengaturan Operasional',
            default => $action,
        };
    }

    public static function categoryKey(string $action): string
    {
        foreach (self::categories() as $key => $meta) {
            foreach ($meta['prefixes'] as $prefix) {
                if (str_starts_with($action, $prefix)) {
                    return $key;
                }
            }
        }

        return 'other';
    }

    public static function categoryLabel(string $action): string
    {
        $key = self::categoryKey($action);

        return self::categories()[$key]['label'] ?? 'Lainnya';
    }

    public static function roleLabel(?string $role): string
    {
        return match ($role) {
            User::ROLE_SYSTEM_ADMIN => 'Pengelola Sistem',
            User::ROLE_COUNSELOR => 'Guru BK',
            User::ROLE_STUDENT => 'Siswa',
            default => 'Sistem Otomatis',
        };
    }

    public static function targetTypeLabel(?string $targetType): string
    {
        return match ($targetType) {
            'users' => 'Akun Pengguna',
            'classes' => 'Kelas',
            'student_rosters' => 'Roster Siswa',
            'activation_codes' => 'Kode Aktivasi',
            'complaints' => 'Keluhan',
            'conversation_assignments' => 'Penugasan BK',
            'announcements' => 'Pengumuman',
            'motivational_messages' => 'Pesan Motivasi',
            'reports' => 'Laporan',
            'privacy_consents' => 'Persetujuan Privasi',
            'system_alerts' => 'Notifikasi Kendala',
            'backup_runs' => 'Proses Backup / Restore',
            'attachments' => 'Lampiran Pesan',
            'system_settings' => 'Pengaturan Sistem',
            default => $targetType ?? '-',
        };
    }

    public static function targetUrl(AuditLog $log): ?string
    {
        if (! is_string($log->target_id) || ! ctype_digit($log->target_id)) {
            return null;
        }

        $id = (int) $log->target_id;

        return match ($log->target_type) {
            'users' => route('admin.users.show', $id),
            'classes' => route('admin.classes.show', $id),
            'student_rosters' => route('admin.rosters.show', $id),
            'system_alerts' => route('admin.alerts.show', $id),
            default => null,
        };
    }

    /**
     * Mengekstrak pasangan perubahan sebelum/sesudah yang benar-benar ada di metadata.
     *
     * @param  array<string, mixed>|null  $metadata
     * @return list<array{field: string, before: string, after: string}>
     */
    public static function extractDiff(?array $metadata): array
    {
        if (! is_array($metadata) || $metadata === []) {
            return [];
        }

        $diffs = [];
        $fieldLabels = [
            'name' => 'Nama Resmi',
            'status' => 'Status',
            'class_id' => 'ID Kelas',
            'class_name' => 'Nama Kelas',
            'academic_year' => 'Tahun Ajaran',
            'is_active' => 'Status Aktif',
        ];

        foreach ($metadata as $key => $value) {
            if (str_starts_with($key, 'old_')) {
                $field = substr($key, 4);
                $newKey = 'new_'.$field;

                if (array_key_exists($newKey, $metadata)) {
                    $diffs[] = [
                        'field' => $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field)),
                        'before' => self::stringifyValue($value),
                        'after' => self::stringifyValue($metadata[$newKey]),
                    ];
                }
            } elseif (str_starts_with($key, 'from_')) {
                $field = substr($key, 5);
                $toKey = 'to_'.$field;

                if (array_key_exists($toKey, $metadata)) {
                    $diffs[] = [
                        'field' => $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field)),
                        'before' => self::stringifyValue($value),
                        'after' => self::stringifyValue($metadata[$toKey]),
                    ];
                }
            }
        }

        return $diffs;
    }

    /**
     * Menyusun payload JSON aman untuk panel detail Audit Log di Alpine.js.
     *
     * @return array<string, mixed>
     */
    public static function toDetailPayload(AuditLog $log): array
    {
        $result = $log->result ?? 'success';
        $isFailure = in_array(strtolower($result), ['failed', 'failure', 'error', 'denied', 'rejected'], true);

        return [
            'id' => $log->audit_log_id,
            'occurred_at' => $log->occurred_at?->format('d/m/Y H:i:s') ?? '-',
            'occurred_relative' => $log->occurred_at?->diffForHumans() ?? '-',
            'actor_name' => $log->actor?->name ?? 'Sistem Otomatis',
            'actor_email' => $log->actor?->email,
            'actor_role' => self::roleLabel($log->actor?->role),
            'actor_role_key' => $log->actor?->role ?? 'system',
            'actor_url' => $log->actor ? route('admin.users.show', $log->actor->user_id) : null,
            'action' => $log->action,
            'action_label' => self::actionLabel($log->action),
            'category' => self::categoryLabel($log->action),
            'target_type' => $log->target_type ?? '-',
            'target_type_label' => self::targetTypeLabel($log->target_type),
            'target_id' => $log->target_id,
            'target_url' => self::targetUrl($log),
            'result' => $result,
            'is_failure' => $isFailure,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'diffs' => self::extractDiff($log->metadata),
            'metadata' => $log->metadata,
        ];
    }

    private static function stringifyValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Aktif (Ya)' : 'Nonaktif (Tidak)';
        }

        if ($value === null) {
            return '-';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return (string) json_encode($value);
    }
}
