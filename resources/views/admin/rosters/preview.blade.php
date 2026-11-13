@extends('layouts.app')

@section('title', 'Pratinjau Impor â€” SAPA JIWA')

@section('content')
    <a href="{{ route('admin.rosters.import') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Unggah berkas lain</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Pratinjau impor</h1>
    <p class="mt-1 text-sm text-slate-500">
        Berkas <strong>{{ $filename }}</strong> &middot; {{ $total }} baris data &middot;
        {{ count($valid) }} valid &middot; {{ count($rowErrors) }} bermasalah.
    </p>

    @if (count($rowErrors) > 0)
        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="text-sm font-semibold text-amber-900">Baris yang dilewati</h2>
            <ul class="mt-2 space-y-1 text-sm text-amber-800">
                @foreach ($rowErrors as $error)
                    <li>Baris {{ $error['row'] }}: {{ $error['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Baris</th>
                    <th class="px-4 py-3">NIS</th>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($valid as $row)
                    <tr>
                        <td class="px-4 py-3 text-slate-500">{{ $row['row'] }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $row['nis'] }}</td>
                        <td class="px-4 py-3 text-slate-900">{{ $row['student_name'] }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $row['class_label'] }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $row['student_status'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Tidak ada baris valid.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex flex-wrap gap-3">
        <form method="POST" action="{{ route('admin.rosters.import.confirm') }}">
            @csrf
            <button type="submit" @disabled(count($valid) === 0)
                    class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                Simpan {{ count($valid) }} baris valid
            </button>
        </form>
        <a href="{{ route('admin.rosters.import') }}"
           class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Batal
        </a>
    </div>
@endsection
