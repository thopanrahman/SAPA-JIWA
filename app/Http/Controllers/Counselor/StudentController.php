<?php

namespace App\Http\Controllers\Counselor;

use App\Http\Controllers\Controller;
use App\Models\StudentRoster;
use App\Services\StudentDeletionService;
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
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StudentRoster::class);

        $search = trim((string) $request->query('q', ''));

        $rosters = StudentRoster::query()
            ->with('schoolClass')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('nis', 'ilike', "%{$search}%")
                        ->orWhere('student_name', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('student_name')
            ->paginate(20)
            ->withQueryString();

        return view('counselor.students.index', [
            'rosters' => $rosters,
            'search' => $search,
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
