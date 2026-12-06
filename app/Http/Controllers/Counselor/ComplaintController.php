<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tampilan keluhan untuk Guru BK.
 *
 * Guru BK dapat membaca semua keluhan (termasuk keluhan lama sebelum
 * penugasannya), tetapi tidak dapat mengubah atau menghapusnya.
 */
class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Complaint::class);

        $search = trim((string) $request->query('q', ''));
        $classId = $request->integer('class_id');
        $category = (string) $request->query('category', '');
        $urgentOnly = $request->boolean('urgent');
        $from = $request->query('from');
        $to = $request->query('to');

        $complaints = Complaint::query()
            ->with(['student.roster.schoolClass'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('student', function ($inner) use ($search): void {
                    $inner->where('name', 'ilike', "%{$search}%")
                        ->orWhereHas('roster', fn ($roster) => $roster->where('nis', 'ilike', "%{$search}%"));
                });
            })
            ->when($classId > 0, function ($query) use ($classId): void {
                $query->whereHas('student.roster', fn ($roster) => $roster->where('class_id', $classId));
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($urgentOnly, fn ($query) => $query->where('is_urgent', true))
            ->when(is_string($from) && $from !== '', fn ($query) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when(is_string($to) && $to !== '', fn ($query) => $query->where('created_at', '<=', $to.' 23:59:59'))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('counselor.complaints.index', [
            'complaints' => $complaints,
            'classes' => SchoolClass::orderBy('class_name')->get(),
            'categories' => config('sapa.complaint_categories'),
            'feelings' => config('sapa.feelings'),
            'search' => $search,
            'classId' => $classId,
            'category' => $category,
            'urgentOnly' => $urgentOnly,
            'from' => is_string($from) ? $from : '',
            'to' => is_string($to) ? $to : '',
        ]);
    }

    public function show(Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        $complaint->load('student.roster.schoolClass');

        return view('counselor.complaints.show', [
            'complaint' => $complaint,
            'categories' => config('sapa.complaint_categories'),
            'feelings' => config('sapa.feelings'),
            'studentComplaintCount' => Complaint::where('student_user_id', $complaint->student_user_id)->count(),
        ]);
    }

    /**
     * Halaman khusus "Pesan Mendesak".
     *
     * Menggabungkan pesan chat yang ditandai prioritas oleh siswa dengan
     * keluhan prioritas, tanpa mengubah aturan akses yang sudah ada.
     */
    public function urgent(Request $request): View
    {
        Gate::authorize('viewAny', Complaint::class);

        $counselor = $request->user();

        $assignmentIds = ConversationAssignment::query()
            ->where('teacher_user_id', $counselor->user_id)
            ->pluck('assignment_id');

        $urgentMessageQuery = Message::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->where('sender_user_id', '!=', $counselor->user_id)
            ->where('is_urgent', true);

        return view('counselor.urgent.index', [
            'urgentMessages' => (clone $urgentMessageQuery)
                ->with(['conversation.student.roster.schoolClass'])
                ->orderByDesc('created_at')
                ->paginate(10, ['*'], 'pesan_page')
                ->withQueryString(),
            'urgentComplaints' => Complaint::query()
                ->with(['student.roster.schoolClass'])
                ->where('is_urgent', true)
                ->orderByDesc('created_at')
                ->paginate(10, ['*'], 'keluhan_page')
                ->withQueryString(),
            'urgentMessagesTotal' => (clone $urgentMessageQuery)->count(),
            'urgentMessagesUnread' => (clone $urgentMessageQuery)->whereNull('read_at')->count(),
            'urgentComplaintsTotal' => Complaint::where('is_urgent', true)->count(),
            'categories' => config('sapa.complaint_categories'),
            'feelings' => config('sapa.feelings'),
        ]);
    }
}
