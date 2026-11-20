@extends('layouts.app')

@section('title', 'Profil Saya — SAPA JIWA')
@section('topbar_title', auth()->user()?->isSystemAdmin() ? 'Profil Pengelola Sistem' : 'Profil Pengguna')

@php
    $roleLabel = ['student' => 'Siswa', 'counselor' => 'Guru BK', 'system_admin' => 'Pengelola Sistem'][$user->role] ?? $user->role;
    $roster = $user->roster;
    $displayName = $user->isStudent() ? ($roster?->student_name ?? $user->name) : $user->name;
    $row = 'flex flex-wrap justify-between items-center gap-2 border-b border-slate-100 dark:border-[#27273A] py-3.5 last:border-0';
    $label = 'text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400';
    $value = 'text-sm font-medium text-slate-900 dark:text-white';
@endphp

@section('content')
@if ($user->isSystemAdmin())
    {{-- Tampilan Profil Pengelola Sistem (Persis Mockup 12.png) --}}
    <div class="space-y-6">
        {{-- Breadcrumb & Title --}}
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7C3AED] dark:hover:text-purple-300">Dashboard</a>
                <span>/</span>
                <span class="text-[#7C3AED] dark:text-purple-300 font-semibold">Profil Pengelola</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">
                Profil Pengelola Sistem
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Kelola informasi identitas dan keamanan akun administratif SAPA JIWA.
            </p>
        </div>

        {{-- Baris Utama: 3 Kolom Sesuai Mockup 12.png --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Kolom 1: Kartu Avatar & Identitas Pengelola (4 cols) --}}
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-4 flex flex-col items-center text-center justify-between">
                <div class="flex flex-col items-center">
                    <div class="relative">
                        <div class="flex h-28 w-28 items-center justify-center rounded-full bg-gradient-to-tr from-[#7C3AED] to-[#A855F7] text-white font-heading text-4xl font-extrabold shadow-lg shadow-purple-600/30 ring-4 ring-[#EDE5FA] dark:ring-purple-950/60">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <div class="absolute bottom-0 right-0 flex h-8 w-8 items-center justify-center rounded-full bg-white text-slate-700 shadow-md ring-2 ring-purple-100 dark:bg-[#1C1C2A] dark:text-purple-300 dark:ring-[#2D2D3F]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                    </div>

                    <h2 class="mt-4 font-heading text-lg font-bold text-slate-900 dark:text-white">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>

                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#EDE5FA] px-3 py-1 text-xs font-semibold text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            Pengelola Sistem
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-[#27273A] text-xs text-slate-400">
                    Pengelola Sistem SAPA JIWA<br>
                    <span class="font-medium text-slate-600 dark:text-slate-300">MTs Muhammadiyah 1 Samarinda</span>
                </div>
            </div>

            {{-- Kolom 2: Informasi Profil (5 cols) --}}
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-[#27273A]">
                        <div class="flex items-center gap-2">
                            <div class="rounded-lg bg-purple-50 p-2 text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                            <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Informasi Profil</h2>
                        </div>
                        <a href="{{ route('profile.edit') }}"
                           class="inline-flex items-center gap-1 rounded-xl bg-[#7C3AED] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#6D28D9]">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <span>Edit Profil</span>
                        </a>
                    </div>

                    <div class="mt-4 divide-y divide-slate-100 dark:divide-[#27273A] text-xs">
                        <div class="py-3 flex justify-between items-center">
                            <span class="text-slate-500 dark:text-slate-400">Nama Lengkap</span>
                            <span class="font-semibold text-slate-900 dark:text-white">{{ $user->name }}</span>
                        </div>
                        <div class="py-3 flex justify-between items-center">
                            <span class="text-slate-500 dark:text-slate-400">Email Akun</span>
                            <span class="font-semibold text-slate-900 dark:text-white font-mono">{{ $user->email }}</span>
                        </div>
                        <div class="py-3 flex justify-between items-center">
                            <span class="text-slate-500 dark:text-slate-400">Peran (Role)</span>
                            <span class="font-semibold text-[#7C3AED] dark:text-purple-300">Pengelola Sistem</span>
                        </div>
                        <div class="py-3 flex justify-between items-center">
                            <span class="text-slate-500 dark:text-slate-400">Status Akun</span>
                            <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Aktif
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-[#27273A] flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <svg class="h-4 w-4 text-[#7C3AED] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Peran dan hak akses ditentukan oleh sistem secara permanen.</span>
                </div>
            </div>

            {{-- Kolom 3: Keamanan Akun (3 cols) --}}
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-3 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-4 dark:border-[#27273A]">
                        <div class="rounded-lg bg-purple-50 p-2 text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Keamanan Akun</h2>
                    </div>

                    <p class="mt-4 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Jaga keamanan akunmu dengan menggunakan kata sandi yang kuat dan memperbaruinya secara berkala.
                    </p>
                </div>

                <div class="mt-6 space-y-2.5">
                    <a href="{{ route('password.change.edit') }}"
                       class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                        <span>Ganti Password</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50/50 py-2.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Baris Bawah: Ringkasan Aktivitas Akun & Tips Keamanan Sesuai Mockup 12.png --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Ringkasan Aktivitas Akun (7 cols) --}}
            <div class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A] lg:col-span-7">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3 dark:border-[#27273A]">
                    <div class="rounded-lg bg-purple-50 p-1.5 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Ringkasan Aktivitas Akun</h3>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-3">
                    <div class="rounded-xl border border-purple-50 bg-[#EDE5FA]/30 p-3 text-center dark:border-purple-900/30 dark:bg-purple-950/20">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Terakhir Login</span>
                        <p class="mt-1 font-semibold text-xs text-slate-800 dark:text-slate-100">-</p>
                        <p class="text-[10px] text-slate-400">Tidak dicatat sistem</p>
                    </div>

                    <div class="rounded-xl border border-emerald-50 bg-[#DDF3D2]/30 p-3 text-center dark:border-emerald-900/30 dark:bg-emerald-950/20">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Status Akun</span>
                        <p class="mt-1 font-semibold text-xs {{ $user->is_active ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-300' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</p>
                        <p class="text-[10px] text-slate-400">{{ $user->is_active ? 'Hak Akses Penuh' : 'Akses Ditolak' }}</p>
                    </div>

                    <div class="rounded-xl border border-purple-100 bg-white p-3 text-center dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Verifikasi Email</span>
                        <p class="mt-1 font-semibold text-xs text-slate-800 dark:text-slate-100">
                            {{ $user->email_verified_at ? 'Terverifikasi' : 'Belum' }}
                        </p>
                        <p class="text-[10px] text-slate-400">{{ $user->email_verified_at?->format('d/m/Y') ?? 'Cek email masuk' }}</p>
                    </div>
                </div>
            </div>

            {{-- Tips Keamanan (5 cols) --}}
            <div class="rounded-2xl border border-purple-100 bg-[#EDE5FA]/40 p-6 shadow-xs dark:border-purple-900/40 dark:bg-purple-950/20 lg:col-span-5 flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#7C3AED] text-white shadow-md shadow-purple-600/30">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-heading text-sm font-bold text-slate-900 dark:text-white">Tips Keamanan</h3>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Gunakan kata sandi yang kuat, jangan bagikan akunmu kepada orang lain, dan selalu logout setelah selesai menggunakan sistem pengelolaan.
                    </p>
                </div>
            </div>
        </div>
    </div>

@else
    {{-- Tampilan Profil Guru BK & Siswa --}}
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">Profil Saya</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $displayName }} &middot; {{ $roleLabel }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('profile.edit') }}"
                   class="rounded-xl bg-[#7C3AED] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#6D28D9]">
                    Ubah Profil
                </a>
                <a href="{{ route('password.change.edit') }}"
                   class="rounded-xl border border-purple-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-purple-50 dark:border-purple-800/40 dark:bg-[#1C1C2A] dark:text-slate-200">
                    Ganti Password
                </a>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $user->isStudent() ? 'Identitas Sekolah' : 'Identitas Akun' }}
                </h2>

                <div class="mt-3 divide-y divide-slate-100 dark:divide-[#27273A]">
                    @if ($user->isStudent())
                        <div class="{{ $row }}">
                            <span class="{{ $label }}">Nama Resmi</span>
                            <span class="{{ $value }}">{{ $roster?->student_name ?? 'Belum terhubung ke roster' }}</span>
                        </div>
                        <div class="{{ $row }}">
                            <span class="{{ $label }}">NIS</span>
                            <span class="{{ $value }} font-mono">{{ $roster?->nis ?? '-' }}</span>
                        </div>
                        <div class="{{ $row }}">
                            <span class="{{ $label }}">Kelas</span>
                            <span class="{{ $value }}">{{ $roster?->schoolClass?->class_name ?? 'Belum terhubung ke kelas' }}</span>
                        </div>
                        <div class="{{ $row }}">
                            <span class="{{ $label }}">Tahun Ajaran</span>
                            <span class="{{ $value }}">{{ $roster?->schoolClass?->academic_year ?? '-' }}</span>
                        </div>
                        <div class="{{ $row }}">
                            <span class="{{ $label }}">Nama Tampilan Akun</span>
                            <span class="{{ $value }}">{{ $user->name }}</span>
                        </div>
                    @else
                        <div class="{{ $row }}">
                            <span class="{{ $label }}">Nama</span>
                            <span class="{{ $value }}">{{ $user->name }}</span>
                        </div>
                        @if ($user->isCounselor())
                            <div class="{{ $row }}">
                                <span class="{{ $label }}">NIP</span>
                                <span class="{{ $value }}">{{ $user->nip ?? 'Belum diisi Pengelola Sistem' }}</span>
                            </div>
                            <div class="{{ $row }}">
                                <span class="{{ $label }}">Nomor Telepon</span>
                                <span class="{{ $value }}">{{ $user->phone_number ?? '-' }}</span>
                            </div>
                        @endif
                        <div class="{{ $row }}">
                            <span class="{{ $label }}">Role</span>
                            <span class="{{ $value }} text-[#7C3AED] dark:text-purple-300">{{ $roleLabel }}</span>
                        </div>
                    @endif
                </div>

                <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">
                    @if ($user->isStudent())
                        Nama resmi, NIS, kelas, dan tahun ajaran berasal dari roster sekolah dan hanya dapat diubah oleh Pengelola Sistem lewat data roster.
                    @else
                        Role dan hak akses ditetapkan oleh sistem.
                    @endif
                </p>
            </section>

            <section class="rounded-2xl border border-purple-100 bg-white p-6 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Status Akun &amp; Verifikasi
                </h2>

                <div class="mt-3 divide-y divide-slate-100 dark:divide-[#27273A]">
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Alamat Email</span>
                        <span class="{{ $value }} font-mono">{{ $user->email }}</span>
                    </div>
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Status Email</span>
                        <span class="{{ $value }}">
                            @if ($user->email_verified_at)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    Terverifikasi {{ $user->email_verified_at->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
                                    Belum Terverifikasi
                                </span>
                            @endif
                        </span>
                    </div>
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Status Akun</span>
                        <span class="{{ $value }} font-semibold {{ $user->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Password Awal Wajib Diganti</span>
                        <span class="{{ $value }}">{{ $user->must_change_password ? 'Ya' : 'Tidak' }}</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endif
@endsection