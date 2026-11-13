@extends('layouts.app')

@section('title', 'Detail Siswa: ' . $roster->student_name . ' — SAPA JIWA')

@section('content')
    <a href="{{ route('admin.rosters.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar roster</a>

    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match ($roster->student_status) {
                    'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                    'graduated' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
                    default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
                } }}">
                    Status: {{ match ($roster->student_status) {
                        'active' => 'Aktif',
                        'graduated' => 'Lulus',
                        'inactive' => 'Nonaktif',
                        default => $roster->student_status,
                    } }}
                </span>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $roster->student_name }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    NIS: <span class="font-mono font-semibold text-slate-800">{{ $roster->nis }}</span>
                    <span class="text-xs text-slate-400">(Identitas resmi sekolah, terlindungi)</span>
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.rosters.edit', $roster) }}"
                   class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
                    Edit Data / Pindah Kelas
                </a>
            </div>
        </div>

        <div class="mt-6 grid gap-4 border-t border-slate-100 pt-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-lg bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kelas Saat Ini</p>
                <p class="mt-1 text-base font-bold text-slate-900">{{ $roster->schoolClass?->class_name ?? '—' }}</p>
                <p class="text-xs text-slate-500">Tahun Ajaran {{ $roster->schoolClass?->academic_year ?? '—' }}</p>
            </div>

            <div class="rounded-lg bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Akun SAPA JIWA</p>
                @if ($roster->user)
                    <p class="mt-1 text-base font-bold text-slate-900">{{ $roster->user->name }}</p>
                    <p class="text-xs text-slate-500">{{ $roster->user->email }} &middot; {{ $roster->user->is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}</p>
                @else
                    <p class="mt-1 text-sm font-medium text-slate-600">Belum terhubung akun</p>
                    <p class="text-xs text-slate-400">Siswa belum mendaftar akun</p>
                @endif
            </div>

            <div class="rounded-lg bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu Kelulusan / Retensi</p>
                @if ($roster->graduated_at)
                    <p class="mt-1 text-base font-bold text-slate-900">{{ $roster->graduated_at->format('d/m/Y') }}</p>
                    <p class="text-xs text-slate-500">Status Lulus tercatat</p>
                @else
                    <p class="mt-1 text-sm font-medium text-slate-600">—</p>
                    <p class="text-xs text-slate-400">Belum berstatus lulus</p>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Riwayat Perpindahan Kelas</h2>
                <p class="text-xs text-slate-500">Rekam jejak perpindahan kelas siswa yang tercatat di database.</p>
            </div>
        </div>

        <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Tahun Ajaran</th>
                        <th class="px-4 py-3">Tanggal Mulai</th>
                        <th class="px-4 py-3">Tanggal Selesai</th>
                        <th class="px-4 py-3">Sumber Mutasi</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roster->classHistories as $history)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                {{ $history->schoolClass?->class_name ?? 'Kelas #' . $history->class_id }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $history->schoolClass?->academic_year ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $history->started_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                @if ($history->ended_at)
                                    {{ $history->ended_at->format('d/m/Y H:i') }}
                                @else
                                    <span class="font-medium text-emerald-700">Sekarang (Aktif)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                    {{ match ($history->source) {
                                        'manual-transfer' => 'Pindah Kelas Manual',
                                        'impor-roster' => 'Impor Roster',
                                        'input-manual' => 'Input Manual',
                                        default => $history->source ?? 'Sistem',
                                    } }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($history->ended_at === null)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                        Kelas Aktif
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-500">
                                        Riwayat
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat kelas yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
