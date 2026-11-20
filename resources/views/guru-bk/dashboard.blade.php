@extends('layouts.bk-dashboard')

@section('title', 'Dashboard Guru BK — SAPA JIWA')
@section('header_title', 'Dashboard Guru BK')
@section('header_subtitle', 'Selamat datang kembali! Mari hadir dan mendengarkan cerita para siswa.')

@section('content')
@php
    $totalStudentsVal    = $totalStudents ?? 0;
    $totalPercakapanVal  = $activeAssignments ?? 0;
    $belumDibacaVal      = $unreadMessages ?? 0;
    $pesanMendesakVal    = $urgentComplaints ?? 0;

    $recentConversations  = $recentConversations ?? collect();
    $unreadByConversation = $unreadByConversation ?? collect();
    $urgentComplaintList  = $urgentComplaintList ?? collect();

    // Pesan motivasi terbaru untuk panel quick-add
    $recentMotivations = $recentMotivations ?? collect();

    // Statistik keluhan per kategori dan perasaan siswa
    $categoryCounts = $categoryCounts ?? collect();
    $feelingCounts  = $feelingCounts ?? collect();
    $totalCategory  = max(1, $categoryCounts->sum());
    $totalFeeling   = max(1, $feelingCounts->sum());

    $routePercakapanAll = Route::has('counselor.conversations.index') ? route('counselor.conversations.index') : '#';
    $routeKeluhan       = Route::has('counselor.complaints.index') ? route('counselor.complaints.index') : '#';
    $routeKeluhanPrioritas = Route::has('counselor.complaints.index') ? route('counselor.complaints.index', ['urgent' => 1]) : '#';
    $routeMotivasi      = Route::has('counselor.motivations.index') ? route('counselor.motivations.index') : '#';
    $routeMotivStore    = Route::has('counselor.motivations.store') ? route('counselor.motivations.store') : null;

    $assetBase    = 'assets/pages/dashboard/guru bk/fiks/';
    $assetProfile = 'assets/pages/profile/guru bk/';
    $guruAvatar   = asset($assetProfile . 'gambar_guru.png');
    $guruAvatar2  = asset($assetProfile . 'gambar_guru_2.png');
    $studentAvatarFallback = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');

    // Helper: avatar siswa. Belum ada kolom foto per siswa, jadi gunakan
    // ilustrasi profil siswa resmi sebagai fallback.
    $studentAvatar = function ($student) use ($studentAvatarFallback) {
        $photo = $student?->profile_photo_path ?? $student?->avatar ?? null;

        return $photo ? asset('storage/' . ltrim($photo, '/')) : $studentAvatarFallback;
    };

    $quote = $recentMotivations->first()?->content
        ?? 'Ketika kamu mendengarkan dengan hati, setiap cerita berarti.';

    $complaintCategories = config('sapa.complaint_categories', []);
@endphp

