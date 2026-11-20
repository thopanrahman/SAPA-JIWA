@extends('layouts.app')

@section('title', 'Pesan Motivasi — SAPA JIWA')

@section('content')
    @php
        $guruAvatar = asset('assets/pages/profile/guru bk/gambar_guru.png');
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Pesan motivasi</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Pesan singkat untuk siswa. Tidak memuat data pribadi.
                </p>
            </div>
            <a href="{{ route('counselor.dashboard') }}"
               class="rounded-xl border border-purple-200 px-3 py-2 text-xs font-semibold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/50 dark:text-purple-300 dark:hover:bg-purple-950/40">
                Dashboard
            </a>
        </div>

        {{-- Form pesan baru --}}
        <section class="overflow-hidden rounded-3xl border border-purple-200/80 bg-white shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3 border-b border-purple-100 bg-gradient-to-r from-[#EDE5FA]/80 to-white px-5 py-4 dark:border-slate-800 dark:from-purple-950/40 dark:to-[#1C1C2A] sm:px-6">
                <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                    <img src="{{ $guruAvatar }}"
                         alt="Ilustrasi Guru BK"
                         class="h-full w-full object-cover object-top">
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tulis pesan baru</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Pesan akan tampil di beranda siswa.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('counselor.motivations.store') }}"
                  x-data="{ length: {{ strlen(old('content', '')) }} }"
                  class="space-y-3 p-5 sm:p-6">
                @csrf
                <label for="content" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Pesan motivasi</label>
                <textarea id="content" name="content" rows="3" required maxlength="1000"
                          x-on:input="length = $event.target.value.length"
                          placeholder="Tulis pesan motivasi singkat..."
                          class="block w-full rounded-2xl border border-purple-200 bg-white px-4 py-3 text-sm text-slate-800 shadow-xs focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-slate-700 dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/60">{{ old('content') }}</textarea>
                @error('content')
                    <p class="text-xs font-medium text-rose-500">{{ $message }}</p>
                @enderror

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">
                        <span x-text="length">0</span>/1000 karakter
                    </p>
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Tambah pesan</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Daftar pesan --}}
        <section class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar pesan</h2>
                <span class="rounded-full bg-[#EDE5FA] px-3 py-1 text-[11px] font-bold text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                    {{ $messages->total() }} pesan
                </span>
            </div>

            @forelse ($messages as $message)
                @php
                    $isSystem = $message->source_type === 'system';
                @endphp
                <article class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-purple-100 bg-white p-4 shadow-xs transition hover:border-purple-300 dark:border-slate-800 dark:bg-[#1C1C2A] dark:hover:border-purple-800 sm:p-5">
                    <div class="flex min-w-0 flex-1 items-start gap-3.5">
                        <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60">
                            @if ($isSystem)
                                <div class="flex h-full w-full items-center justify-center bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                                    </svg>
                                </div>
                            @else
                                <img src="{{ $guruAvatar }}"
                                     alt="Ilustrasi Guru BK"
                                     class="h-full w-full object-cover object-top">
                            @endif
                        </div>

                        <div class="min-w-0">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-800 dark:text-slate-100">{{ $message->content }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                                <span class="rounded-full px-2 py-0.5 font-bold {{ $isSystem ? 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' : 'bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300' }}">
                                    {{ $isSystem ? 'Bawaan sistem' : ($message->author?->name ?? 'Guru BK') }}
                                </span>
                                <span>{{ $message->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                    </div>

                    @if (! $isSystem)
                        <form method="POST" action="{{ route('counselor.motivations.destroy', $message) }}"
                              onsubmit="return confirm('Hapus pesan motivasi ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 px-3 py-1.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-300 dark:hover:bg-rose-950/40">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                </svg>
                                <span>Hapus</span>
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-purple-200 bg-white p-8 text-center text-sm text-slate-600 dark:border-purple-900/50 dark:bg-[#1C1C2A] dark:text-slate-300">
                    Belum ada pesan motivasi.
                </p>
            @endforelse
        </section>

        <div>{{ $messages->links() }}</div>
    </div>
@endsection
