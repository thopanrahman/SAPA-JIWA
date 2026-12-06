@extends('layouts.dashboard')

@section('title', 'Keluhan Saya — SAPA JIWA')

@section('content')
<div class="space-y-6">

    {{-- Header Halaman Keluhan Saya --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Keluhan Saya
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Riwayat keluhan pribadi Anda. Keluhan yang sudah dikirim tidak dapat diubah atau dihapus.
            </p>
        </div>
        
        {{-- Tombol Tulis Keluhan (Warna Ungu) --}}
        <div>
            <a href="{{ route('student.complaints.create') }}"
               class="inline-flex items-center gap-2 rounded-2xl bg-purple-600 px-5 py-3 text-sm font-bold text-white shadow-md shadow-purple-600/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-purple-700 focus:outline-none focus:ring-4 focus:ring-purple-500/20">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tulis Keluhan</span>
            </a>
        </div>
    </div>

    {{-- Daftar Kartu Keluhan --}}
    <div class="space-y-4">
        @forelse ($complaints as $complaint)
            @php
                $feeling = config('sapa.feelings')[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
                $category = config('sapa.complaint_categories')[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#8B5CF6'];
                $catClass = array_key_exists($complaint->category, config('sapa.complaint_categories', [])) ? 'sapa-cat-' . $complaint->category : 'sapa-cat-default';
                $hidden = $complaint->hidden_by_me > 0;
            @endphp

            <article class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs transition-all duration-200 hover:shadow-md dark:border-slate-800 dark:bg-[#1C1C2A] {{ $hidden ? 'opacity-65' : '' }}">
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    {{-- Badge Kategori --}}
                    <span class="rounded-full px-3 py-1 font-bold ring-1 {{ $catClass }} sapa-cat-badge">
                        {{ $category['label'] }}
                    </span>

                    {{-- Badge Perasaan --}}
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-3 py-1 font-semibold text-purple-700 dark:bg-purple-950/40 dark:text-purple-300">
                        <span>{{ $feeling['emoji'] }}</span>
                        <span>{{ $feeling['label'] }}</span>
                    </span>

                    {{-- Badge Prioritas --}}
                    @if ($complaint->is_urgent)
                        <span class="rounded-full bg-rose-50 px-3 py-1 font-bold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-900/60">
                            Prioritas
                        </span>
                    @endif

                    {{-- Badge Disembunyikan --}}
                    @if ($hidden)
                        <span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            Disembunyikan
                        </span>
                    @endif

                    <span class="ml-auto text-xs text-slate-400 dark:text-slate-500">
                        {{ $complaint->created_at?->format('d/m/Y H:i') }}
                    </span>
                </div>

                {{-- Cuplikan Isi Keluhan --}}
                <p class="mt-4 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-200">
                    {{ $complaint->content }}
                </p>

                {{-- Baris Aksi Bawah --}}
                <div class="mt-5 flex items-center gap-5 border-t border-slate-100 pt-4 text-sm dark:border-slate-800/80">
                    <a href="{{ route('student.complaints.show', $complaint) }}" 
                       class="font-bold text-purple-600 transition-colors hover:text-purple-800 dark:text-purple-400 dark:hover:text-purple-300">
                        Lihat detail
                    </a>

                    <form method="POST" action="{{ route('student.complaints.toggle-visibility', $complaint) }}">
                        @csrf
                        <button type="submit" class="font-medium text-slate-500 transition-colors hover:text-purple-700 dark:text-slate-400 dark:hover:text-purple-300">
                            {{ $hidden ? 'Tampilkan kembali' : 'Sembunyikan' }}
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-purple-200/80 bg-white p-10 text-center shadow-xs dark:border-purple-900/40 dark:bg-[#1C1C2A]">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-purple-50 text-purple-600 dark:bg-purple-950/60 dark:text-purple-300">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                </div>
                <h3 class="mt-4 font-heading text-lg font-bold text-slate-900 dark:text-white">Belum Ada Keluhan</h3>
                <p class="mt-2 text-sm text-slate-500 max-w-md mx-auto dark:text-slate-400">
                    Kamu belum menuliskan keluhan. Tak apa jika hari ini terasa berat, kamu selalu punya ruang untuk bercerita di sini.
                </p>
                <div class="mt-6">
                    <a href="{{ route('student.complaints.create') }}" 
                       class="inline-flex items-center gap-2 rounded-2xl bg-purple-600 px-6 py-3 text-sm font-bold text-white shadow-md shadow-purple-600/25 transition-all hover:bg-purple-700">
                        <span>Tulis Keluhan Pertama</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if ($complaints->hasPages())
        <div class="mt-6">
            {{ $complaints->links() }}
        </div>
    @endif

</div>
@endsection
