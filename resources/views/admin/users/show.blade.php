@extends('layouts.app')

@section('title', 'Detail Akun: ' . $user->name . ' — SAPA JIWA')
@section('topbar_title', 'Detail Akun Pengguna')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Manajemen Akun</span>
        </a>
    </div>

    {{-- Kartu Detail Akun --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300 font-heading font-extrabold text-xl shadow-xs">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                        {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ $user->email }}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match ($user->role) {
                            'system_admin' => 'bg-purple-50 text-[#7C3AED] ring-1 ring-purple-200 dark:bg-purple-950/50 dark:text-purple-300',
                            'counselor' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300',
                            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                        } }}">
                            Peran: {{ match ($user->role) {
                                'system_admin' => 'Pengelola Sistem',
                                'counselor' => 'Guru BK',
                                default => 'Siswa',
                            } }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $user->is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Tombol Tindakan Aktif / Nonaktif --}}
            @if ($user->role !== 'system_admin' && $user->user_id !== auth()->user()->user_id)
                <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl border px-4 py-2 text-xs font-semibold transition {{ $user->is_active ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300' }}">
                        {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                    </button>
                </form>
            @endif
        </div>

        {{-- Parameter Akun --}}
        <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-6 sm:grid-cols-3 dark:border-[#27273A]">
            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#252538]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Verifikasi Email</span>
                <p class="mt-1 font-heading text-sm font-bold text-slate-900 dark:text-white">
                    {{ $user->email_verified_at ? 'Terverifikasi (' . $user->email_verified_at->format('d/m/Y') . ')' : 'Belum Terverifikasi' }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#252538]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Wajib Ganti Password</span>
                <p class="mt-1 font-heading text-sm font-bold text-slate-900 dark:text-white">
                    {{ $user->must_change_password ? 'Ya (Password Awal)' : 'Tidak (Sudah Diperbarui)' }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 dark:border-[#27273A] dark:bg-[#252538]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Terdaftar Pada</span>
                <p class="mt-1 font-heading text-sm font-bold text-slate-900 dark:text-white">
                    {{ $user->created_at ? $user->created_at->format('d/m/Y H:i') : '-' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Audit Log Terkait Akun Ini --}}
    <div class="space-y-3">
        <h2 class="font-heading text-lg font-bold tracking-tight text-slate-900 dark:text-white">
            Catatan Audit Terbaru Akun Ini
        </h2>
        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        <th class="px-5 py-3.5 text-right">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($auditLogs as $log)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                            <td class="px-5 py-3.5 font-mono text-slate-500 dark:text-slate-400">
                                {{ $log->occurred_at ? $log->occurred_at->format('d/m/Y H:i:s') : '-' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-[#7C3AED] dark:text-purple-300 font-semibold">
                                {{ $log->action }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $log->result }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-slate-400">
                                Belum ada riwayat audit yang tercatat untuk akun ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection