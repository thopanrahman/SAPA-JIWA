@extends('layouts.bk-dashboard')

@section('title', 'Laporan Individu — SAPA JIWA')
@section('header_title', 'Laporan Individu')
@section('header_subtitle', 'Riwayat keluhan siswa pada periode terpilih. Setiap pembukaan laporan dicatat di audit.')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('counselor.reports.index', request()->query()) }}" class="text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            &larr; Kembali ke aktivitas
        </a>
        <button type="button" data-print-page
                class="rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#1C1C2A] dark:text-purple-300">
            Cetak / Simpan PDF
        </button>
    </div>

    <article class="mt-4 rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
        <header class="border-b border-slate-200 pb-4 dark:border-slate-800">
            <p class="text-xs font-semibold uppercase tracking-widest text-[#7C3AED] dark:text-purple-300">SAPA JIWA — MTs Muhammadiyah 1 Samarinda</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900 dark:text-white font-heading">Laporan Individu</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                {{ $roster->student_name }} &middot; Kelas {{ $roster->schoolClass?->class_name ?? '—' }}
                &middot; NIS {{ $roster->nis }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Periode: {{ $filters['from']?->format('d/m/Y') ?? 'awal' }} &ndash; {{ $filters['to']?->format('d/m/Y') ?? 'sekarang' }}
                &middot; Dicetak {{ now()->format('d/m/Y H:i') }}
            </p>
        </header>

        <p class="mt-4 text-sm text-slate-700 dark:text-slate-200">
            Total keluhan pada periode ini: <strong>{{ $complaints->count() }}</strong>
            ({{ $complaints->where('is_urgent', true)->count() }} prioritas).
        </p>

        <div class="mt-6 space-y-5">
            @forelse ($complaints as $complaint)
                @php
                    $category = config("sapa.complaint_categories.{$complaint->category}", ['label' => $complaint->category, 'color' => '#7C3AED']);
                    $catClass = array_key_exists($complaint->category, config('sapa.complaint_categories', [])) ? 'sapa-cat-' . $complaint->category : 'sapa-cat-default';
                    $feeling = config("sapa.feelings.{$complaint->feeling}");
                @endphp
                <section class="break-inside-avoid border-l-4 pl-4 {{ $catClass }} sapa-cat-border-l">
                    <p class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
                        <span>&middot;</span>
                        <span>{{ $category['label'] }}</span>
                        <span>&middot;</span>
                        <span class="inline-flex items-center gap-1">
                            <img src="{{ asset('assets/emotions/emotion-'.$complaint->feeling.'.png') }}" alt="" aria-hidden="true" class="h-4 w-4 object-contain">
                            <span>{{ $feeling['label'] }}</span>
                        </span>
                        @if ($complaint->is_urgent)
                            <span>&middot;</span>
                            <span class="font-semibold text-rose-600 dark:text-rose-400">Prioritas</span>
                        @endif
                    </p>
                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-800 dark:text-slate-100">{{ $complaint->content }}</p>
                </section>
            @empty
                <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada keluhan pada periode ini.</p>
            @endforelse
        </div>

        <footer class="mt-8 border-t border-slate-200 pt-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
            Dokumen ini memuat data privat siswa. Akses dan ekspor dicatat dalam audit. Jangan dibagikan tanpa prosedur
            yang disetujui sekolah.
        </footer>
    </article>
@endsection
