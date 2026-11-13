@extends('layouts.app')

@section('title', 'Daftar Siswa — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Daftar siswa</h1>
    <p class="mt-1 text-sm text-slate-500">Data roster resmi sekolah.</p>

    <form method="GET" action="{{ route('counselor.students.index') }}" class="mt-5 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari NIS atau nama"
               class="w-full max-w-sm rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Cari
        </button>
    </form>

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">NIS</th>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rosters as $roster)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $roster->nis }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $roster->student_name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $roster->schoolClass?->class_name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $roster->student_status }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('counselor.students.show', $roster) }}" class="font-medium text-teal-700 hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Tidak ada siswa yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $rosters->links() }}
    </div>
@endsection
