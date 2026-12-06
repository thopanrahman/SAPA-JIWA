<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard bersama untuk role student dan teacher.
 *
 * Kedua role memakai halaman, fitur, dan data yang sama. Role hanya
 * ditampilkan sebagai identitas akun.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return $this->render($request);
    }

    public function student(Request $request): View
    {
        return $this->render($request);
    }

    private function render(Request $request): View
    {
        $user = $request->user();

        $conversation = Conversation::query()
            ->where('student_user_id', $user->user_id)
            ->first();

        return view('dashboard.student', [
            'roster' => $user->roster()->with('schoolClass')->first(),
            'roleLabel' => $user->roleLabel(),
            'complaintCount' => Complaint::where('student_user_id', $user->user_id)->count(),
            'hasConversation' => $conversation !== null,
            'chatUnreadCount' => $conversation === null ? 0 : Message::query()
                ->where('conversation_id', $conversation->conversation_id)
                ->where('sender_user_id', '!=', $user->user_id)
                ->whereNull('read_at')
                ->count(),
            'latestAnnouncements' => Announcement::query()
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderByDesc('published_at')
                ->limit(3)
                ->get(),
            'unreadNotifications' => Notification::where('user_id', $user->user_id)->whereNull('read_at')->count(),
        ]);
    }
}
