<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Notifikasi internal website.
 *
 * Pengguna hanya dapat melihat dan menandai notifikasi miliknya sendiri.
 * Notifikasi tidak memuat isi keluhan atau pesan.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('student.notifications.index', [
            'notifications' => Notification::query()
                ->where('user_id', $user->user_id)
                ->orderByDesc('created_at')
                ->paginate(20),
            'unreadCount' => Notification::query()
                ->where('user_id', $user->user_id)
                ->whereNull('read_at')
                ->count(),
        ]);
    }

    public function read(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->user_id, 403);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        Notification::query()
            ->where('user_id', $request->user()->user_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
