@extends('layouts.app')

@section('title', 'Manajemen Pengguna | SAPA JIWA')
@section('topbar_title', 'Manajemen Pengguna')

@section('content')
@php
    $hasFilters = $search !== '' || $role !== '' || $status !== '' || $verified !== '' || $passwordPending;
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Manajemen Pengguna</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Kelola akun Siswa, Guru BK, dan Pengelola Sistem. Setiap perubahan status dicatat pada audit log.
            </p>
        </div>

        <a href="{{ route('admin.users.create') }}"
           class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Buat Akun Guru BK</span>
        </a>
    </div>

    {{-- Tab Ringkas Peran (Filter Cepat) --}}
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $role === '' && ! $hasFilters ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:border-purple-500 dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Semua</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $counts['total'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'student']) }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $role === 'student' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:border-purple-500 dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Siswa</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $counts['student'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'counselor']) }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $role === 'counselor' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:border-purple-500 dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Guru BK</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $counts['counselor'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'system_admin']) }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $role === 'system_admin' ? 'border-[#7138D3] bg-[#EDE5FA] text-[#5B21B6] dark:border-purple-500 dark:bg-purple-950/60 dark:text-purple-200' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Pengelola Sistem</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $counts['system_admin'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['status' => 'inactive']) }}"
           class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border px-3 py-1.5 font-semibold transition {{ $status === 'inactive' ? 'border-rose-400 bg-rose-50 text-rose-800 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-200' : 'border-slate-200 bg-white text-slate-600 hover:border-rose-300 dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-300' }}">
            <span>Nonaktif</span>
            <span class="font-mono text-[11px] tabular-nums">{{ $counts['inactive'] }}</span>
        </a>
    </div>

    {{-- Panel Pencarian & Filter --}}
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end" x-data="submitState" data-idle-label="Terapkan" data-busy-label="Memuat..." @submit="startSubmit">
            <div class="md:col-span-4">
                <label for="q" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Cari Pengguna
                </label>
                <input id="q"
                       type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Nama, email, NIS siswa, atau NIP..."
                       class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100 dark:focus:ring-purple-900/50">
            </div>

            <div class="md:col-span-2">
                <label for="role" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Peran
                </label>
                <select id="role" name="role"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Peran</option>
                    <option value="student" @selected($role === 'student')>Siswa</option>
                    <option value="counselor" @selected($role === 'counselor')>Guru BK</option>
                    <option value="system_admin" @selected($role === 'system_admin')>Pengelola Sistem</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Status Akun
                </label>
                <select id="status" name="status"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="verified" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Verifikasi Email
                </label>
                <select id="verified" name="verified"
                        class="mt-1 block min-h-[40px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-900 focus:border-[#7138D3] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                    <option value="">Semua</option>
                    <option value="verified" @selected($verified === 'verified')>Terverifikasi</option>
                    <option value="unverified" @selected($verified === 'unverified')>Belum Verifikasi</option>
                </select>
            </div>

            <div class="flex items-center gap-2 md:col-span-2">
                <button type="submit"
                        :disabled="submitting"
                        class="min-h-[40px] flex-1 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] disabled:opacity-60">
                    <span x-text="buttonLabel">Terapkan</span>
                </button>

                @if ($hasFilters)
                    <a href="{{ route('admin.users.index') }}"
                       class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#27273A]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Pengguna --}}
    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3 text-xs text-slate-500 dark:border-[#27273A] dark:text-slate-400">
            <span>Menampilkan <strong class="text-slate-900 dark:text-white">{{ $users->total() }}</strong> akun</span>
            @if ($passwordPending)
                <span class="rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                    Filter: Wajib ganti password awal
                </span>
            @endif
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-4 py-3.5">Identitas Sekolah / Kepegawaian</th>
                        <th class="px-4 py-3.5">Peran</th>
                        <th class="px-4 py-3.5">Status &amp; Verifikasi</th>
                        <th class="px-4 py-3.5">Login Terakhir</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($users as $userItem)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ $userItem->name }}</p>
                                <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $userItem->email }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-slate-700 dark:text-slate-300">
                                @if ($userItem->isStudent())
                                    @if ($userItem->roster)
                                        <p class="font-mono text-[11px] font-semibold text-[#7138D3] dark:text-purple-300">
                                            NIS {{ $userItem->roster->nis }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                            Kelas {{ $userItem->roster->schoolClass?->class_name ?? '-' }}
                                            @if ($userItem->roster->schoolClass?->academic_year)
                                                ({{ $userItem->roster->schoolClass->academic_year }})
                                            @endif
                                        </p>
                                    @else
                                        <span class="text-[11px] text-amber-700 dark:text-amber-300">Belum tertaut roster</span>
                                    @endif
                                @elseif ($userItem->isCounselor())
                                    <p class="font-mono text-[11px] text-slate-700 dark:text-slate-200">
                                        NIP: {{ $userItem->nip ?? 'Belum diisi' }}
                                    </p>
                                    @if ($userItem->phone_number)
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $userItem->phone_number }}</p>
                                    @endif
                                @else
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Administrator Teknis</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-md px-2 py-0.5 text-[11px] font-semibold {{ match ($userItem->role) {
                                    'system_admin' => 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200',
                                    'counselor' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                                    default => 'bg-slate-100 text-slate-700 dark:bg-[#27273A] dark:text-slate-200',
                                } }}">
                                    {{ match ($userItem->role) {
                                        'system_admin' => 'Pengelola Sistem',
                                        'counselor' => 'Guru BK',
                                        default => 'Siswa',
                                    } }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($userItem->is_active)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800/50">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800/50">
                                            Nonaktif
                                        </span>
                                    @endif

                                    @if (! $userItem->email_verified_at)
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300">
                                            Belum Verifikasi
                                        </span>
                                    @endif

                                    @if ($userItem->must_change_password)
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300">
                                            Password Awal
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $userItem->last_seen_at ? $userItem->last_seen_at->format('d/m/Y H:i') : 'Belum pernah' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <a href="{{ route('admin.users.show', $userItem) }}"
                                   class="inline-flex min-h-[34px] items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-[#7138D3] transition hover:border-purple-300 hover:bg-purple-50 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-purple-300 dark:hover:bg-[#27273A]">
                                    Detail Akun
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 dark:text-slate-400">
                                <p class="font-semibold text-slate-700 dark:text-slate-200">Tidak ada akun yang cocok dengan filter saat ini.</p>
                                @if ($hasFilters)
                                    <a href="{{ route('admin.users.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                                        Tampilkan semua pengguna
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="divide-y divide-slate-100 md:hidden dark:divide-[#27273A]">
            @forelse ($users as $userItem)
                <div class="space-y-2.5 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $userItem->name }}</p>
                            <p class="truncate font-mono text-xs text-slate-500 dark:text-slate-400">{{ $userItem->email }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $userItem->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">
                            {{ $userItem->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold dark:bg-[#27273A]">
                            {{ match ($userItem->role) { 'system_admin' => 'Pengelola Sistem', 'counselor' => 'Guru BK', default => 'Siswa' } }}
                        </span>
                        @if ($userItem->isStudent() && $userItem->roster)
                            <span class="font-mono text-[11px]">NIS {{ $userItem->roster->nis }} ({{ $userItem->roster->schoolClass?->class_name ?? '-' }})</span>
                        @elseif ($userItem->isCounselor())
                            <span class="font-mono text-[11px]">NIP {{ $userItem->nip ?? 'Belum diisi' }}</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between pt-1 text-xs">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">
                            Login: {{ $userItem->last_seen_at ? $userItem->last_seen_at->format('d/m/Y H:i') : 'Belum pernah' }}
                        </span>
                        <a href="{{ route('admin.users.show', $userItem) }}"
                           class="inline-flex min-h-[38px] items-center rounded-lg bg-[#EDE5FA] px-3 py-1.5 text-xs font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                            Detail Akun
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Tidak ada akun yang cocok dengan filter.
                </div>
            @endforelse
        </div>
    </div>

    @if ($users->hasPages())
        <div>{{ $users->links() }}</div>
    @endif
</div>
@endsection
