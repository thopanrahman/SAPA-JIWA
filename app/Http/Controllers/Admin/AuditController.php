<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DeletionLedgerEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penampil audit log dan deletion ledger untuk Pengelola Sistem.
 *
 * Audit log bersifat append-only; halaman ini hanya membaca.
 */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $actorId = $request->integer('actor_id');
        $from = $request->query('from');
        $to = $request->query('to');

        $logs = AuditLog::query()
            ->with('actor')
            ->when($action !== '', fn ($query) => $query->where('action', 'ilike', "%{$action}%"))
            ->when($actorId > 0, fn ($query) => $query->where('actor_user_id', $actorId))
            ->when(is_string($from) && $from !== '', fn ($query) => $query->where('occurred_at', '>=', $from.' 00:00:00'))
            ->when(is_string($to) && $to !== '', fn ($query) => $query->where('occurred_at', '<=', $to.' 23:59:59'))
            ->orderByDesc('occurred_at')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'action' => $action,
            'actorId' => $actorId,
            'from' => is_string($from) ? $from : '',
            'to' => is_string($to) ? $to : '',
            'actors' => User::query()->orderBy('name')->get(['user_id', 'name', 'role']),
        ]);
    }

    public function ledger(): View
    {
        return view('admin.audit.ledger', [
            'entries' => DeletionLedgerEntry::query()
                ->with('performer')
                ->orderByDesc('deleted_at')
                ->paginate(30),
        ]);
    }
}
