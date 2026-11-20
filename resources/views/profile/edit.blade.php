@extends('layouts.dashboard')

@section('title', 'Profil Saya — SAPA JIWA MTs Muhammadiyah 1 Samarinda')

@section('content')
@php
    $user = Auth::user();
    // Mengambil relasi profil siswa aktual pada model User
    $roster = $user->roster ?? null;

    $namaSiswa    = $roster?->student_name ?? $user->name ?? 'Siswa SAPA JIWA';
    $emailSiswa   = $user->email ?? '-';
    $nisSiswa     = $roster?->nis ?? 'Belum terdata';
    $kelasSiswa   = $roster?->schoolClass?->class_name ?? 'Belum ditentukan';
    $tahunAjaran  = $roster?->schoolClass?->academic_year ?? config('sapa.academic_year', '2026/2027');
    $namaSekolah  = 'MTs Muhammadiyah 1 Samarinda';
    $isAktif      = ($user->is_active ?? true);

    // Path foto profil jika tersedia di storage
    $fotoProfil   = $user->avatar ?? $user->profile_photo_path ?? null;
    $fotoUrl      = $fotoProfil ? asset('storage/' . ltrim($fotoProfil, '/')) : null;

    // Pengecekan route backend aktual
    $hasPhotoRoute    = Route::has('profile.photo.update') || Route::has('profile.update');
    $hasPasswordRoute = Route::has('password.change.update') || Route::has('password.update');

    $routeDashboard = Route::has('student.dashboard') ? route('student.dashboard') : (Route::has('dashboard') ? route('dashboard') : url('/dashboard'));
@endphp

