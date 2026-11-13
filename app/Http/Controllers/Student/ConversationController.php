<?php

namespace App\Http\Controllers\Student;

use App\Events\MessageRead;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\MessageVisibility;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\MessageService;
use App\Services\TimelineService;
use App\Support\SafeBroadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ruang percakapan siswa dan pemilihan/pergantian Guru BK.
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
                ->with('status', 'Kirim keluhan pertama Anda untuk membuka ruang percakapan.');
        }

        Gate::authorize('view', $conversation);

        // Pesan yang ditujukan kepada siswa ditandai sudah dibaca.
        $markedRead = $messages->markRead($conversation, $user);

        if ($markedRead > 0) {
            SafeBroadcast::dispatch(new MessageRead($conversation->conversation_id, $user->user_id));
        }

        $activeAssignment = $conversation->assignments()
            ->whereNull('ended_at')
            ->with('teacher')
            ->first();

        $counselors = $activeAssignment === null
            ? User::query()
                ->where('role', User::ROLE_COUNSELOR)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();

        $hiddenMessageIds = MessageVisibility::query()
            ->where('user_id', $user->user_id)
            ->pluck('message_id')
            ->flip();

        $timelineItems = $timeline->forStudent($conversation, $user);

        $isHidden = fn (array $item): bool => $item['type'] === 'message'
            && isset($hiddenMessageIds[$item['message']->message_id]);

        return view('student.conversations.show', [
            'conversation' => $conversation,
            'activeAssignment' => $activeAssignment,
            'counselors' => $counselors,
            'timeline' => $timelineItems->reject($isHidden)->values(),
            'hiddenMessages' => $timelineItems->filter($isHidden)->map(fn (array $item) => $item['message'])->values(),
            'assignmentHistory' => $conversation->assignments()->with('teacher')->orderBy('assigned_at')->get(),
        ]);
    }

    public function assign(Request $request, AssignmentService $assignments): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'user_id')->where('role', User::ROLE_COUNSELOR),
            ],
        ]);

        $user = $request->user();

        $conversation = Conversation::query()
            ->where('student_user_id', $user->user_id)
            ->firstOrFail();

        $teacher = User::findOrFail($validated['teacher_user_id']);

        $assignments->assign($conversation, $teacher, $user);

        return redirect()
            ->route('student.conversation.show')
            ->with('status', 'Guru BK '.$teacher->name.' sekarang menangani percakapan Anda.');
    }
}
