<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\RosterController as AdminRosterController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Counselor\ActivationCodeController;
use App\Http\Controllers\Counselor\AnnouncementController as CounselorAnnouncementController;
use App\Http\Controllers\Counselor\ComplaintController as CounselorComplaintController;
use App\Http\Controllers\Counselor\ConversationController as CounselorConversationController;
use App\Http\Controllers\Counselor\MotivationalMessageController as CounselorMotivationController;
use App\Http\Controllers\Counselor\ReportController;
use App\Http\Controllers\Counselor\StudentController as CounselorStudentController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\AnnouncementController as StudentAnnouncementController;
use App\Http\Controllers\Student\ComplaintController as StudentComplaintController;
use App\Http\Controllers\Student\MotivationalMessageController as StudentMotivationController;
use App\Http\Controllers\Student\ConversationController as StudentConversationController;
use Illuminate\Support\Facades\Route;

// Public routes (landing pages)
Route::view('/', 'public.home')->name('home');
Route::view('kenali-perasaan', 'public.feelings')->name('kenali-perasaan');
Route::view('ruang-cerita', 'public.story')->name('story');
Route::view('pesan-untuk-jiwa', 'public.messages')->name('messages');
Route::view('butuh-bantuan', 'public.bantuan')->name('bantuan');
Route::view('tentang-kami', 'public.tentang')->name('tentang');
Route::view('bantuan', 'help')->name('help');

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Area terautentikasi
|--------------------------------------------------------------------------
|
| Urutan middleware: login → email terverifikasi → password awal sudah
| diganti → persetujuan privasi → role.
|
*/

$authenticated = ['auth', 'verified', 'password.changed', 'privacy.consent'];

Route::middleware($authenticated)->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Pesan chat dipakai siswa dan Guru BK; otorisasi ditangani policy.
    Route::post('pesan/{conversation}', [MessageController::class, 'store'])->name('messages.store');
    Route::patch('pesan/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::post('pesan/{message}/sembunyikan', [MessageController::class, 'hide'])->name('messages.hide');

    Route::post('lampiran/{attachment}/sembunyikan', [AttachmentController::class, 'hide'])->name('attachments.hide');
    Route::get('lampiran/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');

    // Profil akun sendiri untuk ketiga role; tidak ada parameter pengguna.
    Route::get('profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('profil/ubah', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
});

Route::middleware([...$authenticated, 'role:system_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');

        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])
            ->name('users.toggle-active');

        Route::get('classes', [SchoolClassController::class, 'index'])->name('classes.index');
        Route::get('classes/create', [SchoolClassController::class, 'create'])->name('classes.create');
        Route::post('classes', [SchoolClassController::class, 'store'])->name('classes.store');
        Route::get('classes/{schoolClass}/edit', [SchoolClassController::class, 'edit'])->name('classes.edit');
        Route::put('classes/{schoolClass}', [SchoolClassController::class, 'update'])->name('classes.update');

        Route::get('rosters', [AdminRosterController::class, 'index'])->name('rosters.index');
        Route::get('rosters/create', [AdminRosterController::class, 'create'])->name('rosters.create');
        Route::post('rosters', [AdminRosterController::class, 'store'])->name('rosters.store');
        Route::get('rosters/import', [AdminRosterController::class, 'importForm'])->name('rosters.import');
        Route::post('rosters/import/preview', [AdminRosterController::class, 'preview'])->name('rosters.import.preview');
        Route::post('rosters/import/confirm', [AdminRosterController::class, 'confirm'])->name('rosters.import.confirm');
        Route::get('rosters/{studentRoster}', [AdminRosterController::class, 'show'])->name('rosters.show');
        Route::get('rosters/{studentRoster}/edit', [AdminRosterController::class, 'edit'])->name('rosters.edit');
        Route::put('rosters/{studentRoster}', [AdminRosterController::class, 'update'])->name('rosters.update');

        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('audit/ledger', [AuditController::class, 'ledger'])->name('audit.ledger');
    });

Route::middleware([...$authenticated, 'role:counselor'])
    ->prefix('counselor')
    ->name('counselor.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'counselor'])->name('dashboard');

        Route::get('students', [CounselorStudentController::class, 'index'])->name('students.index');
        Route::get('students/{studentRoster}', [CounselorStudentController::class, 'show'])->name('students.show');
        Route::post('students/{studentRoster}/hapus', [CounselorStudentController::class, 'destroy'])->name('students.destroy');

        Route::get('activation-codes', [ActivationCodeController::class, 'index'])->name('activation-codes.index');
        Route::get('activation-codes/create', [ActivationCodeController::class, 'create'])->name('activation-codes.create');
        Route::post('activation-codes', [ActivationCodeController::class, 'store'])->name('activation-codes.store');
        Route::get('activation-codes/{activationCode}', [ActivationCodeController::class, 'show'])->name('activation-codes.show');
        Route::post('activation-codes/{activationCode}/revoke', [ActivationCodeController::class, 'revoke'])
            ->name('activation-codes.revoke');

        Route::get('keluhan', [CounselorComplaintController::class, 'index'])->name('complaints.index');
        Route::get('keluhan/{complaint}', [CounselorComplaintController::class, 'show'])->name('complaints.show');

        Route::get('percakapan', [CounselorConversationController::class, 'index'])->name('conversations.index');
        Route::get('percakapan/{conversation}', [CounselorConversationController::class, 'show'])->name('conversations.show');

        Route::get('pengumuman', [CounselorAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('pengumuman/baru', [CounselorAnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('pengumuman', [CounselorAnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('pengumuman/{announcement}/ubah', [CounselorAnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('pengumuman/{announcement}', [CounselorAnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('pengumuman/{announcement}', [CounselorAnnouncementController::class, 'destroy'])->name('announcements.destroy');

        Route::get('motivasi', [CounselorMotivationController::class, 'index'])->name('motivations.index');
        Route::post('motivasi', [CounselorMotivationController::class, 'store'])->name('motivations.store');
        Route::delete('motivasi/{motivation}', [CounselorMotivationController::class, 'destroy'])->name('motivations.destroy');

        Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/ekspor', [ReportController::class, 'export'])->name('reports.export');
        Route::get('laporan/siswa/{studentRoster}', [ReportController::class, 'student'])->name('reports.student');
    });

Route::middleware([...$authenticated, 'role:student'])
    ->prefix('siswa')
    ->name('student.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'student'])->name('dashboard');

        Route::get('keluhan', [StudentComplaintController::class, 'index'])->name('complaints.index');
        Route::get('keluhan/baru', [StudentComplaintController::class, 'create'])->name('complaints.create');
        Route::post('keluhan', [StudentComplaintController::class, 'store'])->name('complaints.store');
        Route::get('keluhan/{complaint}', [StudentComplaintController::class, 'show'])->name('complaints.show');
        Route::post('keluhan/{complaint}/sembunyikan', [StudentComplaintController::class, 'toggleVisibility'])
            ->name('complaints.toggle-visibility');

        Route::get('percakapan', [StudentConversationController::class, 'show'])->name('conversation.show');
        Route::post('percakapan/guru-bk', [StudentConversationController::class, 'assign'])->name('conversation.assign');

        Route::get('pengumuman', [StudentAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('pengumuman/{announcement}', [StudentAnnouncementController::class, 'show'])->name('announcements.show');

        Route::get('motivasi', [StudentMotivationController::class, 'index'])->name('motivations.index');
    });