<div x-data="{
        openPhotoModal: false,
        openPasswordModal: {{ ($errors->any() && ($errors->has('current_password') || $errors->has('password') || $errors->updatePassword->any())) ? 'true' : 'false' }}
     }"
     class="space-y-8">

    {{-- =================================================================
         BREADCRUMB & NAVIGASI ATAS KONTEN
         Referensi: 11.png (Dashboard > Profil Saya)
    ================================================================== --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
            <a href="{{ $routeDashboard }}" class="inline-flex items-center gap-1.5 text-purple-700 transition-colors hover:text-purple-900 dark:text-purple-400 dark:hover:text-purple-300">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span>Dashboard</span>
            </a>
            <span class="text-slate-400">&gt;</span>
            <span class="font-semibold text-slate-900 dark:text-white">Profil Saya</span>
        </nav>

        <a href="{{ $routeDashboard }}"
           class="inline-flex items-center gap-2 rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-bold text-purple-700 shadow-2xs transition-colors hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-purple-950/50">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    {{-- Notifikasi Status Sukses dari Session Laravel --}}
    @if (session('status') === 'profile-updated' || session('status') === 'password-updated' || session('status') || session('success'))
        <div x-data="{ show: true }" x-show="show" x-transition
             class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-medium text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300">
            <div class="flex items-center gap-2.5">
                <svg class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>
                    {{ session('success') ?? (session('status') === 'password-updated' ? 'Kata sandi berhasil diperbarui.' : (session('status') === 'profile-updated' ? 'Informasi profil berhasil diperbarui.' : session('status'))) }}
                </span>
            </div>
            <button @click="show = false" class="text-emerald-600 hover:text-emerald-800 dark:text-emerald-400" aria-label="Tutup notifikasi">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
    @endif

    {{-- =================================================================
         1. HERO PROFIL
         Aset: heading_halaman profile.png (atau heading_profile_siswa.png)
         Referensi: 11.png (Judul "Profil Saya", deskripsi, ilustrasi siswa MTs)
    ================================================================== --}}
    <section aria-label="Banner Profil Saya" class="relative overflow-hidden rounded-3xl border border-purple-200/80 bg-gradient-to-r from-[#EDE8F8] via-[#F2EDFB] to-[#E3D9F6] shadow-sm transition-all duration-300 hover:shadow-md dark:border-purple-900/50 dark:from-[#1C1829] dark:via-[#1F1A2F] dark:to-[#221B35]">
        <img src="{{ asset('assets/pages/profile/siswa/fiks/heading_halaman profile.png') }}"
             alt="Profil Saya — Kenali dan kelola informasi akun akunmu di SAPA JIWA."
             class="w-full h-auto object-cover rounded-3xl transition-transform duration-300 hover:scale-[1.005]"
             loading="eager"
             onerror="this.src='{{ asset('assets/pages/dashboard/siswa/fiks/heading_profile_siswa.png') }}';">

        {{-- Fallback jika kedua gambar tidak dapat dimuat --}}
        <div style="display: none;" class="p-6 sm:p-9 flex flex-col lg:flex-row items-center justify-between gap-8">
            <div class="max-w-xl">
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                    Profil Saya
                </h1>
                <p class="mt-2.5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg dark:text-slate-300">
                    Kenali dan kelola informasi akunmu di SAPA JIWA.
                </p>
            </div>
        </div>
    </section>

    {{-- =================================================================
         2. BARIS CARD ATAS: INFORMASI PROFIL & INFORMASI AKADEMIK
         Referensi: 11.png (2 kolom berdampingan di desktop)
    ================================================================== --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- CARD 1: INFORMASI PROFIL --}}
        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-purple-950 dark:text-white">Informasi Profil</h2>
                </div>

                <div class="mt-6 flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                    {{-- Foto Profil & Tombol Ubah Foto --}}
                    <div class="flex flex-col items-center gap-3.5 shrink-0">
                        <div class="relative h-28 w-28 overflow-hidden rounded-full border-4 border-[#EDE5FA] bg-purple-100 shadow-sm ring-2 ring-purple-400/20 dark:border-purple-900/70 dark:bg-slate-800">
                            @if ($fotoUrl)
                                <img src="{{ $fotoUrl }}" alt="Foto profil {{ $namaSiswa }}" class="h-full w-full object-cover">
                            @else
                                <img src="{{ asset('assets/pages/profile/siswa/fiks/avatar siswa.png') }}"
                                     alt="Foto profil {{ $namaSiswa }}"
                                     class="h-full w-full object-cover object-top"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div style="display: none;" class="flex h-full w-full items-center justify-center bg-gradient-to-br from-purple-600 to-indigo-600 text-3xl font-extrabold text-white">
                                    {{ strtoupper(substr($namaSiswa, 0, 1)) }}
                                </div>
                            @endif
                        </div>

                        <button type="button"
                                @click="openPhotoModal = true"
                                class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-4 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                            </svg>
                            <span>Ubah Foto</span>
                        </button>
                    </div>

                    {{-- Detail Identitas Siswa --}}
                    <div class="flex-1 text-center sm:text-left">
                        <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white">
                            {{ $namaSiswa }}
                        </h3>

                        <div class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-[#DDF3D2] px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $isAktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>

                        <dl class="mt-5 space-y-2.5 text-sm">
                            <div class="flex items-center justify-center gap-2 sm:justify-start">
                                <dt class="flex items-center gap-1.5 font-semibold text-purple-800 dark:text-purple-300">
                                    <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                                    </svg>
                                    <span>NIS :</span>
                                </dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-300">{{ $nisSiswa }}</dd>
                            </div>

                            <div class="flex items-start justify-center gap-2 sm:justify-start">
                                <dt class="flex shrink-0 items-center gap-1.5 font-semibold text-purple-800 dark:text-purple-300">
                                    <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 10.5V11.25m-15 0V19.5" />
                                    </svg>
                                    <span>Sekolah :</span>
                                </dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-300">{{ $namaSekolah }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </section>

        {{-- CARD 2: INFORMASI AKADEMIK --}}
        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 01-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-purple-950 dark:text-white">Informasi Akademik</h2>
                </div>

                {{-- Banner Kelas Saat Ini + Elemen Gambar Pendukung: asset buku.png --}}
                <div class="mt-6 flex items-center justify-between rounded-2xl bg-gradient-to-r from-[#EDE5FA] to-purple-100/70 p-5 dark:from-purple-950/50 dark:to-indigo-950/40">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-purple-700 dark:text-purple-300">
                            Kelas Saat Ini
                        </p>
                        <p class="mt-1 text-3xl font-extrabold text-purple-950 sm:text-4xl dark:text-white">
                            {{ $kelasSiswa }}
                        </p>
                    </div>

                    {{-- Gambar Pendukung: asset buku.png --}}
                    <div class="shrink-0 flex items-center justify-center w-24 sm:w-28">
                        <img src="{{ asset('assets/pages/profile/siswa/fiks/asset buku.png') }}"
                             alt="Ilustrasi Buku Akademik"
                             class="h-auto w-full object-contain drop-shadow-sm transition-transform duration-300 hover:scale-105"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        
                        {{-- Fallback SVG jika file tidak ditemukan --}}
                        <svg style="display: none;" class="h-16 w-20" viewBox="0 0 96 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <rect x="14" y="46" width="68" height="14" rx="4" fill="#7C3AED"/>
                            <rect x="18" y="49" width="60" height="8" rx="2" fill="#EDE5FA"/>
                            <rect x="18" y="31" width="62" height="14" rx="4" fill="#3B82F6"/>
                            <rect x="22" y="34" width="54" height="8" rx="2" fill="#DBEAFE"/>
                            <rect x="12" y="16" width="64" height="14" rx="4" fill="#F59E0B"/>
                            <rect x="16" y="19" width="56" height="8" rx="2" fill="#FEF3C7"/>
                        </svg>
                    </div>
                </div>

                {{-- Detail Tahun Ajaran & Sekolah --}}
                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex items-center gap-2.5">
                        <dt class="flex items-center gap-2 font-semibold text-purple-800 dark:text-purple-300">
                            <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                            <span>Tahun Ajaran :</span>
                        </dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-200">{{ $tahunAjaran }}</dd>
                    </div>

                    <div class="flex items-start gap-2.5">
                        <dt class="flex shrink-0 items-center gap-2 font-semibold text-purple-800 dark:text-purple-300">
                            <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 10.5V11.25m-15 0V19.5" />
                            </svg>
                            <span>Sekolah :</span>
                        </dt>
                        <dd class="font-medium text-slate-700 dark:text-slate-300">{{ $namaSekolah }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Keterangan Pengelolaan Kelas --}}
            <div class="mt-6 flex items-center gap-2.5 rounded-2xl bg-[#EDE5FA]/70 px-4 py-3 text-xs font-medium text-purple-900 dark:bg-slate-800/80 dark:text-purple-200">
                <svg class="h-4 w-4 shrink-0 text-[#7C3AED] dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                </svg>
                <span>Informasi kelas dikelola oleh pihak sekolah.</span>
            </div>
        </section>

    </div>

    {{-- =================================================================
         3. BARIS CARD BAWAH: PENGATURAN AKUN & KEAMANAN AKUN
         Referensi: 11.png (2 kolom berdampingan di desktop)
    ================================================================== --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- CARD 3: PENGATURAN AKUN --}}
        <section class="relative overflow-hidden rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-purple-950 dark:text-white">Pengaturan Akun</h2>
            </div>

            <dl class="mt-6 space-y-3 text-sm">
                <div class="flex items-center gap-2.5">
                    <dt class="flex items-center gap-2 font-semibold text-purple-800 dark:text-purple-300">
                        <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                        </svg>
                        <span>Email Akun :</span>
                    </dt>
                    <dd class="font-medium text-slate-700 dark:text-slate-300">{{ $emailSiswa }}</dd>
                </div>

                <div class="flex items-center gap-2.5">
                    <dt class="flex items-center gap-2 font-semibold text-purple-800 dark:text-purple-300">
                        <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Status Akun :</span>
                    </dt>
                    <dd class="font-bold text-emerald-600 dark:text-emerald-400">{{ $isAktif ? 'Aktif' : 'Nonaktif' }}</dd>
                </div>
            </dl>

            <hr class="my-5 border-purple-100 dark:border-slate-800">

            <div class="flex items-end justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <svg class="h-4 w-4 text-[#7C3AED]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        <h3 class="text-sm font-bold text-purple-950 dark:text-white">Ubah Password</h3>
                    </div>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                        Ganti kata sandi akunmu secara berkala.
                    </p>

                    <div class="mt-4">
                        <button type="button"
                                @click="openPasswordModal = true"
                                class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-colors hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <span>Ganti Password</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Elemen Gambar Pendukung: asset_gembok.png --}}
                <div class="hidden shrink-0 sm:flex items-center justify-center w-20 sm:w-24">
                    <img src="{{ asset('assets/pages/profile/siswa/fiks/asset_gembok.png') }}"
                         alt="Ilustrasi Gembok Keamanan"
                         class="h-auto w-full object-contain drop-shadow-sm transition-transform duration-300 hover:scale-105"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    
                    {{-- Fallback SVG jika file tidak ditemukan --}}
                    <svg style="display: none;" class="h-20 w-20" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M26 36V26C26 18.268 32.268 12 40 12C47.732 12 54 18.268 54 26V36" stroke="#7C3AED" stroke-width="6" stroke-linecap="round"/>
                        <rect x="18" y="34" width="44" height="34" rx="10" fill="#A855F7"/>
                        <circle cx="40" cy="48" r="4" fill="#EDE5FA"/>
                        <path d="M40 52V58" stroke="#EDE5FA" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </section>

        {{-- CARD 4: KEAMANAN AKUN --}}
        <section class="flex flex-col justify-between rounded-3xl border border-purple-200/70 bg-white p-6 shadow-xs sm:p-8 dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/80 dark:text-purple-400">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                            </div>
                            <h2 class="text-xl font-bold text-purple-950 dark:text-white">Keamanan Akun</h2>
                        </div>

                        <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            Jaga keamanan akunmu dengan menggunakan kata sandi yang kuat dan tidak membagikannya kepada orang lain.
                        </p>
                    </div>

                    {{-- Elemen Gambar Pendukung: asset_perisai.png --}}
                    <div class="shrink-0 flex items-center justify-center w-18 sm:w-20">
                        <img src="{{ asset('assets/pages/profile/siswa/fiks/asset_perisai.png') }}"
                             alt="Ilustrasi Perisai Keamanan"
                             class="h-auto w-full object-contain drop-shadow-sm transition-transform duration-300 hover:scale-105"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        
                        {{-- Fallback SVG jika file tidak ditemukan --}}
                        <svg style="display: none;" class="h-18 w-18" viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M36 8L14 17V34C14 48.5 23.4 61.9 36 66C48.6 61.9 58 48.5 58 34V17L36 8Z" fill="#EDE5FA" stroke="#7C3AED" stroke-width="3"/>
                            <path d="M27 36L33 42L46 29" stroke="#7C3AED" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                </div>

                {{-- Peringatan Keamanan --}}
                <div class="mt-5 flex items-start gap-3 rounded-2xl border border-rose-200/80 bg-rose-50/90 p-4 text-xs leading-relaxed text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-200">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    <span class="font-medium">Jika menemukan aktivitas mencurigakan, segera hubungi Guru BK.</span>
                </div>
            </div>

            {{-- Tombol Keluar Akun (Logout POST Laravel) --}}
            <div class="mt-6 flex justify-center sm:justify-start">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-300 bg-white px-5 py-2.5 text-xs font-bold text-rose-600 transition-colors hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-500 dark:border-rose-800/70 dark:bg-rose-950/30 dark:text-rose-400 dark:hover:bg-rose-950/60">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        <span>Keluar Akun</span>
                    </button>
                </form>
            </div>
        </section>

    </div>

    {{-- Panggil Modal Ubah Foto & Modal Ganti Password --}}
    <x-profil.ubah-foto-modal :has-photo-route="$hasPhotoRoute" />
    <x-profil.ganti-password-modal :has-password-route="$hasPasswordRoute" />

</div>
@endsection
