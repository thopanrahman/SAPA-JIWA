<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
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
        ]);
    }
}
