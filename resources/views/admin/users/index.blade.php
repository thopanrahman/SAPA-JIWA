@extends('layouts.app')

@section('title', 'Manajemen Akun — SAPA JIWA')
@section('topbar_title', 'Manajemen Akun Pengguna')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">Manajemen Akun Pengguna</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Daftar seluruh akun pengguna SAPA JIWA (Siswa, Guru BK, dan Pengelola Sistem).</p>
        </div>
        <div>
            <a href="{{ route('admin.users.create') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
                <span>Buat Akun Guru BK</span>
            </a>
        </div>
    </div>

    {{-- Pencarian Akun --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-4 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <div class="relative flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="search" name="q" value="{{ $search }}"
                       placeholder="Cari berdasarkan nama atau alamat email..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-9 pr-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100 dark:focus:ring-purple-900/50">
            </div>
            <button type="submit"
                    class="rounded-xl bg-[#7C3AED] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#6D28D9]">
                Cari Akun
            </button>
            @if ($search !== '')
                <a href="{{ route('admin.users.index') }}"
                   class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-400">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Tabel Akun Pengguna --}}
    <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                <thead class="bg-purple-50/50 text-left font-semibold uppercase tracking-wider text-slate-500 dark:bg-purple-950/20 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Nama Pengguna</th>
                        <th class="px-5 py-3.5">Alamat Email</th>
                        <th class="px-5 py-3.5">Peran (Role)</th>
                        <th class="px-5 py-3.5">Status Akun</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($users as $userItem)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-[#252538] transition">
                            <td class="px-5 py-3.5 font-medium text-slate-900 dark:text-white flex items-center gap-2.5">
                                <div class="flex h-7 w-7 items-center justify-center rounded-full bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300 font-bold text-xs">
                                    {{ strtoupper(substr($userItem->name, 0, 1)) }}
                                </div>
                                <span>{{ $userItem->name }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                {{ $userItem->email }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ match ($userItem->role) {
                                    'system_admin' => 'bg-purple-50 text-[#7C3AED] ring-1 ring-purple-200 dark:bg-purple-950/50 dark:text-purple-300',
                                    'counselor' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300',
                                    default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                } }}">
                                    {{ match ($userItem->role) {
                                        'system_admin' => 'Pengelola Sistem',
                                        'counselor' => 'Guru BK',
                                        default => 'Siswa',
                                    } }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($userItem->is_active)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.users.show', $userItem) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-purple-200 bg-white px-3 py-1 text-xs font-semibold text-[#7C3AED] hover:bg-purple-50 dark:border-purple-800/40 dark:bg-[#1C1C2A] dark:text-purple-300">
                                    Detail Akun &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">
                                Tidak ada akun yang cocok dengan kata kunci pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile View --}}
        <div class="md:hidden divide-y divide-slate-100 dark:divide-[#27273A]">
            @forelse ($users as $userItem)
                <div class="p-4 space-y-2">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900 dark:text-white">{{ $userItem->name }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $userItem->email }}</p>
                        </div>
                        <span class="text-[10px] font-semibold rounded-full px-2 py-0.5 {{ $userItem->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $userItem->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs pt-1">
                        <span class="text-slate-500">
                            Peran: <strong>{{ match ($userItem->role) { 'system_admin' => 'Pengelola', 'counselor' => 'Guru BK', default => 'Siswa' } }}</strong>
                        </span>
                        <a href="{{ route('admin.users.show', $userItem) }}" class="text-xs font-semibold text-[#7C3AED]">
                            Detail &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    Tidak ada akun ditemukan.
                </div>
            @endforelse
        </div>
    </div>

    @if ($users->hasPages())
        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection