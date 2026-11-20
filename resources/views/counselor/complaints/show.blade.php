@extends('layouts.app')

@section('title', 'Detail Keluhan Siswa — SAPA JIWA')

@section('content')
    <a href="{{ route('counselor.complaints.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar keluhan</a>

    @php
        $feeling = $feelings[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
        $category = $categories[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#64748B'];
        $roster = $complaint->student?->roster;
    @endphp

    <div class="mt-4 grid gap-5 lg:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full px-2.5 py-1 font-semibold ring-1"
                      style="color: {{ $category['color'] }}; border-color: {{ $category['color'] }}; background-color: {{ $category['color'] }}14;">
                    {{ $category['label'] }}
                </span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-600">
                    {{ $feeling['emoji'] }} {{ $feeling['label'] }}
                </span>
                @if ($complaint->is_urgent)
                    <span class="rounded-full bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 ring-1 ring-rose-200">Prioritas</span>
                @endif
                <span class="ml-auto text-slate-400">{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
            </div>

            <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $complaint->content }}</p>

            <p class="mt-6 border-t border-slate-100 pt-4 text-xs text-slate-500">
                Keluhan tidak dapat diubah atau dihapus, baik oleh siswa maupun Guru BK.
            </p>
        </article>

        <aside class="space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Siswa</h2>
                <div class="mt-3 flex items-center gap-3">
                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm">
                        <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                             alt="Foto profil {{ $complaint->student?->name ?? 'Siswa' }}"
                             class="h-full w-full object-cover object-top">
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $complaint->student?->name ?? '—' }}</p>
                        <p class="text-xs text-slate-500">Kelas {{ $roster?->schoolClass?->class_name ?? '—' }}</p>
                    </div>
                </div>
                <p class="mt-3 text-sm text-slate-600">NIS {{ $roster?->nis ?? '—' }}</p>
                <p class="mt-3 text-xs text-slate-500">Total keluhan siswa ini: {{ $studentComplaintCount }}</p>

                @if ($roster)
                    <a href="{{ route('counselor.students.show', $roster) }}"
                       class="mt-4 inline-block text-sm font-medium text-teal-700 hover:underline">
                        Lihat data siswa
                    </a>
                @endif
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <p class="font-semibold">Catatan kewenangan</p>
                <p class="mt-2">
                    Akses ke isi keluhan tercatat untuk kebutuhan audit. Jangan menyalin isi keluhan ke luar sistem
                    tanpa prosedur yang disetujui sekolah.
                </p>
            </div>
        </aside>
    </div>
@endsection
