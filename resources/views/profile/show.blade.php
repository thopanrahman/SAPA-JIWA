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
    {{-- Tampilan Profil Pengelola Sistem --}}
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-[#7138D3] dark:hover:text-purple-300">Ringkasan Sistem</a>
                    <span aria-hidden="true">/</span>
                    <span class="font-semibold text-slate-800 dark:text-slate-200">Profil Pengelola</span>
                </nav>
                <h1 class="font-heading mt-1.5 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Profil Pengelola Sistem
                </h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    Identitas akun, status verifikasi, dan pengaturan keamanan sesi administratif Anda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('profile.edit') }}"
                   class="inline-flex min-h-[40px] items-center gap-2 rounded-xl bg-[#7138D3] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5B21B6] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">
                    <span>Edit Profil</span>
                </a>
                <a href="{{ route('password.change.edit') }}"
                   class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-purple-300 hover:bg-purple-50 hover:text-[#7138D3] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#1C1C2A] dark:text-slate-200">
                    <span>Ganti Password</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Kartu Identitas --}}
            <section class="rounded-xl border border-slate-200/80 bg-white p-6 lg:col-span-7 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <div class="flex items-center gap-4 border-b border-slate-100 pb-5 dark:border-[#27273A]">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-[#7138D3] font-heading text-xl font-bold text-white">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-heading truncate text-lg font-bold text-slate-900 dark:text-white">{{ $user->name }}</h2>
                        <p class="truncate font-mono text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-[#EDE5FA] px-2.5 py-0.5 text-[11px] font-semibold text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200">
                                Pengelola Sistem
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300' }}">
                                {{ $user->is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <dl class="mt-4 divide-y divide-slate-100 text-sm dark:divide-[#27273A]">
                    <div class="{{ $row }}">
                        <dt class="{{ $label }}">Nama Lengkap</dt>
                        <dd class="{{ $value }}">{{ $user->name }}</dd>
                    </div>
                    <div class="{{ $row }}">
                        <dt class="{{ $label }}">Email Akun</dt>
                        <dd class="{{ $value }} font-mono text-xs sm:text-sm">{{ $user->email }}</dd>
                    </div>
                    <div class="{{ $row }}">
                        <dt class="{{ $label }}">Nomor Telepon</dt>
                        <dd class="{{ $value }}">{{ $user->phone_number ?? 'Belum diisi' }}</dd>
                    </div>
                    <div class="{{ $row }}">
                        <dt class="{{ $label }}">Peran (Role)</dt>
                        <dd class="text-sm font-semibold text-[#7138D3] dark:text-purple-300">Pengelola Sistem (Terkunci oleh sistem)</dd>
                    </div>
                    <div class="{{ $row }}">
                        <dt class="{{ $label }}">Instansi</dt>
                        <dd class="{{ $value }}">MTs Muhammadiyah 1 Samarinda</dd>
                    </div>
                </dl>
            </section>

            {{-- Kartu Status Keamanan & Sesi --}}
            <section class="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-white p-6 lg:col-span-5 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
                <div>
                    <h2 class="font-heading text-base font-bold text-slate-900 dark:text-white">Keamanan &amp; Aktivitas Sesi</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Batas sesi absolut Pengelola adalah 8 jam dengan idle timeout 30 menit.</p>

                    <div class="mt-4 space-y-3 text-xs">
                        <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/80 px-3.5 py-3 dark:border-[#27273A] dark:bg-[#14121F]">
                            <span class="text-slate-500 dark:text-slate-400">Login Terakhir</span>
                            <span class="font-mono font-semibold text-slate-900 dark:text-white">
                                {{ $user->last_seen_at ? $user->last_seen_at->format('d/m/Y H:i') : 'Belum tercatat' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/80 px-3.5 py-3 dark:border-[#27273A] dark:bg-[#14121F]">
                            <span class="text-slate-500 dark:text-slate-400">Verifikasi Email</span>
                            <span class="font-semibold {{ $user->email_verified_at ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                                {{ $user->email_verified_at ? 'Terverifikasi (' . $user->email_verified_at->format('d/m/Y') . ')' : 'Belum terverifikasi' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/80 px-3.5 py-3 dark:border-[#27273A] dark:bg-[#14121F]">
                            <span class="text-slate-500 dark:text-slate-400">Wajib Ganti Password</span>
                            <span class="font-semibold text-slate-900 dark:text-white">
                                {{ $user->must_change_password ? 'Ya' : 'Tidak' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 space-y-2.5 border-t border-slate-100 pt-4 dark:border-[#27273A]">
                    <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                        Perubahan nama, nomor telepon, email, maupun kata sandi dicatat otomatis di Audit Log. Perubahan email mewajibkan verifikasi ulang.
                    </p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex min-h-[40px] w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-950/70">
                            <span>Keluar dari Sesi</span>
                        </button>
                    </form>
                </div>
            </section>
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