@extends('layouts.app')

@section('title', 'Keluhan Saya — SAPA JIWA')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Keluhan saya</h1>
            <p class="mt-1 text-sm text-slate-500">Keluhan yang sudah dikirim tidak dapat diubah atau dihapus.</p>
        </div>
        <a href="{{ route('student.complaints.create') }}"
           class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
            Tulis keluhan
        </a>
    </div>

    <div class="mt-6 space-y-4">
        @forelse ($complaints as $complaint)
            @php
                $feeling = config('sapa.feelings')[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
                $category = config('sapa.complaint_categories')[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#64748B'];
                $hidden = $complaint->hidden_by_me > 0;
            @endphp
            <article class="rounded-xl border border-slate-200 bg-white p-5 {{ $hidden ? 'opacity-70' : '' }}">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full px-2.5 py-1 font-semibold ring-1"
                          style="color: {{ $category['color'] }}; border-color: {{ $category['color'] }}; background-color: {{ $category['color'] }}14;">
                        {{ $category['label'] }}
                    </span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-600">
                        {{ $feeling['emoji'] }} {{ $feeling['label'] }}
                    </span>
                    @if ($complaint->is_urgent)
                        <span class="rounded-full bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 ring-1 ring-rose-200">
                            Prioritas
                        </span>
                    @endif
                    @if ($hidden)
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-500">Disembunyikan</span>
                    @endif
                    <span class="ml-auto text-slate-400">{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
                </div>

                <p class="mt-3 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $complaint->content }}</p>

                <div class="mt-4 flex items-center gap-4 text-sm">
                    <a href="{{ route('student.complaints.show', $complaint) }}" class="font-medium text-teal-700 hover:underline">
                        Lihat detail
                    </a>
                    <form method="POST" action="{{ route('student.complaints.toggle-visibility', $complaint) }}">
                        @csrf
                        <button type="submit" class="text-slate-500 hover:text-slate-800">
                            {{ $hidden ? 'Tampilkan kembali' : 'Sembunyikan' }}
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
                Belum ada keluhan. Anda dapat mulai dengan menuliskan apa yang sedang Anda rasakan.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $complaints->links() }}</div>
@endsection
