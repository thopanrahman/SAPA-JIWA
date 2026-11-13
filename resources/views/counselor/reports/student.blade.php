@extends('layouts.app')

@section('title', 'Laporan Individu — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('counselor.reports.index', request()->query()) }}" class="text-sm font-medium text-teal-700 hover:underline">
            &larr; Kembali ke laporan
        </a>
        <button type="button" onclick="window.print()"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Cetak / Simpan PDF
        </button>
    </div>

    <article class="mt-4 rounded-xl border border-slate-200 bg-white p-8">
        <header class="border-b border-slate-200 pb-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">SAPA JIWA — MTs Muhammadiyah 1 Samarinda</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Laporan Individu</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $roster->student_name }} &middot; Kelas {{ $roster->schoolClass?->class_name ?? '—' }}
                &middot; NIS {{ $roster->nis }}
            </p>
            <p class="mt-1 text-xs text-slate-500">
                Periode: {{ $filters['from']?->format('d/m/Y') ?? 'awal' }} &ndash; {{ $filters['to']?->format('d/m/Y') ?? 'sekarang' }}
                &middot; Dicetak {{ now()->format('d/m/Y H:i') }}
            </p>
        </header>

        <p class="mt-4 text-sm text-slate-700">
            Total keluhan pada periode ini: <strong>{{ $complaints->count() }}</strong>
            ({{ $complaints->where('is_urgent', true)->count() }} prioritas).
        </p>

        <div class="mt-6 space-y-5">
            @forelse ($complaints as $complaint)
                @php
                    $category = config("sapa.complaint_categories.{$complaint->category}");
                    $feeling = config("sapa.feelings.{$complaint->feeling}");
                @endphp
                <section class="break-inside-avoid border-l-4 pl-4" style="border-left-color: {{ $category['color'] }};">
                    <p class="text-xs text-slate-500">
                        {{ $complaint->created_at?->format('d/m/Y H:i') }}
                        &middot; {{ $category['label'] }}
                        &middot; {{ $feeling['emoji'] }} {{ $feeling['label'] }}
                        @if ($complaint->is_urgent)
                            &middot; <span class="font-semibold text-rose-700">Prioritas</span>
                        @endif
                    </p>
                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $complaint->content }}</p>
                </section>
            @empty
                <p class="text-sm text-slate-500">Tidak ada keluhan pada periode ini.</p>
            @endforelse
        </div>

        <footer class="mt-8 border-t border-slate-200 pt-4 text-xs text-slate-500">
            Dokumen ini memuat data privat siswa. Akses dan ekspor dicatat dalam audit. Jangan dibagikan tanpa prosedur
            yang disetujui sekolah.
        </footer>
    </article>
@endsection
