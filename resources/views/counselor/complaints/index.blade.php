@extends('layouts.app')

@section('title', 'Keluhan Siswa — SAPA JIWA')

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Keluhan siswa</h1>
    <p class="mt-1 text-sm text-slate-500">
        Guru BK dapat membaca semua keluhan, termasuk keluhan sebelum penugasannya. Isi keluhan tidak dapat diubah.
    </p>

    <form method="GET" action="{{ route('counselor.complaints.index') }}" class="mt-5 flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Nama atau NIS"
               class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">

        <select name="class_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm">
            <option value="0">Semua kelas</option>
            @foreach ($classes as $class)
                <option value="{{ $class->class_id }}" @selected($classId === $class->class_id)>
                    {{ $class->class_name }} ({{ $class->academic_year }})
                </option>
            @endforeach
        </select>

        <select name="category" class="rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm">
            <option value="">Semua kategori</option>
            @foreach ($categories as $value => $category)
                <option value="{{ $value }}" @selected($category === $value)>{{ $category['label'] }}</option>
            @endforeach
        </select>

        <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700">
            <input type="checkbox" name="urgent" value="1" @checked($urgentOnly) class="h-4 w-4 rounded border-slate-300 text-rose-600">
            Prioritas saja
        </label>

        <label class="flex items-center gap-1 text-xs text-slate-500">
            Dari
            <input type="date" name="from" value="{{ $from }}"
                   class="rounded-lg border border-slate-300 px-2 py-2 text-sm">
        </label>
        <label class="flex items-center gap-1 text-xs text-slate-500">
            Sampai
            <input type="date" name="to" value="{{ $to }}"
                   class="rounded-lg border border-slate-300 px-2 py-2 text-sm">
        </label>

        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Filter
        </button>
        <a href="{{ route('counselor.complaints.index') }}" class="text-xs text-slate-500 hover:underline">Reset</a>
    </form>

    <div class="mt-5 space-y-4">
        @forelse ($complaints as $complaint)
            @php
                $feeling = $feelings[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
                $category = $categories[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#64748B'];
            @endphp
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                        <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                             alt="Foto profil {{ $complaint->student?->name ?? 'Siswa' }}"
                             class="h-full w-full object-cover object-top">
                    </div>
                    <span class="font-semibold text-slate-900">{{ $complaint->student?->name ?? 'Siswa' }}</span>
                    <span class="text-slate-400">
                        {{ $complaint->student?->roster?->schoolClass?->class_name ?? '—' }}
                        &middot; NIS {{ $complaint->student?->roster?->nis ?? '—' }}
                    </span>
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

                <p class="mt-3 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $complaint->content }}</p>

                <div class="mt-4">
                    <a href="{{ route('counselor.complaints.show', $complaint) }}" class="text-sm font-medium text-teal-700 hover:underline">
                        Buka keluhan
                    </a>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
                Tidak ada keluhan yang cocok dengan filter.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $complaints->links() }}</div>
@endsection
