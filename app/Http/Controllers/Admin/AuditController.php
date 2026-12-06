<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DeletionLedgerEntry;
use App\Models\User;
use App\Services\AuditPresenter;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pusat investigasi audit log dan penampil deletion ledger untuk Pengelola Sistem.
 *
 * Audit log bersifat append-only (dilindungi trigger PostgreSQL); seluruh
 * operasi di controller ini bersifat baca saja tanpa fitur ubah atau hapus.
 */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));
        $category = trim((string) $request->query('category', ''));
        $role = trim((string) $request->query('role', ''));
        $result = trim((string) $request->query('result', ''));
        $actorParam = trim((string) $request->query('actor_id', ''));
        $actorId = ctype_digit($actorParam) ? (int) $actorParam : 0;
        $actorIsSystem = ($actorParam === 'system');
        $from = is_string($request->query('from')) ? trim($request->query('from')) : '';
        $to = is_string($request->query('to')) ? trim($request->query('to')) : '';

        $categories = AuditPresenter::categories();
        if (! array_key_exists($category, $categories)) {
            $category = '';
        }

        if (! in_array($role, [User::ROLE_SYSTEM_ADMIN, User::ROLE_COUNSELOR, User::ROLE_STUDENT, 'system'], true)) {
            $role = '';
        }

        $logs = AuditLog::query()
            ->with('actor')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('action', 'ilike', "%{$search}%")
                        ->orWhere('target_type', 'ilike', "%{$search}%")
                        ->orWhere('target_id', 'ilike', "%{$search}%")
                        ->orWhere('result', 'ilike', "%{$search}%")
                        ->orWhere('ip_address', 'ilike', "%{$search}%")
                        ->orWhere('user_agent', 'ilike', "%{$search}%")
                        ->orWhereHas('actor', function ($actorQuery) use ($search): void {
                            $actorQuery->where('name', 'ilike', "%{$search}%")
                                ->orWhere('email', 'ilike', "%{$search}%");
                        });
                });
            })
            ->when($action !== '', fn ($query) => $query->where('action', 'ilike', "%{$action}%"))
            ->when($category !== '', function ($query) use ($categories, $category): void {
                $prefixes = $categories[$category]['prefixes'];
                $query->where(function ($inner) use ($prefixes): void {
                    foreach ($prefixes as $prefix) {
                        $inner->orWhere('action', 'ilike', $prefix.'%');
                    }
                });
            })
            ->when($actorIsSystem, fn ($query) => $query->whereNull('actor_user_id'))
            ->when(! $actorIsSystem && $actorId > 0, fn ($query) => $query->where('actor_user_id', $actorId))
            ->when($role === 'system', fn ($query) => $query->whereNull('actor_user_id'))
            ->when($role !== '' && $role !== 'system', function ($query) use ($role): void {
                $query->whereHas('actor', fn ($actorQuery) => $actorQuery->where('role', $role));
            })
            ->when($result !== '', fn ($query) => $query->where('result', $result))
            ->when($from !== '', fn ($query) => $query->where('occurred_at', '>=', $from.' 00:00:00'))
            ->when($to !== '', fn ($query) => $query->where('occurred_at', '<=', $to.' 23:59:59'))
            ->orderByDesc('occurred_at')
            ->orderByDesc('audit_log_id')
            ->paginate(30)
            ->withQueryString();

        $availableActions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $availableResults = AuditLog::query()
            ->select('result')
            ->distinct()
            ->orderBy('result')
            ->pluck('result');

        $stats = [
            'total_all' => AuditLog::count(),
            'today' => AuditLog::where('occurred_at', '>=', now()->startOfDay())->count(),
            'last_7_days' => AuditLog::where('occurred_at', '>=', now()->subDays(7))->count(),
            'non_success' => AuditLog::whereNotIn('result', ['success', 'completed'])->count(),
        ];

        return view('admin.audit.index', [
            'logs' => $logs,
            'search' => $search,
            'action' => $action,
            'category' => $category,
            'role' => $role,
            'result' => $result,
            'actorParam' => $actorParam,
            'actorId' => $actorId,
            'from' => $from,
            'to' => $to,
            'categories' => $categories,
            'availableActions' => $availableActions,
            'availableResults' => $availableResults,
            'actors' => User::query()->orderBy('name')->get(['user_id', 'name', 'role']),
            'stats' => $stats,
        ]);
    }

    public function ledger(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $scope = trim((string) $request->query('scope', ''));
        $performerId = $request->integer('performed_by');
        $from = is_string($request->query('from')) ? trim($request->query('from')) : '';
        $to = is_string($request->query('to')) ? trim($request->query('to')) : '';

        $entries = DeletionLedgerEntry::query()
            ->with('performer')
            ->when($search !== '', fn ($query) => $query->where('subject_reference', 'ilike', "%{$search}%"))
            ->when($scope !== '', fn ($query) => $query->where('deletion_scope', $scope))
            ->when($performerId > 0, fn ($query) => $query->where('performed_by', $performerId))
            ->when($from !== '', fn ($query) => $query->where('deleted_at', '>=', $from.' 00:00:00'))
            ->when($to !== '', fn ($query) => $query->where('deleted_at', '<=', $to.' 23:59:59'))
            ->orderByDesc('deleted_at')
            ->orderByDesc('deletion_id')
            ->paginate(30)
            ->withQueryString();

        $availableScopes = DeletionLedgerEntry::query()
            ->select('deletion_scope')
            ->distinct()
            ->orderBy('deletion_scope')
            ->pluck('deletion_scope');

        $performers = User::query()
            ->whereIn('user_id', DeletionLedgerEntry::query()->whereNotNull('performed_by')->distinct()->pluck('performed_by'))
            ->orderBy('name')
            ->get(['user_id', 'name', 'role']);

        $stats = [
            'total' => DeletionLedgerEntry::count(),
            'last_30_days' => DeletionLedgerEntry::where('deleted_at', '>=', now()->subDays(30))->count(),
            'latest_at' => DeletionLedgerEntry::max('deleted_at'),
        ];

        return view('admin.audit.ledger', [
            'entries' => $entries,
            'search' => $search,
            'scope' => $scope,
            'performerId' => $performerId,
            'from' => $from,
            'to' => $to,
            'availableScopes' => $availableScopes,
            'performers' => $performers,
            'stats' => $stats,
        ]);
    }
}
