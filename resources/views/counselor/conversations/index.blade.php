@extends('layouts.bk-dashboard')

@section('title', 'Percakapan Siswa — SAPA JIWA')
@section('header_title', 'Percakapan Siswa')
@section('header_subtitle', 'Pilih siswa untuk membuka ruang chat. Anda hanya melihat pesan pada periode penugasan Anda.')

@section('content')
    <div class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-white shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
        <div class="grid min-h-[68vh] grid-cols-1 lg:grid-cols-[340px_minmax(0,1fr)]">

            {{-- Panel daftar percakapan --}}
            <aside class="flex min-h-0 flex-col border-b border-purple-100 lg:border-b-0 lg:border-r dark:border-slate-800">
                @include('counselor.conversations._list', [
                    'conversations' => $conversations,
                    'unreadByConversation' => $unreadByConversation,
                    'lastMessages' => $lastMessages,
                ])

                @if (method_exists($conversations, 'links') && $conversations->hasPages())
                    <div class="border-t border-purple-100 px-3 py-2 dark:border-slate-800">
                        {{ $conversations->links() }}
                    </div>
                @endif
            </aside>

            {{-- Panel kanan saat belum ada percakapan yang dipilih --}}
            <section class="hidden flex-col items-center justify-center gap-6 p-8 lg:flex">
                <div class="w-full max-w-xl overflow-hidden rounded-3xl border border-purple-100 bg-[#F1EBFC] shadow-sm dark:border-purple-900/40 dark:bg-purple-950/25">
                    <img src="{{ asset('assets/pages/dashboard/guru bk/fiks/heading samping daftar penagan.png') }}"
                         alt="Luangkan waktu untuk mendengarkan. Setiap cerita siswa memiliki arti."
                         class="h-60 w-full object-cover object-left"
                         loading="lazy">
                </div>

                <div class="max-w-md text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-lg font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Pilih percakapan untuk mulai mendengarkan</h2>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Setiap siswa memiliki satu ruang percakapan permanen. Pilih nama di samping untuk membuka riwayat pesan dan membalas dengan empati.
                    </p>
                    <a href="{{ route('counselor.dashboard') }}"
                       class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-purple-200 px-4 py-2 text-xs font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:text-purple-300 dark:hover:bg-purple-950/40">
                        Kembali ke Dashboard
                    </a>
                </div>
            </section>
        </div>
    </div>

    <div class="mt-4 rounded-2xl border border-purple-100 bg-[#EDE5FA]/60 p-4 text-[11px] leading-relaxed text-slate-600 dark:border-purple-900/30 dark:bg-purple-950/20 dark:text-slate-300">
        Isi percakapan siswa bersifat rahasia. Anda hanya dapat membaca pesan pada periode penugasan Anda.
        Penandaan prioritas dibuat oleh siswa dan bukan penilaian klinis.
    </div>
@endsection
