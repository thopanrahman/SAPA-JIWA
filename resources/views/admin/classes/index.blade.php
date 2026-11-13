@extends('layouts.app')

@section('title', 'Kelola Kelas — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola kelas</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar kelas dan tahun ajaran.</p>
        </div>
        <a href="{{ route('admin.classes.create') }}"
           class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Tambah kelas
        </a>
    </div>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Tahun ajaran</th>
                    <th class="px-4 py-3">Siswa</th>
                    <th class="px-4 py-3">Kode aktivasi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($classes as $class)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $class->class_name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $class->academic_year }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $class->rosters_count }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $class->activation_codes_count }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-medium {{ $class->is_active ? 'bg-teal-50 text-teal-700 ring-1 ring-teal-200' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200' }}">
                                {{ $class->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.classes.edit', $class) }}" class="font-medium text-teal-700 hover:underline">Ubah</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada kelas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $classes->links() }}</div>
@endsection
