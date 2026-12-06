<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Services\AuditLogger;
use App\Services\RosterImportService;
use App\Services\RosterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelolaan roster siswa: daftar, penambahan manual, melihat detail,
 * pemantauan kesesuaian akun, koreksi data resmi, mutasi kelas, dan impor CSV/XLSX.
 */
class RosterController extends Controller
{
    public function __construct(
        private readonly RosterImportService $imports,
        private readonly RosterService $rosters,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StudentRoster::class);

        $search = trim((string) $request->query('q', ''));
        $classId = $request->integer('class_id');
        $status = trim((string) $request->query('status', ''));
        $account = trim((string) $request->query('account', ''));

        if (! in_array($status, ['active', 'inactive', 'graduated'], true)) {
            $status = '';
        }

        if (! in_array($account, ['linked', 'unlinked', 'mismatch'], true)) {
            $account = '';
        }

        $rosters = StudentRoster::query()
            ->with(['schoolClass', 'user'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('nis', 'ilike', "%{$search}%")
                        ->orWhere('student_name', 'ilike', "%{$search}%");
                });
            })
            ->when($classId > 0, fn ($query) => $query->where('class_id', $classId))
            ->when($status !== '', fn ($query) => $query->where('student_status', $status))
            ->when($account === 'linked', fn ($query) => $query->whereNotNull('user_id'))
            ->when($account === 'unlinked', fn ($query) => $query->whereNull('user_id'))
            ->when($account === 'mismatch', function ($query): void {
                $query->whereNotNull('user_id')
                    ->where(function ($inner): void {
                        $inner->where(function ($pair): void {
                            $pair->where('student_status', 'active')
                                ->whereHas('user', fn ($u) => $u->where('is_active', false));
                        })->orWhere(function ($pair): void {
                            $pair->where('student_status', '!=', 'active')
                                ->whereHas('user', fn ($u) => $u->where('is_active', true));
                        })->orWhereHas('user', fn ($u) => $u->whereNull('email_verified_at'));
                    });
            })
            ->orderBy('student_name')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => StudentRoster::count(),
            'linked' => StudentRoster::whereNotNull('user_id')->count(),
            'unlinked' => StudentRoster::whereNull('user_id')->count(),
            'mismatch' => StudentRoster::query()
                ->whereNotNull('user_id')
                ->where(function ($inner): void {
                    $inner->where(function ($pair): void {
                        $pair->where('student_status', 'active')
                            ->whereHas('user', fn ($u) => $u->where('is_active', false));
                    })->orWhere(function ($pair): void {
                        $pair->where('student_status', '!=', 'active')
                            ->whereHas('user', fn ($u) => $u->where('is_active', true));
                    })->orWhereHas('user', fn ($u) => $u->whereNull('email_verified_at'));
                })
                ->count(),
        ];

        return view('admin.rosters.index', [
            'rosters' => $rosters,
            'classes' => SchoolClass::orderByDesc('academic_year')->orderBy('class_name')->get(),
            'search' => $search,
            'classId' => $classId,
            'status' => $status,
            'account' => $account,
            'summary' => $summary,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', StudentRoster::class);

        return view('admin.rosters.create', [
            'classes' => SchoolClass::where('is_active', true)->orderBy('class_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', StudentRoster::class);

        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('student_rosters', 'nis')],
            'student_name' => ['required', 'string', 'max:150'],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'class_id')->where('is_active', true)],
            'student_status' => ['required', Rule::in(['active', 'inactive', 'graduated'])],
        ]);

        $roster = StudentRoster::create([
            ...$validated,
            'graduated_at' => $validated['student_status'] === 'graduated' ? now() : null,
        ]);

        $this->rosters->openInitialHistory($roster, $roster->class_id, 'input-manual');

        AuditLogger::log(
            'roster.created',
            $request->user(),
            'student_rosters',
            (string) $roster->student_roster_id,
            [
                'nis' => $roster->nis,
                'class_id' => $roster->class_id,
            ]
        );

        return redirect()
            ->route('admin.rosters.index')
            ->with('status', 'Siswa berhasil ditambahkan ke roster.');
    }

    public function show(StudentRoster $studentRoster): View
    {
        Gate::authorize('view', $studentRoster);

        $studentRoster->load([
            'schoolClass',
            'user',
            'classHistories' => fn ($query) => $query->with('schoolClass')->orderByDesc('started_at'),
        ]);

        $auditLogs = AuditLog::query()
            ->with('actor')
            ->where('target_type', 'student_rosters')
            ->where('target_id', (string) $studentRoster->student_roster_id)
            ->orderByDesc('occurred_at')
            ->limit(15)
            ->get();

        return view('admin.rosters.show', [
            'roster' => $studentRoster,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function edit(StudentRoster $studentRoster): View
    {
        Gate::authorize('update', $studentRoster);

        $studentRoster->load(['schoolClass', 'user']);

        $classes = SchoolClass::query()
            ->where('is_active', true)
            ->orWhere('class_id', $studentRoster->class_id)
            ->orderBy('class_name')
            ->get();

        return view('admin.rosters.edit', [
            'roster' => $studentRoster,
            'classes' => $classes,
        ]);
    }

    public function update(Request $request, StudentRoster $studentRoster): RedirectResponse
    {
        Gate::authorize('update', $studentRoster);

        $validated = $request->validate([
            'student_name' => ['required', 'string', 'max:150'],
            'class_id' => [
                'required',
                'integer',
                Rule::exists('classes', 'class_id'),
                function (string $attribute, mixed $value, \Closure $fail) use ($studentRoster): void {
                    $classId = (int) $value;
                    if ($classId !== (int) $studentRoster->class_id) {
                        $target = SchoolClass::find($classId);
                        if (! $target || ! $target->is_active) {
                            $fail('Kelas tujuan harus merupakan kelas yang aktif.');
                        }
                    }
                },
            ],
            'student_status' => ['required', Rule::in(['active', 'inactive', 'graduated'])],
        ]);

        $this->rosters->update($studentRoster, $validated, $request->user());

        return redirect()
            ->route('admin.rosters.show', $studentRoster)
            ->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function importForm(): View
    {
        Gate::authorize('create', StudentRoster::class);

        return view('admin.rosters.import');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', StudentRoster::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        $rows = $this->imports->read($request->file('file'));
        $result = $this->imports->validate($rows);

        $request->session()->put('roster_import', [
            'valid' => $result['valid'],
            'errors' => $result['errors'],
            'filename' => $request->file('file')->getClientOriginalName(),
            'total' => count($rows),
        ]);

        return view('admin.rosters.preview', [
            'valid' => $result['valid'],
            'rowErrors' => $result['errors'],
            'filename' => $request->file('file')->getClientOriginalName(),
            'total' => count($rows),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        Gate::authorize('create', StudentRoster::class);

        $payload = $request->session()->pull('roster_import');

        if (! is_array($payload) || ! isset($payload['valid'])) {
            return redirect()
                ->route('admin.rosters.import')
                ->withErrors(['file' => 'Tidak ada data impor. Unggah berkas terlebih dahulu.']);
        }

        if ($payload['valid'] === []) {
            return redirect()
                ->route('admin.rosters.import')
                ->withErrors(['file' => 'Tidak ada baris valid untuk disimpan.']);
        }

        $result = $this->imports->apply($payload['valid'], $request->user());

        return redirect()
            ->route('admin.rosters.index')
            ->with(
                'status',
                sprintf(
                    'Impor selesai: %d dibuat, %d diperbarui, %d pindah kelas.',
                    $result['created'],
                    $result['updated'],
                    $result['moved'],
                ),
            );
    }
}
