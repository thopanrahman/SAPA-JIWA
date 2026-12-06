@extends('layouts.bk-dashboard')

@section('title', 'Detail Keluhan Siswa — SAPA JIWA')
@section('header_title', 'Detail Keluhan')
@section('header_subtitle', 'Baca keluhan siswa dengan tenang. Isi keluhan tidak dapat diubah atau dihapus.')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('counselor.complaints.index') }}" class="text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">&larr; Kembali ke daftar keluhan</a>
        <a href="{{ route('counselor.urgent.index') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-900/50 dark:bg-transparent dark:text-rose-300 dark:hover:bg-rose-950/30">
            Pesan Mendesak
        </a>
    </div>

    @php
        $feeling = $feelings[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
        $category = $categories[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#64748B'];
        $catClass = array_key_exists($complaint->category, $categories) ? 'sapa-cat-' . $complaint->category : 'sapa-cat-default';
        $roster = $complaint->student?->roster;
    @endphp

    <div class="mt-4 grid gap-5 lg:grid-cols-3">
        <article class="rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs lg:col-span-2 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full px-2.5 py-1 font-semibold ring-1 {{ $catClass }} sapa-cat-badge">
                    {{ $category['label'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-600 dark:bg-[#27273A] dark:text-slate-300">
                    <img src="{{ asset('assets/emotions/emotion-'.$complaint->feeling.'.png') }}"
                         alt=""
                         aria-hidden="true"
                         class="h-4 w-4 object-contain">
                    <span>{{ $feeling['label'] }}</span>
                </span>
                @if ($complaint->is_urgent)
                    <span class="rounded-full bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:ring-rose-900">Prioritas</span>
                @endif
                <span class="ml-auto text-slate-400">{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
            </div>

            <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-800 dark:text-slate-100">{{ $complaint->content }}</p>

            <p class="mt-6 border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                Keluhan tidak dapat diubah atau dihapus, baik oleh siswa maupun Guru BK.
            </p>
        </article>

        <aside class="space-y-4">
            <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Siswa</h2>
                <div class="mt-3 flex items-center gap-3">
                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60">
                        <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                             alt="Foto profil {{ $complaint->student?->name ?? 'Siswa' }}"
                             class="h-full w-full object-cover object-top">
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $complaint->student?->name ?? '—' }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Kelas {{ $roster?->schoolClass?->class_name ?? '—' }}</p>
                    </div>
                </div>
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">NIS {{ $roster?->nis ?? '—' }}</p>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Total keluhan siswa ini: {{ $studentComplaintCount }}</p>

                @if ($roster)
                    <a href="{{ route('counselor.students.show', $roster) }}"
                       class="mt-4 inline-block text-sm font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
                        Lihat data siswa &rarr;
                    </a>
                @endif
            </div>

            <div class="rounded-[1.75rem] border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-200">
                <p class="font-semibold">Catatan kewenangan</p>
                <p class="mt-2">
                    Akses ke isi keluhan tercatat untuk kebutuhan audit. Jangan menyalin isi keluhan ke luar sistem
                    tanpa prosedur yang disetujui sekolah.
                </p>
            </div>
        </aside>
    </div>
@endsection
