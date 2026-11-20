<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\MotivationalMessage;
use App\Models\Notification;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Dashboard per role: ringkasan data aktual dan pintasan ke fitur yang tersedia.
 */
class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->dashboardRouteName());
    }

    public function student(Request $request): View
    {
        $user = $request->user();

        $conversation = Conversation::query()
            ->where('student_user_id', $user->user_id)
            ->first();

        $activeAssignment = $conversation?->assignments()
            ->whereNull('ended_at')
            ->with('teacher')
            ->first();

        return view('dashboard.student', [
            'roster' => $user->roster()->with('schoolClass')->first(),
            'complaintCount' => Complaint::where('student_user_id', $user->user_id)->count(),
            'hasConversation' => $conversation !== null,
            'activeAssignment' => $activeAssignment,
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
            'latestMotivations' => MotivationalMessage::query()
                ->with('author')
                ->orderByDesc('created_at')
                ->limit(3)
                ->get(),
            'unreadNotifications' => Notification::where('user_id', $user->user_id)->whereNull('read_at')->count(),
        ]);
    }

    public function counselor(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $assignmentIds = ConversationAssignment::query()
            ->where('teacher_user_id', $user->user_id)
            ->pluck('assignment_id');

        $byCategory = Complaint::query()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $byFeeling = Complaint::query()
            ->selectRaw('feeling, count(*) as total')
            ->groupBy('feeling')
            ->pluck('total', 'feeling');

        return view('guru-bk.dashboard', [
            'totalStudents' => StudentRoster::where('student_status', 'active')->count(),
            'totalComplaints' => Complaint::count(),
            'urgentComplaints' => Complaint::where('is_urgent', true)->count(),
            'unreadNotifications' => Notification::where('user_id', $user->user_id)->whereNull('read_at')->count(),
            'unreadMessages' => $assignmentIds->isEmpty()
                ? 0
                : Message::whereIn('assignment_id', $assignmentIds)
                    ->where('sender_user_id', '!=', $user->user_id)
                    ->whereNull('read_at')
                    ->count(),
            'urgentUnreadMessages' => $assignmentIds->isEmpty()
                ? 0
                : Message::whereIn('assignment_id', $assignmentIds)
                    ->where('sender_user_id', '!=', $user->user_id)
                    ->whereNull('read_at')
                    ->where('is_urgent', true)
                    ->count(),
            'recentConversations' => Conversation::query()
                ->whereHas('assignments', fn ($query) => $query->where('teacher_user_id', $user->user_id))
                ->with('student')
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get(),
            'urgentComplaintList' => Complaint::query()
                ->with(['student.roster.schoolClass'])
                ->where('is_urgent', true)
                ->orderByDesc('created_at')
                ->limit(4)
                ->get(),
            'recentMotivations' => MotivationalMessage::query()
                ->with('author')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'unreadByConversation' => $assignmentIds->isEmpty()
                ? collect()
                : Message::query()
                    ->whereIn('assignment_id', $assignmentIds)
                    ->where('sender_user_id', '!=', $user->user_id)
                    ->whereNull('read_at')
                    ->selectRaw('conversation_id, count(*) as total')
                    ->groupBy('conversation_id')
                    ->pluck('total', 'conversation_id'),
            'activeAssignments' => ConversationAssignment::where('teacher_user_id', $user->user_id)
                ->whereNull('ended_at')
                ->count(),
            'categoryCounts' => collect(config('sapa.complaint_categories'))
                ->map(fn (array $meta, string $key): int => (int) ($byCategory[$key] ?? 0)),
            'feelingCounts' => collect(config('sapa.feelings'))
                ->map(fn (array $meta, string $key): int => (int) ($byFeeling[$key] ?? 0)),
        ]);
    }

    public function admin(): View
    {
        $databaseConnected = false;
        try {
            DB::connection()->getPdo();
            $databaseConnected = true;
        } catch (\Throwable) {
            $databaseConnected = false;
        }

        $usersByRole = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $totalUsers = User::count();
        $totalClasses = SchoolClass::count();
        $activeClassesCount = SchoolClass::where('is_active', true)->count();
        $totalRosters = StudentRoster::count();
        $activeRosters = StudentRoster::where('student_status', 'active')->count();

        $recentActivities = AuditLog::query()
            ->with('actor')
            ->orderByDesc('occurred_at')
            ->limit(6)
            ->get();

        $adminActivities = AuditLog::query()
            ->with('actor')
            ->whereHas('actor', fn ($q) => $q->where('role', User::ROLE_SYSTEM_ADMIN))
            ->orderByDesc('occurred_at')
            ->limit(5)
            ->get();

        return view('dashboard.admin', [
            'usersByRole' => $usersByRole,
            'totalUsers' => $totalUsers,
            'totalClasses' => $totalClasses,
            'activeClassesCount' => $activeClassesCount,
            'totalRosters' => $totalRosters,
            'activeRosters' => $activeRosters,
            'totalComplaints' => Complaint::count(),
            'totalConversations' => Conversation::count(),
            'recentActivities' => $recentActivities,
            'adminActivities' => $adminActivities,
            'databaseConnected' => $databaseConnected,
        ]);
    }
}
