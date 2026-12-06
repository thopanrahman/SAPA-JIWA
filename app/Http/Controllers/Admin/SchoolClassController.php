<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelolaan kelas dan tahun ajaran oleh Pengelola Sistem.
 */
class SchoolClassController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SchoolClass::class);

        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $academicYear = trim((string) $request->query('academic_year', ''));

        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $classes = SchoolClass::query()
            ->withCount([
                'rosters',
                'rosters as active_rosters_count' => fn ($q) => $q->where('student_status', 'active'),
                'rosters as linked_rosters_count' => fn ($q) => $q->whereNotNull('user_id'),
                'activationCodes',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('class_name', 'ilike', "%{$search}%")
                        ->orWhere('academic_year', 'ilike', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($academicYear !== '', fn ($q) => $q->where('academic_year', $academicYear))
            ->orderByDesc('academic_year')
            ->orderBy('class_name')
            ->paginate(20)
            ->withQueryString();

        $academicYears = SchoolClass::query()
            ->select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        return view('admin.classes.index', [
            'classes' => $classes,
            'academicYears' => $academicYears,
            'search' => $search,
            'status' => $status,
            'academicYear' => $academicYear,
            'totalClasses' => SchoolClass::count(),
            'activeClasses' => SchoolClass::where('is_active', true)->count(),
        ]);
    }

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        Gate::authorize('view', $schoolClass);

        $search = trim((string) $request->query('q', ''));

        $rosters = $schoolClass->rosters()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('nis', 'ilike', "%{$search}%")
                        ->orWhere('student_name', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('student_name')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total_rosters' => $schoolClass->rosters()->count(),
            'active_rosters' => $schoolClass->rosters()->where('student_status', 'active')->count(),
            'linked_accounts' => $schoolClass->rosters()->whereNotNull('user_id')->count(),
            'unlinked_active' => $schoolClass->rosters()->where('student_status', 'active')->whereNull('user_id')->count(),
            'activation_codes' => $schoolClass->activationCodes()->count(),
        ];

        $auditLogs = AuditLog::query()
            ->with('actor')
            ->where('target_type', 'classes')
            ->where('target_id', (string) $schoolClass->class_id)
            ->orderByDesc('occurred_at')
            ->limit(20)
            ->get();

        return view('admin.classes.show', [
            'class' => $schoolClass,
            'rosters' => $rosters,
            'search' => $search,
            'stats' => $stats,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', SchoolClass::class);

        return view('admin.classes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', SchoolClass::class);

        $validated = $request->validate([
            'class_name' => [
                'required', 'string', 'max:100',
                Rule::unique('classes', 'class_name')
                    ->where('academic_year', $request->input('academic_year')),
            ],
            'academic_year' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $class = SchoolClass::create([
            'class_name' => $validated['class_name'],
            'academic_year' => $validated['academic_year'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        AuditLogger::log('class.created', $request->user(), 'classes', (string) $class->class_id, [
            'class_name' => $class->class_name,
            'academic_year' => $class->academic_year,
            'is_active' => $class->is_active,
        ]);

        return redirect()
            ->route('admin.classes.index')
            ->with('status', 'Kelas berhasil ditambahkan.');
    }

    public function edit(SchoolClass $schoolClass): View
    {
        Gate::authorize('update', $schoolClass);

        $schoolClass->loadCount(['rosters', 'activationCodes']);

        return view('admin.classes.edit', ['class' => $schoolClass]);
    }

    public function update(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('update', $schoolClass);

        $validated = $request->validate([
            'class_name' => [
                'required', 'string', 'max:100',
                Rule::unique('classes', 'class_name')
                    ->where('academic_year', $request->input('academic_year'))
                    ->ignore($schoolClass->class_id, 'class_id'),
            ],
            'academic_year' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldName = (string) $schoolClass->class_name;
        $oldYear = (string) $schoolClass->academic_year;
        $oldActive = (bool) $schoolClass->is_active;

        $newActive = (bool) ($validated['is_active'] ?? false);

        $schoolClass->fill([
            'class_name' => $validated['class_name'],
            'academic_year' => $validated['academic_year'],
            'is_active' => $newActive,
        ])->save();

        AuditLogger::log('class.updated', $request->user(), 'classes', (string) $schoolClass->class_id, [
            'old_class_name' => $oldName,
            'new_class_name' => $schoolClass->class_name,
            'old_academic_year' => $oldYear,
            'new_academic_year' => $schoolClass->academic_year,
            'old_is_active' => $oldActive,
            'new_is_active' => $schoolClass->is_active,
        ]);

        return redirect()
            ->route('admin.classes.index')
            ->with('status', 'Kelas berhasil diperbarui.');
    }
}
