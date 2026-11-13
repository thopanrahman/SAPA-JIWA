@extends('layouts.app')

@section('title', 'Laporan — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Laporan</h1>
            <p class="mt-1 text-sm text-slate-500">Statistik agregat dan laporan individu. Setiap ekspor dicatat di audit.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('counselor.reports.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
               class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
                Ekspor CSV
            </a>
            <a href="{{ route('counselor.reports.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                Ekspor XLSX
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('counselor.reports.index') }}" class="mt-5 flex flex-wrap items-end gap-2">
        <label class="text-xs text-slate-500">
            Dari
            <input type="date" name="from" value="{{ $filters['from']?->toDateString() }}"
                   class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-xs text-slate-500">
            Sampai
            <input type="date" name="to" value="{{ $filters['to']?->toDateString() }}"
                   class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-xs text-slate-500">
            Kelas
            <select name="class_id" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="0">Semua kelas</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->class_id }}" @selected($filters['class_id'] === $class->class_id)>
                        {{ $class->class_name }} ({{ $class->academic_year }})
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-xs text-slate-500">
            Kategori
            <select name="category" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                @foreach ($categories as $key => $category)
                    <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $category['label'] }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Terapkan
        </button>
        <a href="{{ route('counselor.reports.index') }}" class="text-xs text-slate-500 hover:underline">Reset</a>
    </form>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total keluhan (filter)</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Keluhan prioritas</p>
            <p class="mt-2 text-3xl font-bold text-rose-700">{{ $summary['urgent'] }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Per kategori</h2>
            <table class="mt-3 w-full text-sm">
                <tbody>
                    @foreach ($summary['by_category'] as $key => $total)
                        @php($meta = $categories[$key])
                        <tr>
                            <td class="py-1.5">
                                <span class="mr-2 inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $meta['color'] }}"></span>
                                {{ $meta['label'] }}
                            </td>
                            <td class="py-1.5 text-right font-medium text-slate-800">{{ $total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Per perasaan</h2>
            <table class="mt-3 w-full text-sm">
                <tbody>
                    @foreach ($summary['by_feeling'] as $key => $total)
                        @php($meta = $feelings[$key])
                        <tr>
                            <td class="py-1.5">{{ $meta['emoji'] }} {{ $meta['label'] }}</td>
                            <td class="py-1.5 text-right font-medium text-slate-800">{{ $total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Per kelas</h2>
            <table class="mt-3 w-full text-sm">
                <tbody>
                    @forelse ($summary['by_class'] as $label => $total)
                        <tr>
                            <td class="py-1.5">{{ $label }}</td>
                            <td class="py-1.5 text-right font-medium text-slate-800">{{ $total }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-slate-500">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-semibold text-slate-900">Laporan individu</h2>
        <p class="mt-1 text-xs text-slate-500">Pilih siswa untuk melihat laporan keluhannya (dapat dicetak).</p>

        <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($rosters as $roster)
                <a href="{{ route('counselor.reports.student', array_merge(request()->query(), ['studentRoster' => $roster->student_roster_id])) }}"
                   class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                    <span class="text-slate-800">{{ $roster->student_name }}</span>
                    <span class="text-xs text-slate-400">{{ $roster->schoolClass?->class_name }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endsection
