<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BackupRun;
use App\Models\DeletionLedgerEntry;
use App\Models\SystemAlert;
use App\Services\AuditLogger;
use App\Services\BackupManagerService;
use App\Services\BackupStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Pengelolaan backup, verifikasi integritas, dan kontrol restore terkendali
 * untuk Pengelola Sistem (khusus role system_admin).
 */
class BackupController extends Controller
{
    public function __construct(
        private readonly BackupStatusService $backups,
        private readonly BackupManagerService $manager,
    ) {}

    public function index(Request $request): View
    {
        $tier = trim((string) $request->query('tier', ''));

        if (! in_array($tier, ['daily', 'monthly'], true)) {
            $tier = '';
        }

        $summary = $this->backups->summary();

        $files = $summary['files'];
        if ($tier !== '') {
            $files = $files->where('tier', $tier)->values();
        }

        $databaseBackups = $summary['files']
            ->where('type', 'database')
            ->values();

        $runs = BackupRun::query()
            ->with('actor')
            ->orderByDesc('started_at')
            ->orderByDesc('backup_run_id')
            ->limit(20)
            ->get();

        $restoreAuditLogs = AuditLog::query()
            ->with('actor')
            ->where(function ($query): void {
                $query->where('action', 'ilike', 'backup.%')
                    ->orWhere('action', 'ilike', 'restore.%');
            })
            ->orderByDesc('occurred_at')
            ->limit(20)
            ->get();

        $backupFailureAlerts = SystemAlert::query()
            ->where('category', 'backup')
            ->orderByDesc('last_occurred_at')
            ->limit(10)
            ->get();

        return view('admin.backup.index', [
            'summary' => $summary,
            'files' => $files,
            'databaseBackups' => $databaseBackups,
            'runs' => $runs,
            'tier' => $tier,
            'deletionLedgerCount' => DeletionLedgerEntry::count(),
            'latestDeletionAt' => DeletionLedgerEntry::max('deleted_at'),
            'restoreAuditLogs' => $restoreAuditLogs,
            'backupFailureAlerts' => $backupFailureAlerts,
        ]);
    }

    /**
     * Memulai proses backup terkontrol dari Web UI dengan kunci konkurensi.
     */
    public function run(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSystemAdmin(), 403);

        try {
            $run = $this->manager->runBackup($request->user(), 'web_ui');
        } catch (Throwable $exception) {
            return back()->withErrors(['backup' => $exception->getMessage()]);
        }

        if ($run->status !== BackupRun::STATUS_COMPLETED) {
            return back()->withErrors([
                'backup' => 'Proses backup gagal: '.($run->error_summary ?: 'Periksa Pusat Notifikasi Kendala.'),
            ]);
        }

        return back()->with(
            'status',
            sprintf(
                'Backup berhasil selesai (%s | %s | Off-site: %s).',
                $run->db_filename,
                $run->is_encrypted ? 'Terenkripsi AES-256-GCM' : 'Checksum SHA-256 terverifikasi',
                $run->offsiteStatusLabel(),
            ),
        );
    }

    /**
     * Memverifikasi checksum SHA-256 dan kemampuan dekripsi berkas backup.
     */
    public function verify(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSystemAdmin(), 403);

        $validated = $request->validate([
            'backup_file' => ['required', 'string', 'max:255'],
        ], [
            'backup_file.required' => 'Pilih berkas backup yang akan diverifikasi.',
        ]);

        try {
            $result = $this->manager->verifyBackupFile($validated['backup_file'], $request->user());
        } catch (Throwable $exception) {
            return back()->withErrors(['verify' => $exception->getMessage()]);
        }

        if (! $result['valid']) {
            return back()->withErrors([
                'verify' => "Verifikasi gagal untuk {$result['filename']}: {$result['message']}",
            ]);
        }

        return back()->with(
            'status',
            "Verifikasi berhasil untuk {$result['filename']}: {$result['message']} (SHA-256: ".substr($result['sha256'], 0, 16).'...).',
        );
    }

    /**
     * Restore database terkendali dari Web UI dengan verifikasi pra-restore,
     * konfirmasi eksplisit (password + frasa + checkbox maintenance), dan
     * pengaman SAPA_BACKUP_ALLOW_WEB_RESTORE.
     */
    public function restore(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSystemAdmin(), 403);

        $validated = $request->validate([
            'backup_file' => ['required', 'string', 'max:255'],
            'current_password' => ['required', 'string', 'current_password'],
            'confirm_phrase' => ['required', 'string', 'in:RESTORE DATABASE'],
            'confirm_maintenance' => ['accepted'],
        ], [
            'backup_file.required' => 'Pilih berkas backup database yang valid.',
            'current_password.current_password' => 'Password Pengelola Sistem tidak sesuai.',
            'confirm_phrase.in' => 'Ketik tepat "RESTORE DATABASE" untuk mengonfirmasi pemulihan destruktif.',
            'confirm_maintenance.accepted' => 'Anda wajib menyetujui prosedur pemeliharaan dan penerapan ulang Deletion Ledger.',
        ]);

        // 1. Validasi berkas & verifikasi integritas/dekripsi sebelum langkah apa pun.
        try {
            $safePath = $this->manager->resolveSafeBackupPath($validated['backup_file'], allowAttachments: false);
            $safeName = basename($safePath);
            $verify = $this->manager->verifyBackupFile($safeName, $request->user());
        } catch (Throwable $exception) {
            return back()->withErrors(['restore' => $exception->getMessage()]);
        }

        if (! $verify['valid']) {
            return back()->withErrors([
                'restore' => "Restore dibatalkan karena verifikasi integritas gagal: {$verify['message']}",
            ]);
        }

        // 2. Pengaman produksi: eksekusi restore live lewat Web UI hanya aktif bila
        //    dinyalakan eksplisit melalui SAPA_BACKUP_ALLOW_WEB_RESTORE=true.
        if (! (bool) config('sapa.backup.allow_web_restore', false)) {
            AuditLogger::log(
                'restore.blocked',
                $request->user(),
                'backup_runs',
                $safeName,
                [
                    'reason' => 'web_restore_disabled',
                    'integrity_verified' => true,
                ],
                'denied',
                $request,
            );

            return back()->withErrors([
                'restore' => "Berkas {$safeName} lulus verifikasi integritas, tetapi eksekusi restore langsung melalui Web UI dinonaktifkan demi keamanan (SAPA_BACKUP_ALLOW_WEB_RESTORE=false). Jalankan saat jendela pemeliharaan melalui CLI: php artisan sapa:restore {$safeName} --force",
            ]);
        }

        // 3. Jalankan restore terkontrol dengan kunci konkurensi & pre-restore snapshot.
        try {
            $run = $this->manager->restoreFromBackup(
                $safeName,
                actor: $request->user(),
                triggerSource: 'web_ui',
                createPreRestoreBackup: true,
            );
        } catch (Throwable $exception) {
            return back()->withErrors(['restore' => $exception->getMessage()]);
        }

        if ($run->status !== BackupRun::STATUS_COMPLETED) {
            return back()->withErrors([
                'restore' => 'Restore gagal: '.($run->error_summary ?: 'Periksa Pusat Notifikasi Kendala.'),
            ]);
        }

        return back()->with(
            'status',
            "Pemulihan database dari {$safeName} selesai (snapshot pra-restore: {$run->pre_restore_backup_file}). Segera terapkan ulang Deletion Ledger sebelum membuka layanan.",
        );
    }
}
