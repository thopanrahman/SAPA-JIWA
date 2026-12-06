@extends('layouts.bk-dashboard')

@section('title', 'Dashboard Guru BK — SAPA JIWA')
@section('header_title', 'Dashboard Guru BK')
@section('header_subtitle', 'Selamat datang kembali! Mari hadir dan mendengarkan cerita para siswa.')

@section('content')
@php
    $totalStudentsVal    = $totalStudents ?? 0;
    $totalPercakapanVal  = $activeAssignments ?? 0;
    $belumDibacaVal      = $unreadMessages ?? 0;
    $pesanMendesakVal    = ($urgentMessagesTotal ?? 0) + ($urgentComplaints ?? 0);

    $recentConversations  = $recentConversations ?? collect();
    $unreadByConversation = $unreadByConversation ?? collect();
    $lastMessages         = $lastMessages ?? collect();
    $urgentMessages       = $urgentMessages ?? collect();
    $urgentComplaintList  = $urgentComplaintList ?? collect();
    $recentMotivations    = $recentMotivations ?? collect();

    $categoryCounts = $categoryCounts ?? collect();
    $feelingCounts  = $feelingCounts ?? collect();
    $totalCategory  = max(1, $categoryCounts->sum());
    $totalFeeling   = max(1, $feelingCounts->sum());

    $routePercakapanAll = Route::has('counselor.conversations.index') ? route('counselor.conversations.index') : '#';
    $routeMendesak      = Route::has('counselor.urgent.index') ? route('counselor.urgent.index') : (Route::has('counselor.complaints.index') ? route('counselor.complaints.index', ['urgent' => 1]) : '#');
    $routeKeluhan       = Route::has('counselor.complaints.index') ? route('counselor.complaints.index') : '#';
    $routeMotivasi      = Route::has('counselor.motivations.index') ? route('counselor.motivations.index') : '#';
    $routeMotivStore    = Route::has('counselor.motivations.store') ? route('counselor.motivations.store') : null;

    $assetBase    = 'assets/pages/dashboard/guru bk/fiks/';
    $assetProfile = 'assets/pages/profile/guru bk/';
    $guruAvatar   = asset($assetProfile . 'gambar_guru.png');
    $studentAvatarFallback = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');

    $studentAvatar = function ($student) use ($studentAvatarFallback) {
        $photo = $student?->profile_photo_path ?? $student?->avatar ?? null;

        return $photo ? asset('storage/' . ltrim($photo, '/')) : $studentAvatarFallback;
    };

    $quote = $recentMotivations->first()?->content
        ?? 'Dengarkan dengan hati, karena setiap cerita berarti.';

    $complaintCategories = config('sapa.complaint_categories', []);

    // Gabungkan pesan mendesak dan keluhan prioritas agar panel "Perlu
    // Perhatian Segera" menampilkan sumber prioritas yang paling baru.
    $priorityItems = collect();

    foreach ($urgentMessages as $message) {
        $student = $message->conversation?->student;

        $priorityItems->push([
            'kind' => 'message',
            'student' => $student,
            'name' => $student?->name ?? 'Siswa',
            'class' => $student?->roster?->schoolClass?->class_name,
            'content' => $message->content,
            'at' => $message->created_at,
            'url' => route('counselor.conversations.show', $message->conversation_id),
            'badge' => 'Pesan Mendesak',
            'action' => 'Lihat Percakapan',
        ]);
    }

    foreach ($urgentComplaintList as $complaint) {
        $student = $complaint->student;

        $priorityItems->push([
            'kind' => 'complaint',
            'student' => $student,
            'name' => $student?->name ?? 'Siswa',
            'class' => $student?->roster?->schoolClass?->class_name,
            'content' => $complaint->content,
            'at' => $complaint->created_at,
            'url' => route('counselor.complaints.show', $complaint),
            'badge' => 'Keluhan Prioritas',
            'action' => 'Lihat Keluhan',
        ]);
    }

    $priorityItems = $priorityItems
        ->sortByDesc(fn (array $item) => $item['at']?->getTimestamp() ?? 0)
        ->take(2)
        ->values();

    $kelasOptions = $recentConversations
        ->map(fn ($conversation) => $conversation->student?->roster?->schoolClass?->class_name)
        ->filter()
        ->unique()
        ->sort()
        ->values();

    $feelingBg = [
        'senang' => 'bg-[#fff8dc] dark:bg-amber-950/40',
        'sedih' => 'bg-[#e9f1ff] dark:bg-blue-950/40',
        'marah' => 'bg-[#ffeaea] dark:bg-rose-950/40',
        'cemas' => 'bg-[#f2e8ff] dark:bg-purple-950/40',
        'kecewa' => 'bg-[#fff0e2] dark:bg-orange-950/40',
        'bingung' => 'bg-[#e6f7f2] dark:bg-emerald-950/40',
        'lelah' => 'bg-[#eef0ff] dark:bg-indigo-950/40',
    ];

    $initialLiveStats = [
        'totalStudents' => $totalStudentsVal,
        'activeAssignments' => $totalPercakapanVal,
        'unreadMessages' => $belumDibacaVal,
        'urgentTotal' => $pesanMendesakVal,
        'categoryCounts' => $categoryCounts->all(),
        'feelingCounts' => $feelingCounts->all(),
    ];
