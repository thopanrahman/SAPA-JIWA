@extends('layouts.app')

@section('title', 'Detail Akun — SAPA JIWA')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar akun</a>

    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $user->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $user->email }}</p>
                <p class="mt-2 text-sm text-slate-500">
                    Role:
                    <strong>{{ ['student' => 'Siswa', 'counselor' => 'Guru BK', 'system_admin' => 'Pengelola Sistem'][$user->role] ?? $user->role }}</strong>
                    &middot; Status: <strong>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</strong>
                    &middot; Email terverifikasi: <strong>{{ $user->email_verified_at ? 'ya' : 'belum' }}</strong>
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    Wajib ganti password: <strong>{{ $user->must_change_password ? 'ya' : 'tidak' }}</strong>
                </p>
            </div>

            @if ($user->role !== 'system_admin' && $user->user_id !== auth()->user()->user_id)
                <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border px-4 py-2 text-sm font-semibold transition {{ $user->is_active ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100' }}">
                        {{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <h2 class="mt-8 text-lg font-semibold text-slate-900">Audit terbaru</h2>
    <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Hasil</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($auditLogs as $log)
                    <tr>
                        <td class="px-4 py-3 text-slate-600">{{ $log->occurred_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $log->action }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->result }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-6 text-center text-slate-500">Belum ada audit untuk akun ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
