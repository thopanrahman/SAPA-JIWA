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
 * Tahap ini hanya membuat akun Guru BK dan menonaktifkan akun. Fitur lain
 * (registrasi siswa, penghapusan permanen) dikerjakan pada tahap berikutnya.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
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

        return view('admin.users.show', [
            'user' => $user,
            'auditLogs' => AuditLog::query()
                ->where('target_type', 'users')
                ->where('target_id', (string) $user->user_id)
                ->latest('occurred_at')
                ->limit(10)
                ->get(),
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

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        AuditLogger::log(
            $user->is_active ? 'user.activated' : 'user.deactivated',
            $request->user(),
            'users',
            (string) $user->user_id,
        );

        return back()->with('status', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }
}
