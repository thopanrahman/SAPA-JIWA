<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        $status = $request->query('status');

        $classes = SchoolClass::query()
            ->withCount(['rosters', 'activationCodes'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('class_name', 'ilike', "%{$search}%")
                        ->orWhere('academic_year', 'ilike', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('academic_year')
            ->orderBy('class_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.classes.index', [
            'classes' => $classes,
            'search' => $search,
            'status' => $status,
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

        AuditLogger::log('class.created', $request->user(), 'classes', (string) $class->class_id);

        return redirect()
            ->route('admin.classes.index')
            ->with('status', 'Kelas berhasil ditambahkan.');
    }

    public function edit(SchoolClass $schoolClass): View
    {
        Gate::authorize('update', $schoolClass);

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

        $schoolClass->fill([
            'class_name' => $validated['class_name'],
            'academic_year' => $validated['academic_year'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ])->save();

        AuditLogger::log('class.updated', $request->user(), 'classes', (string) $schoolClass->class_id);

        return redirect()
            ->route('admin.classes.index')
            ->with('status', 'Kelas berhasil diperbarui.');
    }
}
