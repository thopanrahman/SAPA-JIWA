<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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
}
