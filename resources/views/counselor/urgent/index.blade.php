@extends('layouts.bk-dashboard')

@section('title', 'Pesan Mendesak — SAPA JIWA')
@section('header_title', 'Pesan Mendesak')
@section('header_subtitle', 'Pesan dan keluhan yang ditandai prioritas oleh siswa. Tanggapi dengan empati dan segera.')

@section('content')
    @php
        $studentAvatarFallback = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');
        $categories = $categories ?? config('sapa.complaint_categories');
        $feelings = $feelings ?? config('sapa.feelings');
    @endphp

    <div class="space-y-5">

        {{-- Ringkasan --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <article class="relative overflow-hidden rounded-[1.75rem] border border-rose-100 bg-[#FDE8EC] p-5 shadow-xs dark:border-rose-900/50 dark:bg-rose-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-rose-600 shadow-sm dark:bg-white/10 dark:text-rose-300">
                        <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-rose-600 font-heading dark:text-rose-400">{{ $urgentMessagesTotal }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Pesan chat mendesak</p>
                    </div>
                </div>
            </article>

            <article class="relative overflow-hidden rounded-[1.75rem] border border-amber-100 bg-[#FFF4DC] p-5 shadow-xs dark:border-amber-900/50 dark:bg-amber-950/20">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-amber-600 shadow-sm dark:bg-white/10 dark:text-amber-300">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-amber-600 font-heading dark:text-amber-300">{{ $urgentMessagesUnread }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Belum dibaca</p>
                    </div>
                </div>
            </article>

            <article class="relative overflow-hidden rounded-[1.75rem] border border-purple-100 bg-[#F1EBFC] p-5 shadow-xs dark:border-purple-900/50 dark:bg-purple-950/25">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-[#7C3AED] shadow-sm dark:bg-white/10 dark:text-purple-300">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">{{ $urgentComplaintsTotal }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Keluhan prioritas</p>
                    </div>
                </div>
            </article>
        </section>

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">

            {{-- Daftar pesan dan keluhan --}}
            <div class="space-y-5 xl:col-span-8">

                {{-- Pesan chat mendesak --}}
                <div class="rounded-[1.75rem] border border-rose-100 bg-white p-5 shadow-xs dark:border-rose-900/30 dark:bg-[#1C1C2A]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Pesan Chat Mendesak</h2>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Pesan dari siswa pada periode penugasan Anda.</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-rose-50 px-3 py-1 text-[10px] font-bold text-rose-700 ring-1 ring-rose-100 dark:bg-rose-950/40 dark:text-rose-300 dark:ring-rose-900/60">
                            {{ $urgentMessagesTotal }} pesan
                        </span>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse ($urgentMessages as $message)
                            @php
                                $student = $message->conversation?->student;
                                $studentName = $student?->name ?? 'Siswa';
                                $className = $student?->roster?->schoolClass?->class_name;
                                $isUnread = $message->read_at === null;
                            @endphp
                            <article class="rounded-2xl border border-rose-100 bg-rose-50/30 p-4 transition hover:border-rose-200 dark:border-rose-900/30 dark:bg-rose-950/10">
                                <div class="flex items-start gap-3">
                                    <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                                        <img src="{{ $studentAvatarFallback }}"
                                             alt="Foto profil {{ $studentName }}"
                                             class="h-full w-full object-cover object-top">
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $studentName }}</p>
                                            <span class="text-[10px] text-slate-400">Kelas {{ $className ?? '—' }}</span>
                                            <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[9px] font-bold text-white">Pesan Mendesak</span>
                                            @if ($isUnread)
                                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">Belum dibaca</span>
                                            @endif
                                            <span class="ml-auto text-[10px] text-slate-400">{{ $message->created_at?->format('d/m/Y H:i') }}</span>
                                        </div>

                                        <p class="mt-2 line-clamp-3 whitespace-pre-line text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $message->content }}</p>

                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-[10px] text-slate-400">Pesan chat &middot; hanya pada periode penugasan Anda</span>
                                            <a href="{{ route('counselor.conversations.show', $message->conversation_id) }}"
                                               class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3 py-1.5 text-[10px] font-bold text-white transition hover:bg-[#6D28D9]">
                                                Buka Percakapan
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                                </svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-2xl border border-dashed border-rose-200 p-8 text-center dark:border-rose-900/40">
                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tidak ada pesan chat mendesak.</p>
                                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">Pesan yang ditandai prioritas oleh siswa akan muncul di sini.</p>
                            </div>
                        @endforelse
                    </div>

                    @if ($urgentMessages->hasPages())
                        <div class="mt-4">{{ $urgentMessages->links() }}</div>
                    @endif
                </div>

                {{-- Keluhan prioritas --}}
                <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Keluhan Prioritas</h2>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Keluhan yang ditandai mendesak saat dikirim.</p>
                            </div>
                        </div>
                        <a href="{{ route('counselor.complaints.index', ['urgent' => 1]) }}"
                           class="text-[11px] font-bold text-[#7C3AED] hover:underline dark:text-purple-300">
                            Lihat semua keluhan &rarr;
                        </a>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse ($urgentComplaints as $complaint)
                            @php
                                $student = $complaint->student;
                                $studentName = $student?->name ?? 'Siswa';
                                $className = $student?->roster?->schoolClass?->class_name;
                                $category = $categories[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#7C3AED'];
                                $catClass = array_key_exists($complaint->category, $categories) ? 'sapa-cat-' . $complaint->category : 'sapa-cat-default';
                                $feeling = $feelings[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
                            @endphp
                            <article class="rounded-2xl border border-purple-100 bg-[#F7F4FC]/70 p-4 transition hover:border-purple-200 dark:border-slate-800 dark:bg-white/[0.02]">
                                <div class="flex items-start gap-3">
                                    <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                                        <img src="{{ $studentAvatarFallback }}"
                                             alt="Foto profil {{ $studentName }}"
                                             class="h-full w-full object-cover object-top">
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $studentName }}</p>
                                            <span class="text-[10px] text-slate-400">Kelas {{ $className ?? '—' }}</span>
                                            <span class="rounded-full px-2 py-0.5 text-[9px] font-bold ring-1 {{ $catClass }} sapa-cat-badge">
                                                {{ $category['label'] }}
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-semibold text-slate-600 dark:bg-[#27273A] dark:text-slate-300">
                                                <img src="{{ asset('assets/emotions/emotion-'.$complaint->feeling.'.png') }}"
                                                     alt=""
                                                     aria-hidden="true"
                                                     class="h-4 w-4 object-contain">
                                                <span>{{ $feeling['label'] }}</span>
                                            </span>
                                            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[9px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">Prioritas</span>
                                            <span class="ml-auto text-[10px] text-slate-400">{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
                                        </div>

                                        <p class="mt-2 line-clamp-3 whitespace-pre-line text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $complaint->content }}</p>

                                        <div class="mt-3 flex justify-end">
                                            <a href="{{ route('counselor.complaints.show', $complaint) }}"
                                               class="inline-flex items-center gap-1.5 rounded-xl border border-purple-200 bg-white px-3 py-1.5 text-[10px] font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-transparent dark:text-purple-300 dark:hover:bg-purple-950/40">
                                                Lihat Keluhan
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                                </svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-2xl border border-dashed border-purple-200 p-8 text-center dark:border-purple-900/40">
                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tidak ada keluhan prioritas.</p>
                                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">Keluhan yang ditandai mendesak akan muncul di sini.</p>
                            </div>
                        @endforelse
                    </div>

                    @if ($urgentComplaints->hasPages())
                        <div class="mt-4">{{ $urgentComplaints->links() }}</div>
                    @endif
                </div>
            </div>

            {{-- Panel panduan & pintasan --}}
            <aside class="space-y-5 xl:col-span-4">
                <div class="overflow-hidden rounded-[1.75rem] border border-purple-100 bg-[#F1EBFC] shadow-xs dark:border-purple-900/40 dark:bg-purple-950/25">
                    <img src="{{ asset('assets/pages/dashboard/guru bk/fiks/heading samping daftar penagan.png') }}"
                         alt="Luangkan waktu untuk mendengarkan. Setiap cerita siswa memiliki arti."
                         class="h-40 w-full object-cover object-left"
                         loading="lazy">
                    <div class="p-5">
                        <h2 class="text-sm font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Menanggapi dengan empati</h2>
                        <ol class="mt-3 space-y-3 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7C3AED] text-[9px] font-bold text-white">1</span>
                                <span><strong class="text-slate-800 dark:text-slate-100">Baca dengan tenang.</strong> Pahami apa yang sedang siswa rasakan, bukan hanya kata-katanya.</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7C3AED] text-[9px] font-bold text-white">2</span>
                                <span><strong class="text-slate-800 dark:text-slate-100">Tanggapi segera.</strong> Buka percakapan dan beri respons yang menenangkan.</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#7C3AED] text-[9px] font-bold text-white">3</span>
                                <span><strong class="text-slate-800 dark:text-slate-100">Tindak lanjuti.</strong> Catat kebutuhan pendampingan dan pantau kondisi siswa.</span>
                            </li>
                        </ol>
                    </div>
                </div>

                <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
                    <h2 class="text-sm font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Pintasan</h2>
                    <div class="mt-3 space-y-2">
                        <a href="{{ route('counselor.conversations.index') }}"
                           class="flex items-center justify-between rounded-xl border border-purple-100 px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-purple-50 dark:border-slate-800 dark:text-slate-200 dark:hover:bg-purple-950/30">
                            <span>Semua percakapan</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ route('counselor.complaints.index') }}"
                           class="flex items-center justify-between rounded-xl border border-purple-100 px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-purple-50 dark:border-slate-800 dark:text-slate-200 dark:hover:bg-purple-950/30">
                            <span>Semua keluhan</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ route('counselor.dashboard') }}"
                           class="flex items-center justify-between rounded-xl border border-purple-100 px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-purple-50 dark:border-slate-800 dark:text-slate-200 dark:hover:bg-purple-950/30">
                            <span>Kembali ke dashboard</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>

                <div class="rounded-[1.75rem] border border-amber-200 bg-amber-50 p-5 text-[11px] leading-relaxed text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-200">
                    <p class="font-bold">Ingat</p>
                    <p class="mt-1.5">
                        Penandaan prioritas adalah cara siswa meminta perhatian, bukan diagnosis.
                        Jika siswa berada dalam bahaya, ikuti prosedur sekolah dan hubungi pihak yang berwenang.
                    </p>
                </div>
            </aside>
        </section>
    </div>
@endsection
