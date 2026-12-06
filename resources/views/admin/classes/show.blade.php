@extends('layouts.app')

@section('title', 'Detail Kelas ' . $class->class_name . ' | SAPA JIWA')
@section('topbar_title', 'Detail Kelas')

@php
    use App\Services\AuditPresenter;
@endphp

@section('content')
<div class="space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.classes.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Manajemen Kelas</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $class->class_name }} ({{ $class->academic_year }})</span>
    </nav>

    {{-- Header Detail Kelas --}}
    <section class="rounded-xl border border-slate-200/80 bg-white p-6 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-heading text-2xl font-bold text-slate-900 dark:text-white">
                        Kelas {{ $class->class_name }}
                    </h1>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $class->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300' }}">
                        {{ $class->is_active ? 'Kelas Aktif' : 'Kelas Nonaktif' }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Tahun Ajaran <span class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ $class->academic_year }}</span> |
                    ID Kelas <span class="font-mono">#{{ $class->class_id }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.rosters.create') }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-purple-300 hover:text-[#7138D3] dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-200">
                    Tambah Siswa ke Roster
                </a>
                <a href="{{ route('admin.classes.edit', $class) }}"
                   class="inline-flex min-h-[40px] items-center rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6]">
                    Ubah Data Kelas
                </a>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-4 dark:border-[#27273A]">
            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Siswa di Roster</span>
                <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $stats['total_rosters'] }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $stats['active_rosters'] }} berstatus aktif</span>
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Sudah Aktivasi Akun</span>
                <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ $stats['linked_accounts'] }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Tertaut ke akun SAPA JIWA</span>
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Aktif Belum Aktivasi</span>
                <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ $stats['unlinked_active'] }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Belum mendaftar akun</span>
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3.5 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">Kode Aktivasi Kelas</span>
                <p class="font-heading mt-1 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $stats['activation_codes'] }}</p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Dikelola oleh Guru BK</span>
            </div>
        </div>
    </section>

    {{-- Daftar Siswa dalam Kelas --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-[#27273A]">
            <div>
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Daftar Siswa dalam Kelas</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Data induk siswa yang terdaftar pada kelas ini.</p>
            </div>

            <form method="GET" action="{{ route('admin.classes.show', $class) }}" class="flex items-center gap-2">
                <input type="search"
                       name="q"
                       value="{{ $search }}"
                       placeholder="Cari NIS atau nama siswa..."
                       class="min-h-[38px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-[#7138D3] focus:bg-white focus:outline-none sm:w-60 dark:border-[#2D2D3F] dark:bg-[#14121F] dark:text-slate-100">
                <button type="submit" class="min-h-[38px] rounded-xl bg-[#7138D3] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#5B21B6]">
                    Cari
                </button>
                @if ($search !== '')
                    <a href="{{ route('admin.classes.show', $class) }}" class="min-h-[38px] inline-flex items-center rounded-xl border border-slate-200 px-3 py-1.5 text-xs text-slate-600 dark:border-[#2D2D3F] dark:text-slate-300">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">NIS</th>
                        <th class="px-4 py-3">Nama Resmi Siswa</th>
                        <th class="px-4 py-3">Status Roster</th>
                        <th class="px-4 py-3">Status Akun SAPA JIWA</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($rosters as $roster)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-[#7138D3] dark:text-purple-300">
                                {{ $roster->nis }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                                {{ $roster->student_name }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ match ($roster->student_status) {
                                    'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
                                    'graduated' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                                    default => 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300',
                                } }}">
                                    {{ match ($roster->student_status) { 'active' => 'Aktif', 'graduated' => 'Lulus', default => 'Nonaktif' } }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($roster->user)
                                    <a href="{{ route('admin.users.show', $roster->user) }}" class="font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                                        Terhubung ({{ $roster->user->is_active ? 'Aktif' : 'Nonaktif' }})
                                    </a>
                                @else
                                    <span class="text-slate-500 dark:text-slate-400">Belum ada akun</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right space-x-1.5">
                                <a href="{{ route('admin.rosters.show', $roster) }}"
                                   class="inline-flex min-h-[32px] items-center rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-[#7138D3] hover:bg-purple-50 dark:border-[#2D2D3F] dark:text-purple-300">
                                    Detail
                                </a>
                                <a href="{{ route('admin.rosters.edit', $roster) }}"
                                   class="inline-flex min-h-[32px] items-center rounded-lg bg-[#EDE5FA] px-2.5 py-1 text-xs font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                                    Koreksi / Pindah
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500 dark:text-slate-400">
                                Belum ada siswa terdaftar pada kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rosters->hasPages())
            <div class="border-t border-slate-100 px-5 py-3 dark:border-[#27273A]">
                {{ $rosters->links() }}
            </div>
        @endif
    </section>

    {{-- Riwayat Perubahan Data Kelas (Audit Log) --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
            <div>
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Riwayat Perubahan Data Kelas</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Catatan audit log khusus kelas ini.</p>
            </div>
            <a href="{{ route('admin.audit.index', ['category' => 'class', 'q' => (string) $class->class_id]) }}"
               class="text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                Buka di Audit Log
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-4 py-3">Pelaku</th>
                        <th class="px-4 py-3">Tindakan</th>
                        <th class="px-4 py-3">Perubahan</th>
                        <th class="px-5 py-3 text-right">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($auditLogs as $log)
                        @php $diffs = AuditPresenter::extractDiff($log->metadata); @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $log->occurred_at?->format('d/m/Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-200">
                                {{ $log->actor?->name ?? 'Sistem Otomatis' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ AuditPresenter::actionLabel($log->action) }}</span>
                                <span class="block font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $log->action }}</span>
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-600 dark:text-slate-300">
                                @if ($diffs !== [])
                                    @foreach ($diffs as $diff)
                                        <div>{{ $diff['field'] }}: <span class="text-slate-500">{{ $diff['before'] }}</span> -> <strong class="text-slate-900 dark:text-white">{{ $diff['after'] }}</strong></div>
                                    @endforeach
                                @elseif (! empty($log->metadata))
                                    <code class="font-mono text-[11px]">{{ json_encode($log->metadata) }}</code>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    {{ $log->result ?? 'success' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Belum ada catatan audit perubahan untuk kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
