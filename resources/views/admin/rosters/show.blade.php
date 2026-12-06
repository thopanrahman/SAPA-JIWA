@extends('layouts.app')

@section('title', 'Detail Roster: ' . $roster->student_name . ' | SAPA JIWA')
@section('topbar_title', 'Detail Data Siswa')

@php
    use App\Services\AuditPresenter;

    $linkedUser = $roster->user;
    $statusMismatch = $linkedUser && (
        ($roster->student_status === 'active' && ! $linkedUser->is_active) ||
        ($roster->student_status !== 'active' && $linkedUser->is_active)
    );
@endphp

@section('content')
<div class="space-y-6">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('admin.rosters.index') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Roster Siswa</a>
        <span aria-hidden="true">/</span>
        <span class="truncate font-semibold text-slate-800 dark:text-slate-200">{{ $roster->student_name }}</span>
    </nav>

    {{-- Identitas Utama Roster --}}
    <section class="rounded-xl border border-slate-200/80 bg-white p-6 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-heading text-2xl font-bold text-slate-900 dark:text-white">{{ $roster->student_name }}</h1>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match ($roster->student_status) {
                        'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300',
                        'graduated' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/60 dark:text-sky-300',
                        default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-300',
                    } }}">
                        Status: {{ match ($roster->student_status) { 'active' => 'Aktif', 'graduated' => 'Lulus', default => 'Nonaktif' } }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    NIS Resmi: <strong class="font-mono text-[#7138D3] dark:text-purple-300">{{ $roster->nis }}</strong> (terkunci) |
                    ID Roster: <span class="font-mono">#{{ $roster->student_roster_id }}</span>
                </p>
            </div>

            <a href="{{ route('admin.rosters.edit', $roster) }}"
               class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6]">
                Koreksi Nama / Pindah Kelas
            </a>
        </div>

        @if ($statusMismatch)
            <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-200" role="status">
                <strong>Ketidaksesuaian terdeteksi:</strong> status roster ({{ $roster->student_status }}) tidak sinkron dengan status akun SAPA JIWA ({{ $linkedUser->is_active ? 'Aktif' : 'Nonaktif' }}).
                <a href="{{ route('admin.users.show', $linkedUser) }}" class="ml-1 font-semibold underline">Periksa Detail Akun</a>
            </div>
        @endif

        <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3 dark:border-[#27273A]">
            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelas Saat Ini</span>
                @if ($roster->schoolClass)
                    <a href="{{ route('admin.classes.show', $roster->schoolClass) }}"
                       class="font-heading mt-1 block text-lg font-bold text-slate-900 hover:text-[#7138D3] hover:underline dark:text-white dark:hover:text-purple-300">
                        {{ $roster->schoolClass->class_name }}
                    </a>
                    <p class="font-mono text-xs text-slate-500 dark:text-slate-400">Tahun Ajaran {{ $roster->schoolClass->academic_year }}</p>
                @else
                    <p class="mt-1 text-sm text-slate-500">-</p>
                @endif
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kesesuaian Akun SAPA JIWA</span>
                @if ($linkedUser)
                    <p class="mt-1 truncate text-sm font-bold text-slate-900 dark:text-white">{{ $linkedUser->email }}</p>
                    <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                        Status Akun: <strong class="{{ $linkedUser->is_active ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">{{ $linkedUser->is_active ? 'Aktif' : 'Nonaktif' }}</strong> |
                        Email: <strong>{{ $linkedUser->email_verified_at ? 'Terverifikasi' : 'Belum' }}</strong>
                    </p>
                    <a href="{{ route('admin.users.show', $linkedUser) }}"
                       class="mt-2 inline-block text-xs font-semibold text-[#7138D3] hover:underline dark:text-purple-300">
                        Buka Detail Akun (#{{ $linkedUser->user_id }})
                    </a>
                @else
                    <p class="mt-1 text-sm font-semibold text-slate-700 dark:text-slate-300">Belum Terhubung Akun</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Siswa dapat aktivasi menggunakan NIS dan kode aktivasi kelas dari Guru BK.</p>
                @endif
            </div>

            <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-4 dark:border-[#27273A] dark:bg-[#14121F]">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelulusan &amp; Retensi</span>
                @if ($roster->graduated_at)
                    <p class="font-heading mt-1 text-sm font-bold text-sky-700 dark:text-sky-300">
                        Lulus: {{ $roster->graduated_at->format('d/m/Y') }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                        Batas retensi ({{ config('sapa.retention.years_after_graduation', 1) }} tahun):
                        <span class="font-mono">{{ $roster->graduated_at->copy()->addYears((int) config('sapa.retention.years_after_graduation', 1))->format('d/m/Y') }}</span>.
                    </p>
                @else
                    <p class="mt-1 text-sm font-semibold text-slate-700 dark:text-slate-300">Belum Berstatus Lulus</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Data induk sekolah terpisah dari penghapusan akun konseling.</p>
                @endif
            </div>
        </div>
    </section>

    {{-- Riwayat Perpindahan Kelas --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
            <div>
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Riwayat Perpindahan Kelas</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Riwayat mutasi kelas tercatat permanen tanpa menghapus riwayat konseling siswa.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-[#27273A]">
                <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#14121F]/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Kelas</th>
                        <th class="px-4 py-3">Tahun Ajaran</th>
                        <th class="px-4 py-3">Mulai</th>
                        <th class="px-4 py-3">Berakhir</th>
                        <th class="px-4 py-3">Sumber</th>
                        <th class="px-5 py-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#27273A]">
                    @forelse ($roster->classHistories as $history)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#252538]/60">
                            <td class="px-5 py-3 font-heading font-bold text-slate-900 dark:text-white">
                                {{ $history->schoolClass?->class_name ?? 'Kelas #' . $history->class_id }}
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-600 dark:text-slate-300">
                                {{ $history->schoolClass?->academic_year ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                {{ $history->started_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $history->ended_at?->format('d/m/Y H:i') ?? 'Saat Ini' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700 dark:bg-[#27273A] dark:text-slate-200">
                                    {{ match ($history->source) {
                                        'input-manual' => 'Input Manual',
                                        'impor', 'import' => 'Impor Berkas',
                                        'manual-transfer', 'mutasi' => 'Mutasi Manual',
                                        default => $history->source ?? 'Sistem',
                                    } }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if ($history->ended_at === null)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        Aktif
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] text-slate-600 dark:bg-[#27273A] dark:text-slate-300">
                                        Riwayat Lampau
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Belum ada catatan riwayat kelas untuk siswa ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Riwayat Audit Roster Ini --}}
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-[#27273A]">
            <div>
                <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Riwayat Audit Data Roster</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Perubahan nama, status, dan perpindahan kelas yang tercatat di audit log.</p>
            </div>
            <a href="{{ route('admin.audit.index', ['category' => 'roster', 'q' => (string) $roster->student_roster_id]) }}"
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
                        <th class="px-4 py-3">Perubahan Sebelum -> Sesudah</th>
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
                                <p class="font-semibold text-slate-900 dark:text-white">{{ AuditPresenter::actionLabel($log->action) }}</p>
                                <p class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $log->action }}</p>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">
                                Belum ada catatan audit untuk data roster ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
