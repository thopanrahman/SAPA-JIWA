<?php

namespace App\Http\Controllers\Student;

use App\Events\MessageRead;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\MessageVisibility;
use App\Services\MessageService;
use App\Services\TimelineService;
use App\Support\SafeBroadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Ruang percakapan pribadi V2.
 *
 * Setiap pengguna hanya dapat membuka percakapannya sendiri. Tidak ada
 * pemilihan atau penugasan Guru BK pada versi simulasi ini.
 */
class ConversationController extends Controller
{
    public function show(Request $request, TimelineService $timeline, MessageService $messages): View|RedirectResponse
    {
        $user = $request->user();

        $conversation = Conversation::query()
            ->where('student_user_id', $user->user_id)
            ->first();

        if ($conversation === null) {
            return redirect()
                ->route('student.complaints.create')
                ->with('status', 'Kirim cerita pertama Anda untuk membuka ruang percakapan.');
        }

        Gate::authorize('view', $conversation);

        // Pesan yang ditujukan kepada pemilik ruang ditandai sudah dibaca.
        $markedRead = $messages->markRead($conversation, $user);

        if ($markedRead > 0) {
            SafeBroadcast::dispatch(new MessageRead($conversation->conversation_id, $user->user_id));
        }

        $hiddenMessageIds = MessageVisibility::query()
            ->where('user_id', $user->user_id)
            ->pluck('message_id')
            ->flip();

        $timelineItems = $timeline->forStudent($conversation, $user);

        $isHidden = fn (array $item): bool => $item['type'] === 'message'
            && isset($hiddenMessageIds[$item['message']->message_id]);

        return view('student.conversations.show', [
            'conversation' => $conversation,
            'timeline' => $timelineItems->reject($isHidden)->values(),
            'hiddenMessages' => $timelineItems->filter($isHidden)->map(fn (array $item) => $item['message'])->values(),
        ]);
    }
}