@endphp

<div class="space-y-5"
     x-data="counselorDashboardStats"
     data-initial-stats="{{ json_encode($initialLiveStats) }}"
     data-poll-url="{{ route('counselor.dashboard') }}">

    {{-- =====================================================================
         1. EMPAT KARTU STATISTIK UTAMA (DATA REALTIME)
    ====================================================================== --}}
    <section aria-label="Statistik Utama" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        {{-- Total Siswa Terdaftar --}}
        <article class="relative overflow-hidden rounded-[1.75rem] border border-purple-100 bg-[#F1EBFC] p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-purple-900/50 dark:bg-purple-950/25">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/80 p-2 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'siswa_terdafatar.png') }}" alt="Siswa Terdaftar" class="h-full w-full object-contain">
                </div>
                <div class="min-w-0">
                    <p class="text-4xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.totalStudents">{{ $totalStudentsVal }}</p>
                    <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-300">Total Siswa Terdaftar</p>
                </div>
            </div>
            <svg class="absolute bottom-3 right-5 h-4 w-4 text-purple-300/70 dark:text-purple-500/40" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2l1.8 6.2L20 10l-6.2 1.8L12 18l-1.8-6.2L4 10l6.2-1.8L12 2z"/>
            </svg>
        </article>

        {{-- Total Percakapan --}}
        <article class="relative overflow-hidden rounded-[1.75rem] border border-emerald-100 bg-[#E7F6DF] p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-emerald-900/50 dark:bg-emerald-950/25">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/80 p-2 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'total_percakapan.png') }}" alt="Total Percakapan" class="h-full w-full object-contain">
                </div>
                <div class="min-w-0">
                    <p class="text-4xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.activeAssignments">{{ $totalPercakapanVal }}</p>
                    <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-300">Jumlah Percakapan aktif</p>
                </div>
            </div>
            <svg class="absolute bottom-3 right-5 h-4 w-4 text-emerald-400/70 dark:text-emerald-500/40" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2l1.8 6.2L20 10l-6.2 1.8L12 18l-1.8-6.2L4 10l6.2-1.8L12 2z"/>
            </svg>
        </article>

        {{-- Pesan Belum Dibaca --}}
        <article class="relative overflow-hidden rounded-[1.75rem] border border-purple-100 bg-[#EFE8FC] p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-purple-900/50 dark:bg-purple-950/25">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/80 p-2 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'belum_dibaca.png') }}" alt="Pesan Belum Dibaca" class="h-full w-full object-contain">
                </div>
                <div class="min-w-0">
                    <p class="text-4xl font-extrabold tracking-tight text-slate-900 font-heading dark:text-white" x-text="stats.unreadMessages">{{ $belumDibacaVal }}</p>
                    <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-300">Pesan belum dibaca</p>
                </div>
            </div>
            <svg class="absolute bottom-3 right-5 h-4 w-4 text-purple-300/70 dark:text-purple-500/40" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2l1.8 6.2L20 10l-6.2 1.8L12 18l-1.8-6.2L4 10l6.2-1.8L12 2z"/>
            </svg>
        </article>

        {{-- Pesan Mendesak --}}
        <article class="relative overflow-hidden rounded-[1.75rem] border border-rose-100 bg-[#FDE8EC] p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-rose-900/50 dark:bg-rose-950/25">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/80 p-2 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'pesan_mendesak.png') }}" alt="Pesan Mendesak" class="h-full w-full object-contain">
                </div>
                <div class="min-w-0">
                    <p class="text-4xl font-extrabold tracking-tight text-rose-600 font-heading dark:text-rose-400" x-text="stats.urgentTotal">{{ $pesanMendesakVal }}</p>
                    <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-300">Pesan Mendesak</p>
                </div>
            </div>
            <svg class="absolute bottom-3 right-5 h-4 w-4 text-rose-300/80 dark:text-rose-500/40" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2l1.8 6.2L20 10l-6.2 1.8L12 18l-1.8-6.2L4 10l6.2-1.8L12 2z"/>
            </svg>
        </article>

    </section>

    {{-- =====================================================================
         2. PERLU PERHATIAN SEGERA
    ====================================================================== --}}
    <section>
        <div class="rounded-[1.75rem] border border-rose-200/80 bg-gradient-to-br from-[#FDE9EE] via-[#FFF7F9] to-white p-5 shadow-xs dark:border-rose-900/40 dark:from-rose-950/25 dark:via-[#1C1C2A] dark:to-[#1C1C2A]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-rose-500 text-white shadow-md shadow-rose-500/30">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Perlu Perhatian Segera</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pesan dan keluhan yang ditandai prioritas oleh siswa.</p>
                    </div>
                </div>

                <a href="{{ $routeMendesak }}"
                   class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold text-[#7C3AED] transition-colors hover:bg-white/70 dark:text-purple-300 dark:hover:bg-white/5">
                    <span>Lihat Semua</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>

            @if ($priorityItems->isEmpty())
                <div class="mt-4 rounded-2xl border border-dashed border-rose-200 bg-white/60 p-6 text-center dark:border-rose-900/40 dark:bg-[#11111B]/40">
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tidak ada pesan mendesak saat ini.</p>
                    <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">Tetap pantau percakapan siswa secara berkala.</p>
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($priorityItems as $item)
                        <div class="flex flex-col gap-3 rounded-2xl border border-white/80 bg-white/85 p-3.5 shadow-xs sm:flex-row sm:items-center dark:border-slate-800 dark:bg-[#11111B]/60">
                            <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                                <img src="{{ $studentAvatar($item['student']) }}"
                                     alt="Foto profil {{ $item['name'] }}"
                                     class="h-full w-full object-cover object-top"
                                     data-img-fallback-src="{{ $studentAvatarFallback }}">
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ $item['name'] }}</p>
                                    <span class="text-[11px] text-slate-400">Kelas {{ $item['class'] ?? '—' }}</span>
                                    <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">{{ $item['badge'] }}</span>
                                </div>
                                <p class="mt-1 line-clamp-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $item['content'] }}</p>
                            </div>

                            <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end">
                                <span class="text-[11px] text-slate-400">{{ $item['at']?->format('H:i') ?? '—' }}</span>
                                <a href="{{ $item['url'] }}"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3.5 py-2 text-[11px] font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                                    <span>{{ $item['action'] }}</span>
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-rose-100/80 pt-3 dark:border-rose-900/30">
                <p class="text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Prioritas dibuat oleh siswa, bukan penilaian klinis. Tanggapi dengan empati.
                </p>
                <a href="{{ $routeKeluhan }}" class="text-[11px] font-bold text-rose-600 hover:underline dark:text-rose-300">
                    Semua keluhan &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         3. DAFTAR PERCAKAPAN SISWA
    ====================================================================== --}}
    <section>
        <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]"
             x-data="searchableList">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Daftar Percakapan Siswa</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Percakapan yang sedang Anda dampingi.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="relative">
                        <span class="sr-only">Cari nama siswa</span>
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input type="search"
                               x-model.debounce.200ms="q"
                               placeholder="Cari nama siswa..."
                               class="w-44 rounded-xl border border-slate-200 bg-[#F7F4FC] py-2 pr-3 pl-9 text-xs text-slate-700 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] sm:w-52 dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                    </label>

                    <label>
                        <span class="sr-only">Filter kelas</span>
                        <select x-model="kelas"
                                class="rounded-xl border border-slate-200 bg-[#F7F4FC] px-3 py-2 text-xs font-medium text-slate-700 focus:border-[#7C3AED] focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasOptions as $kelas)
                                <option value="{{ $kelas }}">{{ $kelas }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead>
                        <tr class="rounded-xl bg-[#F7F4FC] text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-[#11111B] dark:text-slate-400">
                            <th class="rounded-l-xl px-3 py-2.5">Nama Siswa</th>
                            <th class="px-3 py-2.5">Kelas</th>
                            <th class="px-3 py-2.5">Pesan Terakhir</th>
                            <th class="px-3 py-2.5">Waktu</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="rounded-r-xl px-3 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse ($recentConversations as $conversation)
                            @php
                                $unread = (int) ($unreadByConversation[$conversation->conversation_id] ?? 0);
                                $last = $lastMessages[$conversation->conversation_id] ?? null;
                                $student = $conversation->student;
                                $studentName = $student?->name ?? 'Siswa';
                                $className = $student?->roster?->schoolClass?->class_name;
                            @endphp
                            <tr class="transition-colors hover:bg-[#F7F4FC]/70 dark:hover:bg-white/[0.02]"
                                x-show="matchesEl($el)"
                                data-name="{{ \Illuminate\Support\Str::lower($studentName) }}"
                                data-kelas="{{ $className ?? '' }}">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-8 w-8 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                                            <img src="{{ $studentAvatar($student) }}"
                                                 alt="Foto profil {{ $studentName }}"
                                                 class="h-full w-full object-cover object-top"
                                                 data-img-fallback-src="{{ $studentAvatarFallback }}">
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate font-bold text-slate-800 dark:text-slate-100">{{ $studentName }}</p>
                                            @if ($last?->is_urgent)
                                                <span class="text-[10px] font-semibold text-rose-600 dark:text-rose-400">Pesan prioritas</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-slate-600 dark:text-slate-300">{{ $className ?? '—' }}</td>
                                <td class="max-w-[260px] truncate px-3 py-3 text-slate-600 dark:text-slate-300">
                                    {{ $last?->content ?? 'Belum ada pesan' }}
                                </td>
                                <td class="px-3 py-3 text-slate-400">{{ $last?->created_at?->diffForHumans() ?? '—' }}</td>
                                <td class="px-3 py-3">
                                    @if ($unread > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-bold text-rose-600 ring-1 ring-rose-100 dark:bg-rose-950/40 dark:text-rose-300 dark:ring-rose-900/60">
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                            Belum Dibaca
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-900/60">
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            Dibaca
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ route('counselor.conversations.show', $conversation) }}"
                                       class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3 py-1.5 text-[10px] font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
                                        <span>Buka Chat</span>
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-10 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                                        </svg>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada percakapan</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Daftar muncul setelah siswa mengirim keluhan dan memilih Anda sebagai Guru BK.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                <p class="text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Isi pesan siswa bersifat rahasia. Anda hanya dapat membaca pesan pada periode penugasan Anda.
                </p>
                <a href="{{ $routePercakapanAll }}" class="text-[11px] font-bold text-[#7C3AED] hover:underline dark:text-purple-300">
                    Lihat semua percakapan &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         4. STATISTIK KATEGORI & PERASAAN (REALTIME + LOGO PERASAAN SISWA)
    ====================================================================== --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">

        <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Statistik kategori keluhan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Sebaran keluhan yang masuk berdasarkan kategori.</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live
                </span>
            </div>

            <p x-show="noCategoryData"
               @if ($categoryCounts->sum() > 0) x-cloak @endif
               class="mt-5 rounded-2xl border border-dashed border-purple-200 p-5 text-center text-xs text-slate-500 dark:border-purple-900/40 dark:text-slate-400">
                Belum ada data keluhan.
            </p>

            <div x-show="hasCategoryData"
                 @if ($categoryCounts->sum() === 0) x-cloak @endif
                 class="mt-5 space-y-3.5">
                @foreach ($categoryCounts as $key => $count)
                    @php
                        $meta = config("sapa.complaint_categories.{$key}", ['label' => ucfirst($key), 'color' => '#7C3AED']);
                        $catClass = array_key_exists($key, config('sapa.complaint_categories', [])) ? 'sapa-cat-' . $key : 'sapa-cat-default';
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                            <span class="font-semibold">{{ $meta['label'] }}</span>
                            <span class="font-bold text-slate-800 dark:text-slate-100" x-text="categoryCount('{{ $key }}')">{{ $count }}</span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-[#27273A]">
                            <div class="h-2 rounded-full transition-all duration-300 {{ $catClass }} sapa-cat-bar"
                                 :style="categoryBarStyle('{{ $key }}')"
                                 data-progress-width="{{ round($count / $totalCategory * 100) }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.182 15.182a4.5 4.5 0 01-6.364 0M21 12a9 9 0 11-18 0 9 9 0 0118 0zM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75s.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Statistik perasaan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Perasaan yang paling sering diceritakan siswa.</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live
                </span>
            </div>

            <p x-show="noFeelingData"
               @if ($feelingCounts->sum() > 0) x-cloak @endif
               class="mt-5 rounded-2xl border border-dashed border-purple-200 p-5 text-center text-xs text-slate-500 dark:border-purple-900/40 dark:text-slate-400">
                Belum ada data perasaan.
            </p>

            <div x-show="hasFeelingData"
                 @if ($feelingCounts->sum() === 0) x-cloak @endif
                 class="mt-5 grid gap-2.5 sm:grid-cols-2">
                @foreach ($feelingCounts as $key => $count)
                    @php
                        $meta = config("sapa.feelings.{$key}", ['label' => ucfirst($key), 'emoji' => '•']);
                        $bg = $feelingBg[$key] ?? 'bg-purple-50 dark:bg-purple-950/40';
                    @endphp
                    <div class="flex items-center gap-3 rounded-2xl border border-purple-100 px-3 py-2 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-300">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $bg }}">
                            <img src="{{ asset('assets/emotions/emotion-'.$key.'.png') }}"
                                 alt="Logo perasaan {{ $meta['label'] }}"
                                 class="h-7 w-7 object-contain"
                                 loading="lazy">
                        </span>
                        <span class="w-16 shrink-0 font-semibold text-slate-700 dark:text-slate-200">{{ $meta['label'] }}</span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-[#27273A]">
                            <div class="h-2 rounded-full bg-[#A855F7] transition-all duration-300"
                                 :style="feelingBarStyle('{{ $key }}')"
                                 data-progress-width="{{ round($count / $totalFeeling * 100) }}"></div>
                        </div>
                        <span class="w-6 text-right font-bold text-slate-800 dark:text-slate-100" x-text="feelingCount('{{ $key }}')">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================================
         5. PESAN MOTIVASI
    ====================================================================== --}}
    <section x-data="togglePanel" class="rounded-[1.75rem] border border-purple-100 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Pesan Motivasi</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Pesan singkat yang tampil di halaman Beranda (Pesan untuk Jiwa).</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ $routeMotivasi }}"
                   class="hidden items-center gap-1 rounded-xl border border-purple-200 bg-white px-3 py-1.5 text-xs font-bold text-[#7C3AED] transition-colors hover:bg-purple-50 sm:inline-flex dark:border-purple-800 dark:bg-transparent dark:text-purple-300">
                    Kelola Semua
                </a>
                <button type="button"
                        @click="toggle"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-purple-700">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Pesan</span>
                </button>
            </div>
        </div>

        <div x-show="open"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="mt-5">
            @if ($routeMotivStore)
                <form method="POST" action="{{ $routeMotivStore }}" class="space-y-3">
                    @csrf
                    <textarea name="content" rows="3" required maxlength="1000"
                              placeholder="Tuliskan pesan motivasi untuk para siswa... (maks. 1000 karakter)"
                              class="w-full resize-none rounded-2xl border border-purple-200 bg-[#F7F4FC] px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white dark:placeholder-slate-500"></textarea>
                    @error('content')
                        <p class="text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="close"
                                class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                            Batal
                        </button>
                        <button type="submit"
                                class="rounded-xl bg-[#7C3AED] px-5 py-2 text-xs font-bold text-white hover:bg-purple-700">
                            Kirim Pesan
                        </button>
                    </div>
                </form>
            @else
                <p class="text-xs text-slate-500 dark:text-slate-400">Route motivasi belum tersedia.</p>
            @endif
        </div>

        @if ($recentMotivations->isNotEmpty())
            <div class="mt-5 grid gap-3 lg:grid-cols-3">
                @foreach ($recentMotivations->take(3) as $motiv)
                    <div class="flex items-start justify-between gap-3 rounded-2xl border border-purple-100 bg-[#F7F4FC]/80 p-4 dark:border-purple-900/30 dark:bg-purple-950/15">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-[#7C3AED] text-white">
                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="line-clamp-3 text-xs font-medium leading-relaxed text-slate-700 dark:text-slate-200">{{ $motiv->content }}</p>
                                <p class="mt-1 text-[10px] text-slate-400">
                                    {{ $motiv->source_type === 'system' ? 'Bawaan sistem' : ($motiv->author?->name ?? 'Guru BK') }}
                                    &middot; {{ $motiv->created_at?->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                        @if ($motiv->source_type !== 'system')
                            <form method="POST" action="{{ route('counselor.motivations.destroy', $motiv) }}"
                                  data-confirm="Hapus pesan motivasi ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="shrink-0 rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                        title="Hapus pesan">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                    </svg>
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($recentMotivations->count() > 3)
                <div class="mt-3 text-center">
                    <a href="{{ $routeMotivasi }}" class="text-xs font-bold text-[#7C3AED] hover:underline dark:text-purple-400">
                        Lihat semua {{ $recentMotivations->count() }} pesan &rarr;
                    </a>
                </div>
            @endif
        @else
            <div class="mt-5 rounded-2xl border border-dashed border-purple-200 p-6 text-center dark:border-purple-900/40">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Belum ada pesan motivasi.</p>
                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">Klik "Tambah Pesan" untuk mulai menginspirasi siswa.</p>
            </div>
        @endif
    </section>

</div>
@endsection
