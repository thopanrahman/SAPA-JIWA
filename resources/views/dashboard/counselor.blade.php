@extends('layouts.app')

@section('title', 'Dashboard Guru BK — SAPA JIWA')

@section('content')
    @php
        $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->trim()->explode(' ')[0];
        $totalCategory = max(1, $categoryCounts->sum());
        $totalFeeling = max(1, $feelingCounts->sum());
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-heading text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Dashboard Guru BK</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Selamat datang, {{ $firstName }}. Berikut ringkasan pendampingan hari ini.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('counselor.conversations.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-purple-900/20 transition hover:bg-[#6D28D9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#11111B]">
                    Buka percakapan
                </a>
                <a href="{{ route('counselor.complaints.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-sm font-semibold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/50 dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-purple-950/40">
                    Daftar keluhan
                </a>
            </div>
        </div>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Siswa aktif</p>
                <p class="mt-2 font-heading text-2xl font-bold text-slate-900 dark:text-white">{{ $totalStudents }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Sesuai roster sekolah</p>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Percakapan aktif</p>
                <p class="mt-2 font-heading text-2xl font-bold text-slate-900 dark:text-white">{{ $activeAssignments }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Periode penugasan Anda</p>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pesan belum dibaca</p>
                <p class="mt-2 font-heading text-2xl font-bold text-slate-900 dark:text-white">{{ $unreadMessages }}</p>
                <p class="mt-1 text-[11px] {{ $urgentUnreadMessages > 0 ? 'font-semibold text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">
                    {{ $urgentUnreadMessages }} ditandai prioritas
                </p>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-5 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Keluhan prioritas</p>
                <p class="mt-2 font-heading text-2xl font-bold text-slate-900 dark:text-white">{{ $urgentComplaints }}</p>
                <p class="mt-1 text-[11px] text-slate-400">Dari {{ $totalComplaints }} keluhan</p>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Percakapan terakhir</h2>
                    <a href="{{ route('counselor.conversations.index') }}" class="text-xs font-medium text-[#7C3AED] hover:underline dark:text-purple-300">Semua</a>
                </div>

                @if ($recentConversations->isEmpty())
                    <p class="mt-4 rounded-xl border border-dashed border-slate-200 p-5 text-xs text-slate-500 dark:border-[#2D2D3F] dark:text-slate-400">
                        Belum ada percakapan. Daftar akan terisi setelah siswa mengirim keluhan dan memilih Anda sebagai Guru BK.
                    </p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100 dark:divide-[#27273A]">
                        @foreach ($recentConversations as $conversation)
                            @php($unread = (int) ($unreadByConversation[$conversation->conversation_id] ?? 0))
                            <li class="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="h-9 w-9 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                                    <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                                         alt="Foto profil {{ $conversation->student?->name ?? 'Siswa' }}"
                                         class="h-full w-full object-cover object-top">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('counselor.conversations.show', $conversation) }}"
                                       class="block truncate text-sm font-semibold text-slate-800 hover:text-[#7C3AED] dark:text-slate-100 dark:hover:text-purple-300">
                                        {{ $conversation->student?->name ?? 'Siswa' }}
                                    </a>
                                    <p class="text-[11px] text-slate-400">
                                        Aktivitas terakhir {{ $conversation->updated_at?->diffForHumans() }}
                                    </p>
                                </div>
                                @if ($unread > 0)
                                    <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:ring-rose-900">
                                        {{ $unread }} baru
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400">Tidak ada pesan baru</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="mt-5 rounded-xl bg-purple-50/60 p-4 text-[11px] leading-relaxed text-slate-600 dark:bg-purple-950/20 dark:text-slate-300">
                    Isi pesan siswa bersifat rahasia. Anda hanya dapat membaca pesan pada periode penugasan Anda dan tidak
                    diperkenankan menyalinnya ke luar sistem tanpa prosedur yang disetujui sekolah.
                </p>
            </section>

            <section class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Statistik kategori keluhan</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($categoryCounts as $key => $count)
                        @php
                            $meta = config("sapa.complaint_categories.{$key}", ['label' => ucfirst($key), 'color' => '#7C3AED']);
                            $catClass = array_key_exists($key, config('sapa.complaint_categories', [])) ? 'sapa-cat-' . $key : 'sapa-cat-default';
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                                <span class="font-medium">{{ $meta['label'] }}</span>
                                <span>{{ $count }}</span>
                            </div>
                            <div class="mt-1 h-2 w-full rounded-full bg-slate-100 dark:bg-[#27273A]">
                                <div class="h-2 rounded-full {{ $catClass }} sapa-cat-bar" data-progress-width="{{ round($count / $totalCategory * 100) }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
            <h2 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Statistik perasaan siswa</h2>
            <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($feelingCounts as $key => $count)
                    @php($meta = config("sapa.feelings.{$key}"))
                    <div class="flex items-center gap-3 rounded-xl border border-slate-100 px-3 py-2 text-xs text-slate-600 dark:border-[#27273A] dark:text-slate-300">
                        <span class="w-24 shrink-0">{{ $meta['emoji'] }} {{ $meta['label'] }}</span>
                        <div class="h-2 flex-1 rounded-full bg-slate-100 dark:bg-[#27273A]">
                            <div class="h-2 rounded-full bg-[#A855F7]" data-progress-width="{{ round($count / $totalFeeling * 100) }}"></div>
                        </div>
                        <span class="w-8 text-right font-medium">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['route' => 'counselor.students.index', 'label' => 'Daftar siswa'],
                ['route' => 'counselor.reports.index', 'label' => 'Laporan'],
                ['route' => 'counselor.announcements.index', 'label' => 'Pengumuman'],
                ['route' => 'counselor.motivations.index', 'label' => 'Pesan motivasi'],
                ['route' => 'counselor.activation-codes.index', 'label' => 'Kode aktivasi'],
                ['route' => 'profile.show', 'label' => 'Profil dan NIP saya'],
            ] as $link)
                <a href="{{ route($link['route']) }}"
                   class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs font-medium text-slate-700 transition hover:border-purple-300 hover:text-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:border-purple-700 dark:hover:text-purple-300">
                    {{ $link['label'] }}
                    <span aria-hidden="true">&rarr;</span>
                </a>
            @endforeach
        </section>
    </div>
@endsection
