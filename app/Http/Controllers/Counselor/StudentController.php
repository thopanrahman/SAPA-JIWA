<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Services\StudentDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Data roster yang dapat dilihat Guru BK.
 *
 * Guru BK juga dapat menghapus permanen data siswa setelah konfirmasi.
 */
class StudentController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', StudentRoster::class);

        $search = trim((string) $request->query('q', ''));
        $classId = $request->integer('class_id');

        $rosters = StudentRoster::query()
            ->with('schoolClass')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('nis', 'ilike', "%{$search}%")
                        ->orWhere('student_name', 'ilike', "%{$search}%");
                });
            })
            ->when($classId > 0, fn ($query) => $query->where('class_id', $classId))
            ->orderBy('student_name')
            ->paginate(20)
            ->withQueryString();

        $totalStudents = StudentRoster::count();
        $activeStudents = StudentRoster::where('student_status', 'active')->count();
        $activatedAccounts = StudentRoster::where('student_status', 'active')
            ->whereNotNull('user_id')
            ->count();

        if ($request->wantsJson()) {
            return response()->json([
                'totalStudents' => $totalStudents,
                'activeStudents' => $activeStudents,
                'activatedAccounts' => $activatedAccounts,
            ]);
        }

        return view('counselor.students.index', [
            'rosters' => $rosters,
            'search' => $search,
            'classId' => $classId,
            'classes' => SchoolClass::orderBy('class_name')->get(),
            'totalStudents' => $totalStudents,
            'activeStudents' => $activeStudents,
            'activatedAccounts' => $activatedAccounts,
        ]);
    }

    public function show(StudentRoster $studentRoster): View
    {
        Gate::authorize('view', $studentRoster);

        $studentRoster->load([
            'schoolClass',
            'classHistories' => fn ($query) => $query->with('schoolClass')->latest('started_at'),
        ]);

        return view('counselor.students.show', [
            'roster' => $studentRoster,
        ]);
    }

    public function destroy(
        Request $request,
        StudentRoster $studentRoster,
        StudentDeletionService $deletion,
    ): RedirectResponse {
        Gate::authorize('deleteData', $studentRoster);

        $validated = $request->validate([
            'nis' => ['required', 'string'],
            'confirm' => ['accepted'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (trim($validated['nis']) !== $studentRoster->nis) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'nis' => 'NIS yang diketik tidak cocok dengan data siswa.',
            ]);
        }

        $deletion->delete($studentRoster, $request->user(), $validated['reason'] ?? null);

        return redirect()
            ->route('counselor.students.index')
            ->with('status', 'Data siswa dihapus permanen. Roster sekolah tetap dipertahankan dan penghapusan tercatat di deletion ledger.');
    }
}