<div class="space-y-6 sm:space-y-8">

    {{-- =====================================================================
         1. EMPAT CARD STATISTIK UTAMA
    ====================================================================== --}}
    <section aria-label="Statistik Utama" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        {{-- Card 1: Total Siswa Terdaftar (UNGU) --}}
        <div class="group relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-br from-[#EDE5FA] to-white p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1C2A] dark:to-purple-950/30">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-white/70 p-1.5 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'siswa_terdafatar.png') }}" alt="Siswa Terdaftar" class="h-full w-full object-contain">
                </div>
                <span class="rounded-full bg-white/80 px-2.5 py-1 text-[11px] font-semibold text-purple-700 dark:bg-white/10 dark:text-purple-200">Data Aktif</span>
            </div>
            <div class="mt-4">
                <p class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white font-heading">{{ $totalStudentsVal }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-300">Total Siswa Terdaftar</p>
            </div>
        </div>

        {{-- Card 2: Total Percakapan (HIJAU) --}}
        <div class="group relative overflow-hidden rounded-3xl border border-emerald-200/80 bg-gradient-to-br from-[#DDF3D2] to-white p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-emerald-900/50 dark:from-[#1C1C2A] dark:to-emerald-950/25">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-white/70 p-1.5 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'total_percakapan.png') }}" alt="Total Percakapan" class="h-full w-full object-contain">
                </div>
                <span class="rounded-full bg-white/80 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 dark:bg-white/10 dark:text-emerald-300">Ruang Cerita</span>
            </div>
            <div class="mt-4">
                <p class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white font-heading">{{ $totalPercakapanVal }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-300">Jumlah Percakapan aktif</p>
            </div>
        </div>

        {{-- Card 3: Pesan Belum Dibaca (UNGU) --}}
        <div class="group relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-br from-[#EDE5FA] to-white p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1C2A] dark:to-purple-950/30">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-white/70 p-1.5 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'belum_dibaca.png') }}" alt="Belum Dibaca" class="h-full w-full object-contain">
                </div>
                <span class="rounded-full bg-white/80 px-2.5 py-1 text-[11px] font-semibold text-purple-700 dark:bg-white/10 dark:text-purple-200">Menunggu Respon</span>
            </div>
            <div class="mt-4">
                <p class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white font-heading">{{ $belumDibacaVal }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-600 dark:text-slate-300">Pesan belum dibaca</p>
            </div>
        </div>

        {{-- Card 4: Pesan Mendesak (MERAH) --}}
        <div class="group relative overflow-hidden rounded-3xl border border-rose-200/90 bg-gradient-to-br from-rose-100/85 to-white p-5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-rose-900/60 dark:from-[#1C1C2A] dark:to-rose-950/35">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-white/70 p-1.5 shadow-sm dark:bg-white/10">
                    <img src="{{ asset($assetBase . 'pesan_mendesak.png') }}" alt="Pesan Mendesak" class="h-full w-full object-contain">
                </div>
                <span class="rounded-full bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white">Prioritas</span>
            </div>
            <div class="mt-4">
                <p class="text-3xl font-extrabold tracking-tight text-rose-700 dark:text-rose-400 font-heading">{{ $pesanMendesakVal }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-700 dark:text-slate-300">Pesan Mendesak</p>
            </div>
        </div>

    </section>

    {{-- =====================================================================
         2. HERO BANNER — Heading Guru BK & Ilustrasi
    ====================================================================== --}}
    <section>
        <div class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-br from-[#EDE5FA]/80 via-white to-purple-50/60 dark:border-purple-900/50 dark:from-[#1C1C2A] dark:via-[#1C1C2A] dark:to-purple-950/30">
            <div class="grid grid-cols-1 items-stretch lg:grid-cols-12">

                {{-- Konten teks kiri --}}
                <div class="p-6 sm:p-8 lg:col-span-7">
                    {{-- Heading image --}}
                    <div class="mb-4">
                        <img src="{{ asset($assetProfile . 'heading_guru_bk.png') }}"
                             alt="SAPA JIWA Guru BK"
                             class="h-14 w-auto object-contain"
                             onerror="this.style.display='none'">
                    </div>

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-3 py-1 text-[11px] font-bold text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                        </svg>
                        Pengingat Empati
                    </span>

                    <h2 class="mt-3 text-2xl font-extrabold leading-snug text-slate-900 dark:text-white font-heading sm:text-3xl">
                        Luangkan Waktu untuk Mendengarkan
                    </h2>

                    <p class="mt-3 max-w-lg text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        Setiap cerita siswa memiliki arti. Hadir, dengarkan dengan penuh empati, dan bantu mereka menemukan langkah yang tepat menuju kesejahteraan jiwa.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ $routePercakapanAll }}"
                           class="inline-flex items-center gap-2 rounded-2xl bg-[#7C3AED] px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-purple-600/30 transition-all hover:bg-purple-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                            </svg>
                            Buka Percakapan
                        </a>
                        <a href="{{ $routeKeluhan }}"
                           class="inline-flex items-center gap-2 rounded-2xl border border-purple-300 bg-white px-5 py-2.5 text-sm font-bold text-[#7C3AED] transition-all hover:bg-purple-50 dark:border-purple-700 dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-purple-950/40">
                            Daftar Keluhan
                        </a>
                    </div>
                </div>

                {{-- Ilustrasi kanan: 2 foto Guru BK berjilbab (bulat) + heading samping --}}
                <div class="relative hidden items-end justify-end pb-2 pr-4 pt-6 lg:col-span-5 lg:flex">
                    {{-- heading samping sebagai latar --}}
                    <img src="{{ asset($assetBase . 'heading samping daftar penagan.png') }}"
                         alt=""
                         aria-hidden="true"
                         class="absolute right-0 bottom-0 h-56 w-auto object-contain opacity-20 dark:opacity-10"
                         onerror="this.style.display='none'">

                    {{-- gambar_guru_2.png (lingkaran kedua, lebih kecil) --}}
                    <div class="absolute right-24 bottom-2 h-28 w-28 overflow-hidden rounded-full border-4 border-white bg-[#EDE5FA] shadow-xl dark:border-[#1C1C2A] dark:bg-purple-950/60">
                        <img src="{{ $guruAvatar2 }}"
                             alt="Ilustrasi Guru BK"
                             class="h-full w-full object-cover"
                             onerror="this.parentElement.style.display='none'">
                    </div>

                    {{-- gambar_guru.png (lingkaran utama) --}}
                    <div class="relative z-10 h-44 w-44 overflow-hidden rounded-full border-4 border-white bg-[#EDE5FA] shadow-xl dark:border-[#1C1C2A] dark:bg-purple-950/60">
                        <img src="{{ $guruAvatar }}"
                             alt="Guru BK berjilbab"
                             class="h-full w-full object-cover object-top"
                             onerror="this.parentElement.style.display='none'">
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- =====================================================================
         3. KATA KATA MOTIVASI (Fitur Tambah + Daftar)
    ====================================================================== --}}
    <section x-data="{ showForm: false }" class="rounded-3xl border border-purple-200/80 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white font-heading">Kata-Kata Motivasi</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Pesan motivasi dari Guru BK yang tampil di halaman beranda siswa.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $routeMotivasi }}"
                   class="hidden sm:inline-flex items-center gap-1 rounded-xl border border-purple-200 bg-white px-3 py-1.5 text-xs font-bold text-[#7C3AED] transition-colors hover:bg-purple-50 dark:border-purple-800 dark:bg-transparent dark:text-purple-300">
                    Kelola Semua
                </a>
                <button type="button"
                        @click="showForm = !showForm"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#7C3AED] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-purple-700">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Pesan</span>
                </button>
            </div>
        </div>

        {{-- Form Tambah Pesan (collapsed by default) --}}
        <div x-show="showForm"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             style="display: none;"
             class="mt-5">
            @if ($routeMotivStore)
                <form method="POST" action="{{ $routeMotivStore }}" class="space-y-3">
                    @csrf
                    <textarea name="content" rows="3" required maxlength="1000"
                              placeholder="Tuliskan pesan motivasi untuk para siswa... (maks. 1000 karakter)"
                              class="w-full resize-none rounded-2xl border border-purple-200 bg-[#F8F6FC] px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white dark:placeholder-slate-500"></textarea>
                    @error('content')
                        <p class="text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showForm = false"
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

        {{-- Daftar Motivasi Terbaru --}}
        @if (session('status'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-[#DDF3D2]/60 px-4 py-2.5 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($recentMotivations->isNotEmpty())
            <div class="mt-5 space-y-3">
                @foreach ($recentMotivations->take(3) as $motiv)
                    <div class="flex items-start justify-between gap-3 rounded-2xl border border-purple-100 bg-[#EDE5FA]/30 p-4 dark:border-purple-900/30 dark:bg-purple-950/15">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-[#7C3AED] text-white">
                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium leading-relaxed text-slate-700 dark:text-slate-200 line-clamp-2">{{ $motiv->content }}</p>
                                <p class="mt-1 text-[10px] text-slate-400">
                                    {{ $motiv->source_type === 'system' ? 'Bawaan sistem' : ($motiv->author?->name ?? 'Guru BK') }}
                                    &middot; {{ $motiv->created_at?->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                        @if ($motiv->source_type !== 'system')
                            <form method="POST" action="{{ route('counselor.motivations.destroy', $motiv) }}"
                                  onsubmit="return confirm('Hapus pesan motivasi ini?')">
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

                @if ($recentMotivations->count() > 3)
                    <div class="text-center">
                        <a href="{{ $routeMotivasi }}" class="text-xs font-bold text-[#7C3AED] hover:underline dark:text-purple-400">
                            Lihat semua {{ $recentMotivations->count() }} pesan →
                        </a>
                    </div>
                @endif
            </div>
        @else
            <div class="mt-5 rounded-2xl border border-dashed border-purple-200 p-6 text-center dark:border-purple-900/40">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Belum ada pesan motivasi.</p>
                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">Klik "Tambah Pesan" untuk mulai menginspirasi siswa.</p>
            </div>
        @endif
    </section>

    {{-- =====================================================================
         4. DAFTAR PENANGANAN PRIORITAS
         Avatar memakai ilustrasi profil siswa (fallback resmi).
    ====================================================================== --}}
    <section class="rounded-3xl border border-rose-200/80 bg-white p-5 shadow-xs sm:p-6 dark:border-rose-900/40 dark:bg-[#1C1C2A]">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white font-heading">Perlu Perhatian Segera</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Daftar penanganan dari keluhan yang ditandai prioritas oleh siswa.</p>
                </div>
            </div>
            <a href="{{ $routeKeluhanPrioritas }}"
               class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-50 dark:border-rose-900/50 dark:bg-transparent dark:text-rose-300 dark:hover:bg-rose-950/30">
                <span>Lihat Semua</span>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        @if ($urgentComplaintList->isEmpty())
            <div class="mt-5 rounded-2xl border border-dashed border-rose-200 p-6 text-center dark:border-rose-900/40">
                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Tidak ada keluhan prioritas saat ini.</p>
                <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">Tetap pantau percakapan siswa secara berkala.</p>
            </div>
        @else
            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($urgentComplaintList as $complaint)
                    @php
                        $student = $complaint->student;
                        $studentName = $student?->name ?? 'Siswa';
                        $className = $student?->roster?->schoolClass?->class_name;
                        $categoryLabel = $complaintCategories[$complaint->category]['label'] ?? ucfirst($complaint->category);
                    @endphp
                    <a href="{{ route('counselor.complaints.show', $complaint) }}"
                       class="group flex flex-col justify-between rounded-2xl border border-rose-100 bg-rose-50/40 p-4 transition-all hover:-translate-y-0.5 hover:border-rose-300 hover:shadow-md dark:border-rose-900/30 dark:bg-rose-950/15 dark:hover:border-rose-800">
                        <div class="flex items-center gap-3">
                            <div class="h-11 w-11 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A]">
                                <img src="{{ $studentAvatar($student) }}"
                                     alt="Foto profil {{ $studentName }}"
                                     class="h-full w-full object-cover object-top"
                                     onerror="this.src='{{ $studentAvatarFallback }}'">
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-900 group-hover:text-rose-700 dark:text-white dark:group-hover:text-rose-300">{{ $studentName }}</p>
                                <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">Kelas {{ $className ?? '—' }}</p>
                            </div>
                        </div>

                        <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $complaint->content }}</p>

                        <div class="mt-3 flex items-center justify-between gap-2">
                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">{{ $categoryLabel }}</span>
                            <span class="text-[10px] text-slate-400">{{ $complaint->created_at?->diffForHumans() }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- =====================================================================
         5. STATISTIK KELUHAN PER KATEGORI & PERASAAN
    ====================================================================== --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- Statistik kategori keluhan --}}
        <div class="rounded-3xl border border-purple-200/80 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white font-heading">Statistik kategori keluhan</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Sebaran keluhan yang masuk berdasarkan kategori.</p>
                </div>
            </div>

            @if ($categoryCounts->sum() === 0)
                <p class="mt-5 rounded-2xl border border-dashed border-purple-200 p-5 text-center text-xs text-slate-500 dark:border-purple-900/40 dark:text-slate-400">
                    Belum ada data keluhan.
                </p>
            @else
                <div class="mt-5 space-y-3.5">
                    @foreach ($categoryCounts as $key => $count)
                        @php
                            $meta = config("sapa.complaint_categories.{$key}", ['label' => ucfirst($key), 'color' => '#7C3AED']);
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300">
                                <span class="font-semibold">{{ $meta['label'] }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100">{{ $count }}</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-[#27273A]">
                                <div class="h-2 rounded-full transition-all"
                                     style="width: {{ round($count / $totalCategory * 100) }}%; background-color: {{ $meta['color'] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Statistik perasaan siswa --}}
        <div class="rounded-3xl border border-purple-200/80 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.182 15.182a4.5 4.5 0 01-6.364 0M21 12a9 9 0 11-18 0 9 9 0 0118 0zM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75s.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white font-heading">Statistik perasaan siswa</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Perasaan yang paling sering diceritakan siswa.</p>
                </div>
            </div>

            @if ($feelingCounts->sum() === 0)
                <p class="mt-5 rounded-2xl border border-dashed border-purple-200 p-5 text-center text-xs text-slate-500 dark:border-purple-900/40 dark:text-slate-400">
                    Belum ada data perasaan.
                </p>
            @else
                <div class="mt-5 grid gap-2.5 sm:grid-cols-2">
                    @foreach ($feelingCounts as $key => $count)
                        @php
                            $meta = config("sapa.feelings.{$key}", ['label' => ucfirst($key), 'emoji' => '•']);
                        @endphp
                        <div class="flex items-center gap-3 rounded-2xl border border-purple-100 px-3 py-2.5 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-300">
                            <span class="w-20 shrink-0 font-semibold">{{ $meta['emoji'] }} {{ $meta['label'] }}</span>
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-[#27273A]">
                                <div class="h-2 rounded-full bg-[#A855F7]" style="width: {{ round($count / $totalFeeling * 100) }}%;"></div>
                            </div>
                            <span class="w-6 text-right font-bold text-slate-800 dark:text-slate-100">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- =====================================================================
         6. PERCAKAPAN TERBARU & QUOTE
    ====================================================================== --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">

        {{-- Daftar Percakapan Terbaru --}}
        <div class="rounded-3xl border border-purple-200/80 bg-white p-5 shadow-xs sm:p-6 lg:col-span-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                        </svg>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white font-heading">Percakapan Terbaru</h2>
                </div>
                <a href="{{ $routePercakapanAll }}"
                   class="inline-flex items-center gap-1 text-xs font-bold text-[#7C3AED] transition-colors hover:text-purple-700 dark:text-purple-400">
                    <span>Lihat Semua</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>

            @if ($recentConversations->isEmpty())
                <div class="mt-5 rounded-2xl border border-dashed border-slate-200 p-8 text-center dark:border-slate-800">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada percakapan</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Daftar muncul setelah siswa mengirim keluhan dan memilih Anda sebagai Guru BK.</p>
                </div>
            @else
                <ul class="mt-5 divide-y divide-slate-100 dark:divide-slate-800/80">
                    @foreach ($recentConversations as $conv)
                        @php
                            $unread   = (int) ($unreadByConversation[$conv->conversation_id] ?? 0);
                            $sName    = $conv->student?->name ?? 'Siswa';
                            $sAvatar  = $studentAvatar($conv->student);
                        @endphp
                        <li class="flex items-center gap-3.5 py-3.5 first:pt-0 last:pb-0">

                            {{-- Avatar siswa memakai ilustrasi profil siswa resmi --}}
                            <div class="relative shrink-0">
                                <div class="h-11 w-11 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                                    <img src="{{ $sAvatar }}"
                                         alt="Foto profil {{ $sName }}"
                                         class="h-full w-full object-cover object-top"
                                         onerror="this.src='{{ $studentAvatarFallback }}'">
                                </div>
                                @if ($unread > 0)
                                    <span class="absolute -top-0.5 -right-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-rose-500 text-[9px] font-bold text-white">
                                        {{ $unread > 9 ? '9+' : $unread }}
                                    </span>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <a href="{{ route('counselor.conversations.show', $conv) }}"
                                   class="block truncate text-sm font-semibold text-slate-800 hover:text-[#7C3AED] dark:text-slate-100 dark:hover:text-purple-300">
                                    {{ $sName }}
                                </a>
                                <p class="truncate text-[11px] text-slate-400">
                                    Aktivitas terakhir {{ $conv->updated_at?->diffForHumans() }}
                                </p>
                            </div>

                            <a href="{{ route('counselor.conversations.show', $conv) }}"
                               class="shrink-0 inline-flex items-center gap-1.5 rounded-xl {{ $unread > 0 ? 'bg-rose-600 hover:bg-rose-700' : 'bg-[#7C3AED] hover:bg-purple-700' }} px-3 py-1.5 text-xs font-bold text-white transition-colors">
                                <span>{{ $unread > 0 ? 'Balas' : 'Buka' }}</span>
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-5 rounded-2xl bg-purple-50/60 p-3 text-[11px] leading-relaxed text-slate-600 dark:bg-purple-950/20 dark:text-slate-300">
                    Isi pesan siswa bersifat rahasia. Anda hanya dapat membaca pesan pada periode penugasan Anda.
                </p>
            @endif
        </div>

        {{-- Quote / Motivasi Panel --}}
        <div class="relative flex flex-col justify-between overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-b from-[#EDE5FA] via-purple-50 to-white p-6 shadow-xs lg:col-span-4 dark:border-purple-900/50 dark:from-[#1C1C2A] dark:via-[#1C1C2A] dark:to-purple-950/35">
            {{-- Foto Guru BK berjilbab sebagai ilustrasi --}}
            <div class="mb-4 flex justify-center">
                <div class="h-24 w-24 overflow-hidden rounded-full border-4 border-white bg-[#EDE5FA] shadow-lg dark:border-[#1C1C2A] dark:bg-purple-950/60">
                    <img src="{{ $guruAvatar }}"
                         alt="Guru BK berjilbab"
                         class="h-full w-full object-cover object-top"
                         onerror="this.parentElement.classList.add('bg-[#EDE5FA]'); this.style.display='none';">
                </div>
            </div>

            <div>
                <div class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-[#7C3AED] text-white shadow-xs">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/>
                    </svg>
                </div>

                <p class="mt-4 text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-300">Pesan untuk siswa</p>

                <blockquote class="mt-1.5 line-clamp-5 text-base font-extrabold leading-relaxed text-slate-900 dark:text-white font-heading">
                    &ldquo;{{ $quote }}&rdquo;
                </blockquote>

                <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Kehadiran seorang Guru BK yang tulus dapat mengubah hidup seorang siswa.
                </p>
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-purple-200/70 pt-4 dark:border-slate-800">
                <span class="text-xs font-semibold text-purple-800 dark:text-purple-300">SAPA JIWA &bull; Guru BK</span>
                <span class="inline-flex h-2.5 w-2.5 rounded-full bg-[#C5F36A]"></span>
            </div>
        </div>

    </section>

</div>
@endsection
