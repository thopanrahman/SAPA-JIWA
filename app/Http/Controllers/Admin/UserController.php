<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Pengelolaan akun oleh Pengelola Sistem.
 *
 * Pembuatan akun dari panel ini hanya menghasilkan akun Guru BK (role dan NIP
 * tidak dapat disuntikkan melalui formulir ini). Perubahan status aktif akun
 * dicatat pada audit log beserta nilai sebelum/sesudah.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));
        $verified = trim((string) $request->query('verified', ''));
        $passwordPending = $request->boolean('password_pending');

        if (! in_array($role, [User::ROLE_STUDENT, User::ROLE_COUNSELOR, User::ROLE_SYSTEM_ADMIN], true)) {
            $role = '';
        }

        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        if (! in_array($verified, ['verified', 'unverified'], true)) {
            $verified = '';
        }

        $users = User::query()
            ->with(['roster.schoolClass'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%")
                        ->orWhere('nip', 'ilike', "%{$search}%")
                        ->orWhereHas('roster', function ($rosterQuery) use ($search): void {
                            $rosterQuery->where('nis', 'ilike', "%{$search}%")
                                ->orWhere('student_name', 'ilike', "%{$search}%");
                        });
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($verified === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when($verified === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->when($passwordPending, fn ($query) => $query->where('must_change_password', true))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'total' => User::count(),
            'student' => User::where('role', User::ROLE_STUDENT)->count(),
            'counselor' => User::where('role', User::ROLE_COUNSELOR)->count(),
            'system_admin' => User::where('role', User::ROLE_SYSTEM_ADMIN)->count(),
            'inactive' => User::where('is_active', false)->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'verified' => $verified,
            'passwordPending' => $passwordPending,
            'counts' => $counts,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => PasswordRules::default(),
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_COUNSELOR,
            'email_verified_at' => now(),
            'must_change_password' => true,
            'is_active' => true,
        ]);

        AuditLogger::log(
            'user.created',
            $request->user(),
            'users',
            (string) $user->user_id,
            ['role' => $user->role],
        );

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', 'Akun Guru BK dibuat. Password awal wajib diganti saat login pertama.');
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $user->load([
            'roster.schoolClass',
            'privacyConsents' => fn ($query) => $query->orderByDesc('accepted_at'),
        ]);

        $accountAuditLogs = AuditLog::query()
            ->with('actor')
            ->where('target_type', 'users')
            ->where('target_id', (string) $user->user_id)
            ->orderByDesc('occurred_at')
            ->limit(15)
            ->get();

        $actorActivityLogs = AuditLog::query()
            ->with('actor')
            ->where('actor_user_id', $user->user_id)
            ->orderByDesc('occurred_at')
            ->limit(15)
            ->get();

        return view('admin.users.show', [
            'user' => $user,
            'auditLogs' => $accountAuditLogs,
            'actorActivityLogs' => $actorActivityLogs,
        ]);
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        if ($request->user()->user_id === $user->user_id) {
            return back()->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        if ($user->role === User::ROLE_SYSTEM_ADMIN) {
            return back()->withErrors(['status' => 'Akun Pengelola Sistem tidak dapat dinonaktifkan dari sini.']);
        }

        $oldActive = (bool) $user->is_active;
        $newActive = ! $oldActive;

        $user->forceFill(['is_active' => $newActive])->save();

        AuditLogger::log(
            $newActive ? 'user.activated' : 'user.deactivated',
            $request->user(),
            'users',
            (string) $user->user_id,
            [
                'target_role' => $user->role,
                'old_is_active' => $oldActive,
                'new_is_active' => $newActive,
            ],
        );

        return back()->with('status', $newActive ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }
}
