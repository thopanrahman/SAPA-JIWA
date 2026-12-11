@extends('layouts.dashboard')

@section('title', 'Detail Keluhan — SAPA JIWA')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    {{-- Konfirmasi hanya muncul dari flash setelah cerita benar-benar tersimpan. --}}
    @if (session('complaint_created'))
        <div class="rounded-3xl border border-purple-200 bg-purple-50/90 p-5 shadow-xs sm:p-6 dark:border-purple-800/60 dark:bg-purple-950/40"
             role="status"
             aria-live="polite">
            <div class="flex items-start gap-3.5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-purple-600 text-white shadow-sm shadow-purple-600/30" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-purple-950 sm:text-lg dark:text-purple-100">
                        Cerita kamu sudah tersimpan.
                    </h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-purple-900/90 dark:text-purple-200/85">
                        Terima kasih sudah berani menceritakan ini. Tidak ada perasaan yang salah, dan kamu tidak perlu menghakimi dirimu sendiri. Kamu bisa kembali ke ruang ini kapan saja.
                    </p>
                    <p class="mt-2.5 text-xs font-semibold leading-relaxed text-purple-800 dark:text-purple-300">
                        Di aplikasi ini, cerita tersebut hanya bisa dibuka dari akunmu.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- Tombol Kembali --}}
    <div>
        <a href="{{ route('student.complaints.index') }}" 
           class="inline-flex items-center gap-2 text-sm font-bold text-purple-600 transition-colors hover:text-purple-800 dark:text-purple-400 dark:hover:text-purple-300">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Keluhan Saya</span>
        </a>
    </div>

    @php
        $feeling = config('sapa.feelings')[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
        $category = config('sapa.complaint_categories')[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#8B5CF6'];
        $catClass = array_key_exists($complaint->category, config('sapa.complaint_categories', [])) ? 'sapa-cat-' . $complaint->category : 'sapa-cat-default';
    @endphp

    <article class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <span class="rounded-full px-3 py-1 font-bold ring-1 {{ $catClass }} sapa-cat-badge">
                {{ $category['label'] }}
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-3 py-1 font-semibold text-purple-700 dark:bg-purple-950/40 dark:text-purple-300">
                <span>{{ $feeling['emoji'] }}</span>
                <span>{{ $feeling['label'] }}</span>
            </span>

            @if ($complaint->is_urgent)
                <span class="rounded-full bg-rose-50 px-3 py-1 font-bold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-900/60">
                    Prioritas
                </span>
            @endif

            @if ($hiddenByMe)
                <span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    Disembunyikan dari tampilan Anda
                </span>
            @endif

            <span class="ml-auto text-xs text-slate-400 dark:text-slate-500">
                {{ $complaint->created_at?->format('d/m/Y H:i') }}
            </span>
        </div>

        <div class="mt-6 rounded-2xl bg-[#FAF9FC] p-5 sm:p-6 dark:bg-[#161622]">
            <p class="whitespace-pre-line text-sm sm:text-base leading-relaxed text-slate-800 dark:text-slate-100">
                {{ $complaint->content }}
            </p>
        </div>

        <div class="mt-6 border-t border-slate-100 pt-6 dark:border-slate-800">
            <form method="POST" action="{{ route('student.complaints.toggle-visibility', $complaint) }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-2xl border border-purple-200 bg-white px-5 py-2.5 text-sm font-bold text-purple-700 shadow-2xs transition-all hover:bg-purple-50 hover:-translate-y-0.5 dark:border-purple-900/60 dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-purple-950/40">
                    {{ $hiddenByMe ? 'Tampilkan kembali keluhan ini' : 'Sembunyikan dari tampilan saya' }}
                </button>
            </form>
            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                Menyembunyikan hanya mengubah tampilan di akun Anda. Cerita tetap tersimpan di ruang pribadimu.
            </p>
        </div>
    </article>

</div>
@endsection
