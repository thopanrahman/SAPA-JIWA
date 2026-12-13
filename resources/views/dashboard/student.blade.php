@extends('layouts.dashboard')

@section('title', 'Dashboard — SAPA JIWA')

@section('content')
@php
    $routeTulisKeluhan = route('student.complaints.create');
    $routeKenali = route('kenali-perasaan');
    $routePercakapanSiswa = route('student.conversation.show');
    $studentAvatar = auth()->user() ? auth()->user()->avatarUrl() : asset('assets/pages/profile/siswa/fiks/avatar siswa.png');
    $guruAvatar = asset('assets/pages/profile/guru bk/gambar_guru.webp');
    $guruAvatarFallback = asset('assets/pages/profile/guru bk/gambar_guru.png');
@endphp

<div class="space-y-8">

    {{-- =================================================================
         1. HERO SECTION DASHBOARD (HEADING)
         Aset: heading_profile_siswa.png
         Klik "Mulai Bercerita" langsung ke halaman tulis keluhan saya
    ================================================================== --}}
    <section aria-label="Sapaan Siswa" class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE8F8] via-[#F2EDFB] to-[#E3D9F6] shadow-sm transition-all duration-300 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1829] dark:via-[#1F1A2F] dark:to-[#221B35]">
        <a href="{{ $routeTulisKeluhan }}" 
           class="group block relative w-full focus:outline-none focus:ring-2 focus:ring-purple-500 rounded-3xl overflow-hidden"
           title="Mulai Bercerita — Tulis Keluhan Saya">
            <img src="{{ asset('assets/pages/dashboard/siswa/fiks/heading_profile_siswa.webp') }}"
                 data-img-fallback-src="{{ asset('assets/pages/dashboard/siswa/fiks/heading_profile_siswa.png') }}"
                 alt="Bagaimana kabarmu hari ini? Tak apa jika hari ini terasa berbeda. Kamu selalu punya ruang untuk bercerita. Mulai Bercerita"
                 class="w-full h-auto object-cover rounded-3xl transition-transform duration-300 group-hover:scale-[1.008]"
                 loading="eager"
                 data-img-fallback-sibling="flex">

            {{-- Fallback jika aset gambar tidak dapat dimuat --}}
            <div class="sapa-initially-hidden p-6 sm:p-10 flex flex-col lg:flex-row items-center justify-between gap-8">
                <div class="max-w-xl">
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                        Bagaimana kabarmu hari ini?
                    </h1>
                    <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg dark:text-slate-300">
                        Tak apa jika hari ini terasa berbeda. Kamu selalu punya ruang untuk bercerita.
                    </p>
                    <div class="mt-6">
                        <span class="inline-flex items-center gap-2 rounded-2xl bg-purple-600 px-7 py-3.5 text-base font-bold text-white shadow-md shadow-purple-600/25 transition-colors hover:bg-purple-700">
                            <span>Mulai Bercerita</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </span>
                    </div>
                </div>
            </div>
        </a>
    </section>

    {{-- =================================================================
         2. RINGKASAN IDENTITAS AKUN
         Menampilkan data akun dan data roster resmi bila akun tertaut.
    ================================================================== --}}
    <section aria-label="Ringkasan Pendampingan" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Identitas akun --}}
        <div class="rounded-3xl border border-purple-200/80 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3">
                <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60">
                    <img src="{{ $studentAvatar }}"
                         alt="Foto profil {{ $roster?->student_name ?? auth()->user()?->name ?? 'Pengguna' }}"
                         class="h-full w-full object-cover object-top">
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Identitas Akun</p>
                    <p class="truncate text-sm font-bold text-slate-900 dark:text-white">
                        {{ $roster?->student_name ?? auth()->user()?->name ?? 'Pengguna SAPA JIWA' }}
                    </p>
                </div>
            </div>

            <dl class="mt-4 space-y-2 border-t border-purple-100 pt-3 text-xs dark:border-slate-800">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400">Peran</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ $roleLabel ?? 'Siswa' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400">Email</dt>
                    <dd class="max-w-[65%] truncate font-semibold text-slate-800 dark:text-slate-100">{{ auth()->user()?->email ?? '—' }}</dd>
                </div>
                @if ($roster)
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">Kelas</dt>
                        <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ $roster->schoolClass?->class_name ?? '—' }}</dd>
                    </div>
                @else
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">Cerita tersimpan</dt>
                        <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ $complaintCount ?? 0 }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Ruang cerita --}}
        <div class="rounded-3xl border border-purple-200/80 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Ruang Cerita</p>

            @if ($hasConversation)
                <div class="mt-3 flex items-center gap-3">
                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60">
                        <img src="{{ $guruAvatar }}"
                             data-img-fallback-src="{{ $guruAvatarFallback }}"
                             alt="Ilustrasi Ruang Cerita"
                             class="h-full w-full object-cover object-top">
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900 dark:text-white">Ruang ceritamu sudah terbuka</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Lanjutkan percakapan kapan saja</p>
                    </div>
                </div>
                <a href="{{ $routePercakapanSiswa }}"
                   class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[#7C3AED] px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-purple-700">
                    <span>Buka Ruang Chat</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            @else
                <div class="mt-3 rounded-2xl border border-dashed border-purple-200 p-4 text-center dark:border-purple-900/50">
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Belum ada cerita</p>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Tulis cerita pertamamu untuk membuka ruang chat.</p>
                </div>
                <a href="{{ $routePercakapanSiswa }}"
                   class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-2xl border border-purple-200 px-4 py-2.5 text-xs font-bold text-[#7C3AED] transition-colors hover:bg-purple-50 dark:border-purple-800/60 dark:text-purple-300 dark:hover:bg-purple-950/40">
                    <span>Buka Ruang Chat</span>
                </a>
            @endif
        </div>

        {{-- Status pesan --}}
        <div class="rounded-3xl border border-purple-200/80 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Status Pesan</p>
            <div class="mt-3 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Pesan belum dibaca</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white font-heading">{{ $chatUnreadCount ?? 0 }}</p>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl {{ ($chatUnreadCount ?? 0) > 0 ? 'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                    </svg>
                </div>
            </div>
            <a href="{{ $routePercakapanSiswa }}" class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-[#7C3AED] hover:underline dark:text-purple-300">
                <span>Lihat percakapan</span>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>
    </section>

    {{-- =================================================================
         3. MENU AKSES CEPAT (2 KARTU: KENALI PERASAAN & RUANG CERITA)
         Semua tombol berwarna ungu atau putih, tanpa elemen hijau.
    ================================================================== --}}
    <section aria-label="Akses Cepat" class="grid grid-cols-1 gap-6 md:grid-cols-2">
        
        {{-- KARTU 1: KENALI PERASAAN (CONTAINER UNGU) --}}
        <a href="{{ $routeKenali }}" 
           class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-[#E9D5FF] bg-gradient-to-br from-[#F5EEFF] via-[#FAF5FF] to-[#EDE4FA] p-7 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-purple-400 hover:shadow-xl hover:shadow-purple-500/10 dark:border-purple-900/60 dark:bg-gradient-to-br dark:from-[#1E182E] dark:via-[#1A1528] dark:to-[#161222] dark:hover:border-purple-700">
            
            {{-- Hiasan Glow Lingkaran Lembut --}}
            <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-purple-300/25 blur-xl dark:bg-purple-800/20"></div>

            <div>
                {{-- Logo Kenali Perasaan --}}
                <div class="mb-5 inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-white/80 p-2 shadow-xs ring-1 ring-purple-200/70 transition-transform duration-300 group-hover:scale-105 dark:bg-purple-950/40 dark:ring-purple-800/60">
                    <img src="{{ asset('assets/pages/dashboard/siswa/fiks/logo kenali perasaan.png') }}" 
                         alt="Logo Kenali Perasaan" 
                         class="h-full w-full object-contain">
                </div>

                {{-- Judul & Deskripsi --}}
                <h3 class="font-heading text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Kenali Perasaan
                </h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600 dark:text-purple-200/80">
                    Yuk, pahami apa yang sedang kamu rasakan.
                </p>
            </div>

            {{-- Tombol Aksi Buka (Warna Ungu) --}}
            <div class="mt-6 flex items-center gap-2 pt-2 text-sm font-bold text-purple-600 transition-colors group-hover:text-purple-700 dark:text-purple-400 dark:group-hover:text-purple-300">
                <span>Buka</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-purple-600/10 transition-transform duration-300 group-hover:translate-x-1 group-hover:bg-purple-600 group-hover:text-white dark:bg-purple-500/20">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            </div>
        </a>

        {{-- KARTU 2: RUANG CERITA (CONTAINER UNGU/PUTIH ELEGAN - BEBAS ELEMEN HIJAU) --}}
        <a href="{{ $routeTulisKeluhan }}" 
           class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-br from-[#FAF5FF] via-white to-[#F3E8FF] p-7 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-purple-400 hover:shadow-xl hover:shadow-purple-500/10 dark:border-purple-900/60 dark:bg-gradient-to-br dark:from-[#1E182E] dark:via-[#1A1528] dark:to-[#161222] dark:hover:border-purple-700">
            
            {{-- Hiasan Glow Lingkaran Lembut --}}
            <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-purple-300/25 blur-xl dark:bg-purple-800/20"></div>

            <div>
                {{-- Logo Ruang Cerita --}}
                <div class="mb-5 inline-flex h-16 w-20 items-center justify-center rounded-2xl bg-white/80 p-2 shadow-xs ring-1 ring-purple-200/70 transition-transform duration-300 group-hover:scale-105 dark:bg-purple-950/40 dark:ring-purple-800/60">
                    <img src="{{ asset('assets/pages/dashboard/siswa/fiks/logo ruang cerita.png') }}" 
                         alt="Logo Ruang Cerita" 
                         class="h-full w-full object-contain">
                </div>

                {{-- Judul & Deskripsi --}}
                <h3 class="font-heading text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Ruang Cerita
                </h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600 dark:text-purple-200/80">
                    Ceritakan hal yang ingin kamu sampaikan di ruang pribadimu.
                </p>
            </div>

            {{-- Tombol Aksi Buka (Warna Ungu) --}}
            <div class="mt-6 flex items-center gap-2 pt-2 text-sm font-bold text-purple-600 transition-colors group-hover:text-purple-700 dark:text-purple-400 dark:group-hover:text-purple-300">
                <span>Mulai Tulis Cerita</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-purple-600/10 transition-transform duration-300 group-hover:translate-x-1 group-hover:bg-purple-600 group-hover:text-white dark:bg-purple-500/20">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            </div>
        </a>

    </section>

    {{-- =================================================================
         3. BODY BAWAH (RUANG CERITA SIAP MENDENGARKAN)
         Aset: body_bawah_profile _siswa.png
         Klik langsung mengarah ke halaman tulis keluhan
    ================================================================== --}}
    <section aria-label="Ruang Cerita" class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE8F8] via-[#F2EDFB] to-[#E3D9F6] shadow-sm transition-all duration-300 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1829] dark:via-[#1F1A2F] dark:to-[#221B35]">
        <a href="{{ $routeTulisKeluhan }}" 
           class="group block relative w-full focus:outline-none focus:ring-2 focus:ring-purple-500 rounded-3xl overflow-hidden"
           title="Ayo mulai bercerita di Ruang Cerita">
            <img src="{{ asset('assets/pages/dashboard/siswa/fiks/body_bawah_profile _siswa.webp') }}"
                 data-img-fallback-src="{{ asset('assets/pages/dashboard/siswa/fiks/body_bawah_profile _siswa.png') }}"
                 alt="Ruang Cerita Siap Mendengarkan - Kamu bisa bercerita kapan saja, baik tentang perasaan, masalah di sekolah, atau hal lainnya."
                 class="w-full h-auto object-cover rounded-3xl transition-transform duration-300 group-hover:scale-[1.008]"
                 loading="lazy"
                 data-img-fallback-sibling="flex">

            {{-- Fallback jika aset gambar tidak dapat dimuat --}}
            <div class="sapa-initially-hidden p-6 sm:p-8 flex flex-col justify-between">
                <div class="grid grid-cols-1 items-center gap-6 sm:grid-cols-12">
                    <div class="sm:col-span-8">
                        <div class="mb-3 inline-flex items-center gap-2 rounded-xl bg-purple-50 px-3 py-1 text-xs font-bold text-purple-700 dark:bg-purple-950/80 dark:text-purple-300">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" />
                            </svg>
                            Ruang Pribadi
                        </div>
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Ruang Cerita Siap Mendengarkan</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            Kamu bisa bercerita kapan saja, baik tentang perasaan, masalah di sekolah, atau hal lainnya.
                        </p>
                    </div>
                </div>
                <div class="mt-6 pt-4 border-t border-purple-100 dark:border-slate-800">
                    <span class="inline-flex items-center gap-2 rounded-2xl bg-purple-600 px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-purple-700">
                        <span>Ayo Mulai Bercerita</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </span>
                </div>
            </div>
        </a>
    </section>

</div>
@endsection
