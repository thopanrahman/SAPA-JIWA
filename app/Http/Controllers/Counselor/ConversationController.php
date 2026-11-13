<?php

namespace App\Http\Controllers\Counselor;

use App\Events\MessageRead;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\MessageVisibility;
use App\Services\MessageService;
use App\Services\TimelineService;
use App\Support\SafeBroadcast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Daftar dan tampilan percakapan untuk Guru BK.
 *
 * Guru BK hanya melihat pesan pada periode assignment-nya, tetapi dapat
 * membaca semua keluhan siswa.
 */
class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $counselor = $request->user();

        $conversations = Conversation::query()
            ->whereHas('assignments', fn ($query) => $query->where('teacher_user_id', $counselor->user_id))
            ->with(['student.roster.schoolClass'])
            ->orderByDesc('updated_at')
            ->paginate(20);

        $assignmentIds = ConversationAssignment::query()
            ->where('teacher_user_id', $counselor->user_id)
            ->pluck('assignment_id');

        $unreadByConversation = Message::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->where('sender_user_id', '!=', $counselor->user_id)
            ->whereNull('read_at')
            ->selectRaw('conversation_id, count(*) as total')
            ->groupBy('conversation_id')
            ->pluck('total', 'conversation_id');

        $lastMessages = Message::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->orderByDesc('created_at')
            ->get()
            ->unique('conversation_id')
            ->keyBy('conversation_id');

        return view('counselor.conversations.index', [
            'conversations' => $conversations,
            'unreadByConversation' => $unreadByConversation,
            'lastMessages' => $lastMessages,
        ]);
    }

    public function show(Request $request, Conversation $conversation, TimelineService $timeline, MessageService $messages): View
    {
        Gate::authorize('view', $conversation);

        $counselor = $request->user();

        $conversation->load(['student.roster.schoolClass']);

        // Pesan yang ditujukan kepada Guru BK ini ditandai sudah dibaca.
        $markedRead = $messages->markRead($conversation, $counselor);

        if ($markedRead > 0) {
            SafeBroadcast::dispatch(new MessageRead($conversation->conversation_id, $counselor->user_id));
        }

        $hiddenMessageIds = MessageVisibility::query()
            ->where('user_id', $counselor->user_id)
            ->pluck('message_id')
            ->flip();

        $timelineItems = $timeline->forCounselor($conversation, $counselor);

        $isHidden = fn (array $item): bool => $item['type'] === 'message'
            && isset($hiddenMessageIds[$item['message']->message_id]);

        $activeAssignment = $conversation->assignments()
            ->where('teacher_user_id', $counselor->user_id)
            ->whereNull('ended_at')
            ->first();

        return view('counselor.conversations.show', [
            'conversation' => $conversation,
            'activeAssignment' => $activeAssignment,
            'timeline' => $timelineItems->reject($isHidden)->values(),
            'hiddenMessages' => $timelineItems->filter($isHidden)->map(fn (array $item) => $item['message'])->values(),
            'myAssignments' => $conversation->assignments()
                ->where('teacher_user_id', $counselor->user_id)
                ->orderBy('assigned_at')
                ->get(),
        ]);
    }
}
