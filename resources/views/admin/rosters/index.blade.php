@extends('layouts.app')

@section('title', 'Roster Siswa — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Roster siswa</h1>
            <p class="mt-1 text-sm text-slate-500">Data induk resmi sekolah MTs Muhammadiyah 1 Samarinda.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.rosters.import') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                Impor CSV/XLSX
            </a>
            <a href="{{ route('admin.rosters.create') }}"
               class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
                Tambah siswa
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.rosters.index') }}" class="mt-5 flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari NIS atau nama siswa"
               class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        
        <select name="class_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm">
            <option value="0">Semua kelas</option>
            @foreach ($classes as $class)
                <option value="{{ $class->class_id }}" @selected($classId === $class->class_id)>
                    {{ $class->class_name }} ({{ $class->academic_year }})
                </option>
            @endforeach
        </select>

        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm">
            <option value="">Semua status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            <option value="graduated" @selected($status === 'graduated')>Lulus</option>
        </select>

        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Filter
        </button>
        @if ($search !== '' || $classId > 0 || $status !== '')
            <a href="{{ route('admin.rosters.index') }}" class="text-xs text-slate-500 hover:underline">Reset</a>
        @endif
    </form>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">NIS</th>
                    <th class="px-4 py-3">Nama Lengkap</th>
                    <th class="px-4 py-3">Kelas & Tahun Ajaran</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Akun SAPA JIWA</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rosters as $roster)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $roster->nis }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            <a href="{{ route('admin.rosters.show', $roster) }}" class="hover:text-teal-700 hover:underline">
                                {{ $roster->student_name }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $roster->schoolClass?->class_name ?? '—' }}
                            <span class="text-xs text-slate-400">({{ $roster->schoolClass?->academic_year ?? '—' }})</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ match ($roster->student_status) {
                                'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                'graduated' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
                                default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
                            } }}">
                                {{ match ($roster->student_status) {
                                    'active' => 'Aktif',
                                    'graduated' => 'Lulus',
                                    'inactive' => 'Nonaktif',
                                    default => $roster->student_status,
                                } }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($roster->user_id)
                                <span class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2 py-0.5 text-xs font-medium text-teal-700 ring-1 ring-teal-200">
                                    <span class="h-1.5 w-1.5 rounded-full bg-teal-600"></span>
                                    Terhubung
                                </span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">
                                    Belum
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-3 text-xs">
                                <a href="{{ route('admin.rosters.show', $roster) }}" class="font-medium text-teal-700 hover:underline">
                                    Detail
                                </a>
                                <span class="text-slate-300">&middot;</span>
                                <a href="{{ route('admin.rosters.edit', $roster) }}" class="font-medium text-slate-600 hover:text-slate-900 hover:underline">
                                    Edit / Pindah
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Tidak ada data roster siswa yang sesuai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $rosters->links() }}</div>
@endsection
