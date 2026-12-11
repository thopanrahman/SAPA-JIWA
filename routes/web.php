<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IssueReportController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\Student\AnnouncementController;
use App\Http\Controllers\Student\ComplaintController;
use App\Http\Controllers\Student\ConversationController;
use App\Models\MotivationalMessage;
use Illuminate\Support\Facades\Route;

// Halaman publik
Route::view('/', 'public.home')->name('home');
Route::view('kenali-perasaan', 'public.feelings')->name('kenali-perasaan');
Route::view('ruang-cerita', 'public.story')->name('story');
Route::get('pesan-untuk-jiwa', function () {
    $counselorMotivations = MotivationalMessage::query()
        ->select(['motivation_id', 'content', 'source_type', 'created_at'])
        ->orderByDesc('created_at')
        ->limit(24)
        ->get();

    return view('public.messages', [
        'counselorMotivations' => $counselorMotivations,
    ]);
})->name('messages');
Route::view('butuh-bantuan', 'public.bantuan')->name('bantuan');
Route::view('tentang-kami', 'public.tentang')->name('tentang');

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Area terautentikasi
|--------------------------------------------------------------------------
|
| Kedua role (`student` dan `teacher`) memakai area yang sama. Urutan
| middleware: login → email terverifikasi → password awal sudah diganti →
| persetujuan privasi.
|
*/

$authenticated = ['auth', 'verified', 'password.changed', 'privacy.consent'];

Route::middleware($authenticated)->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('onboarding/selesai', [OnboardingController::class, 'complete'])->name('onboarding.complete');

    // Pesan chat & lampiran: otorisasi kepemilikan ditegakkan oleh policy.
    Route::post('pesan/{conversation}', [MessageController::class, 'store'])
        ->middleware('throttle:chat-messages')
        ->name('messages.store');
    Route::patch('pesan/{message}', [MessageController::class, 'update'])
        ->middleware('throttle:chat-messages')
        ->name('messages.update');
    Route::post('pesan/{message}/sembunyikan', [MessageController::class, 'hide'])
        ->middleware('throttle:chat-messages')
        ->name('messages.hide');

    Route::post('lampiran/{attachment}/sembunyikan', [AttachmentController::class, 'hide'])
        ->middleware('throttle:chat-messages')
        ->name('attachments.hide');
    Route::get('lampiran/{attachment}', [AttachmentController::class, 'download'])
        ->middleware('throttle:chat-attachments-download')
        ->name('attachments.download');

    // Profil akun sendiri; tidak ada parameter pengguna.
    Route::get('profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('profil/ubah', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('profil/foto', [ProfilePhotoController::class, 'show'])->name('profile.photo.show');
    Route::patch('profil/foto', [ProfilePhotoController::class, 'update'])
        ->middleware('throttle:10,5')
        ->name('profile.photo.update');
    Route::delete('profil/foto', [ProfilePhotoController::class, 'destroy'])
        ->middleware('throttle:10,5')
        ->name('profile.photo.destroy');

    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');

    // Laporan kendala teknis manual.
    Route::get('laporkan-kendala', [IssueReportController::class, 'create'])->name('issue-reports.create');
    Route::post('laporkan-kendala', [IssueReportController::class, 'store'])
        ->middleware('throttle:10,5')
        ->name('issue-reports.store');

    // Ruang cerita bersama. Nama route `student.*` dipertahankan agar tautan
    // lama dan komponen V1 tetap bekerja; tidak ada pembatasan role.
    Route::get('keluhan', [ComplaintController::class, 'index'])->name('student.complaints.index');
    Route::get('keluhan/baru', [ComplaintController::class, 'create'])->name('student.complaints.create');
    Route::post('keluhan', [ComplaintController::class, 'store'])
        ->middleware('throttle:student-complaints')
        ->block(5, 5)
        ->name('student.complaints.store');
    Route::get('keluhan/{complaint}', [ComplaintController::class, 'show'])->name('student.complaints.show');
    Route::post('keluhan/{complaint}/sembunyikan', [ComplaintController::class, 'toggleVisibility'])
        ->middleware('throttle:student-complaints')
        ->name('student.complaints.toggle-visibility');

    Route::get('percakapan', [ConversationController::class, 'show'])->name('student.conversation.show');

    Route::get('pengumuman', [AnnouncementController::class, 'index'])->name('student.announcements.index');
    Route::get('pengumuman/{announcement}', [AnnouncementController::class, 'show'])->name('student.announcements.show');
});
