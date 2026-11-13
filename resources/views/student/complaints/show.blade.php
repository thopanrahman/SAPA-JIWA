@extends('layouts.app')

@section('title', 'Detail Keluhan — SAPA JIWA')

@section('content')
    <a href="{{ route('student.complaints.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke keluhan saya</a>

    @php
        $feeling = config('sapa.feelings')[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
        $category = config('sapa.complaint_categories')[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#64748B'];
    @endphp

    <article class="mt-4 rounded-xl border border-slate-200 bg-white p-6">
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
            @if ($hiddenByMe)
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-500">Disembunyikan dari tampilan Anda</span>
            @endif
            <span class="ml-auto text-slate-400">{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
        </div>

        <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $complaint->content }}</p>

        <div class="mt-6 border-t border-slate-100 pt-4">
            <form method="POST" action="{{ route('student.complaints.toggle-visibility', $complaint) }}">
                @csrf
                <button type="submit"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                    {{ $hiddenByMe ? 'Tampilkan kembali keluhan ini' : 'Sembunyikan dari tampilan saya' }}
                </button>
            </form>
            <p class="mt-2 text-xs text-slate-500">
                Menyembunyikan hanya mengubah tampilan akun Anda. Guru BK yang berwenang tetap dapat melihatnya.
            </p>
        </div>
    </article>
@endsection
