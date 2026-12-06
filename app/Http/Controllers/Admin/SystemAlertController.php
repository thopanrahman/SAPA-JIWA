<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemAlert;
use App\Models\User;
use App\Services\SystemAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pusat Notifikasi Kendala (System Alerts) untuk Pengelola Sistem.
 *
 * Menyediakan pemantauan kendala otomatis maupun laporan manual, filter multi-dimensi,
 * pemeriksaan detail, pembaruan status penanganan, dan catatan investigasi.
 * Sengaja tidak menyediakan aksi hapus agar riwayat insiden tetap terjaga untuk audit.
 */
class SystemAlertController extends Controller
{
    public function __construct(
        private readonly SystemAlertService $alerts,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SystemAlert::class);

        $search = trim((string) $request->query('q', ''));
        $severity = trim((string) $request->query('severity', ''));
        $category = trim((string) $request->query('category', ''));
        $source = trim((string) $request->query('source', ''));
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));
        $sort = trim((string) $request->query('sort', 'latest'));

        $allowedSeverities = array_keys(SystemAlert::severities());
        $allowedCategories = array_keys(SystemAlert::categories());
        $allowedStatuses = array_keys(SystemAlert::statuses());
        $allowedRoles = [User::ROLE_STUDENT, User::ROLE_COUNSELOR, User::ROLE_SYSTEM_ADMIN, 'system'];
        $allowedSorts = ['latest', 'oldest', 'severity_desc', 'occurrences_desc'];

        if (! in_array($severity, $allowedSeverities, true)) {
            $severity = '';
        }
        if (! in_array($category, $allowedCategories, true)) {
            $category = '';
        }
        if (! in_array($source, [SystemAlert::SOURCE_AUTOMATIC, SystemAlert::SOURCE_MANUAL], true)) {
            $source = '';
        }
        if (! in_array($role, $allowedRoles, true)) {
            $role = '';
        }
        if ($status !== 'open' && ! in_array($status, $allowedStatuses, true)) {
            $status = '';
        }
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'latest';
        }
        if ($from !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = '';
        }
        if ($to !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = '';
        }

        $query = SystemAlert::query()->with(['reporter', 'handler']);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($inner) use ($like): void {
                $inner->where('reference_code', 'ilike', $like)
                    ->orWhere('title', 'ilike', $like)
                    ->orWhere('description', 'ilike', $like)
                    ->orWhere('feature_name', 'ilike', $like)
                    ->orWhere('route_name', 'ilike', $like)
                    ->orWhere('log_reference', 'ilike', $like);
            });
        }

        if ($severity !== '') {
            $query->where('severity', $severity);
        }
        if ($category !== '') {
            $query->where('category', $category);
        }
        if ($source !== '') {
            $query->where('source', $source);
        }
        if ($role !== '') {
            $query->where('affected_role', $role);
        }
        if ($status === 'open') {
            $query->whereNotIn('status', [SystemAlert::STATUS_RESOLVED, SystemAlert::STATUS_NO_ACTION]);
        } elseif ($status !== '') {
            $query->where('status', $status);
        }
        if ($from !== '') {
            $query->where('last_occurred_at', '>=', $from.' 00:00:00');
        }
        if ($to !== '') {
            $query->where('last_occurred_at', '<=', $to.' 23:59:59');
        }

        match ($sort) {
            'oldest' => $query->orderBy('last_occurred_at')->orderBy('alert_id'),
            'severity_desc' => $query
                ->orderByRaw("CASE severity WHEN 'critical' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END DESC")
                ->orderByDesc('last_occurred_at'),
            'occurrences_desc' => $query->orderByDesc('occurrence_count')->orderByDesc('last_occurred_at'),
            default => $query->orderByDesc('last_occurred_at')->orderByDesc('alert_id'),
        };

        $alerts = $query->paginate(20)->withQueryString();

        $summary = [
            'total' => SystemAlert::count(),
            'new' => SystemAlert::where('status', SystemAlert::STATUS_NEW)->count(),
            'critical_high' => SystemAlert::query()
                ->whereNotIn('status', [SystemAlert::STATUS_RESOLVED, SystemAlert::STATUS_NO_ACTION])
                ->whereIn('severity', [SystemAlert::SEVERITY_CRITICAL, SystemAlert::SEVERITY_HIGH])
                ->count(),
            'in_handling' => SystemAlert::query()
                ->whereIn('status', [SystemAlert::STATUS_INVESTIGATING, SystemAlert::STATUS_IN_PROGRESS])
                ->count(),
            'resolved' => SystemAlert::where('status', SystemAlert::STATUS_RESOLVED)->count(),
            'unread' => SystemAlert::whereNull('read_at')->count(),
        ];

        $activeFilterCount = collect([$search, $severity, $category, $source, $role, $status, $from, $to])
            ->filter(fn (string $v): bool => $v !== '')
            ->count();

        return view('admin.alerts.index', [
            'alerts' => $alerts,
            'summary' => $summary,
            'severities' => SystemAlert::severities(),
            'categories' => SystemAlert::categories(),
            'statuses' => SystemAlert::statuses(),
            'filters' => [
                'q' => $search,
                'severity' => $severity,
                'category' => $category,
                'source' => $source,
                'role' => $role,
                'status' => $status,
                'from' => $from,
                'to' => $to,
                'sort' => $sort,
            ],
            'activeFilterCount' => $activeFilterCount,
        ]);
    }

    public function show(SystemAlert $systemAlert): View
    {
        Gate::authorize('view', $systemAlert);

        $systemAlert->load(['reporter', 'handler', 'histories.actor']);

        $relatedAuditLogs = AuditLog::query()
            ->with('actor')
            ->where('target_type', 'system_alerts')
            ->where('target_id', (string) $systemAlert->alert_id)
            ->orderByDesc('occurred_at')
            ->limit(25)
            ->get();

        return view('admin.alerts.show', [
            'alert' => $systemAlert,
            'statuses' => SystemAlert::statuses(),
            'relatedAuditLogs' => $relatedAuditLogs,
        ]);
    }

    public function markRead(Request $request, SystemAlert $systemAlert): RedirectResponse
    {
        Gate::authorize('update', $systemAlert);

        $this->alerts->markRead($systemAlert, $request->user());

        return back()->with('status', "Kendala {$systemAlert->reference_code} ditandai sudah dibaca.");
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', SystemAlert::class);

        $count = $this->alerts->markAllRead($request->user());

        $message = $count > 0
            ? "{$count} notifikasi kendala ditandai sudah dibaca."
            : 'Semua notifikasi kendala sudah dibaca.';

        return back()->with('status', $message);
    }

    public function updateStatus(Request $request, SystemAlert $systemAlert): RedirectResponse
    {
        Gate::authorize('update', $systemAlert);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(SystemAlert::statuses()))],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Pilih status penanganan yang valid.',
            'status.in' => 'Status penanganan tidak dikenali.',
            'note.max' => 'Catatan penanganan maksimal 2.000 karakter.',
        ]);

        $updated = $this->alerts->updateStatus(
            $systemAlert,
            $request->user(),
            $validated['status'],
            $validated['note'] ?? null,
        );

        return back()->with(
            'status',
            "Status kendala {$updated->reference_code} diperbarui menjadi {$updated->statusLabel()}.",
        );
    }

    public function addNote(Request $request, SystemAlert $systemAlert): RedirectResponse
    {
        Gate::authorize('update', $systemAlert);

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'note.required' => 'Catatan penanganan wajib diisi.',
            'note.min' => 'Catatan penanganan minimal 3 karakter.',
            'note.max' => 'Catatan penanganan maksimal 2.000 karakter.',
        ]);

        $this->alerts->addNote($systemAlert, $request->user(), $validated['note']);

        return back()->with('status', "Catatan penanganan ditambahkan pada {$systemAlert->reference_code}.");
    }
}
