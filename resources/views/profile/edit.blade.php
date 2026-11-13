@extends('layouts.app')

@section('title', 'Ubah Profil — SAPA JIWA')
@section('topbar_title', 'Ubah Profil Akun')

@php
    $roleLabel = ['student' => 'Siswa', 'counselor' => 'Guru BK', 'system_admin' => 'Pengelola Sistem'][$user->role] ?? $user->role;
    $roster = $user->roster;
    $input = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/50';
    $labelClass = 'block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300';
@endphp

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('profile.show') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Profil</span>
        </a>
    </div>

    <div class="rounded-2xl border border-purple-100 bg-white p-6 sm:p-8 shadow-xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <div class="border-b border-slate-100 pb-4 dark:border-[#27273A]">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white font-heading">Ubah Informasi Profil</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $roleLabel }} &middot; MTs Muhammadiyah 1 Samarinda</p>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            @if ($user->isStudent())
                <div class="rounded-xl border border-purple-100 bg-[#EDE5FA]/30 p-4 text-xs text-slate-600 dark:border-purple-900/30 dark:bg-purple-950/20 dark:text-slate-300">
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-[10px] uppercase font-bold text-slate-400">Nama Resmi Siswa</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $roster?->student_name ?? 'Belum terhubung ke roster' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] uppercase font-bold text-slate-400">NIS Resmi</dt>
                            <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $roster?->nis ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] uppercase font-bold text-slate-400">Kelas</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $roster?->schoolClass?->class_name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] uppercase font-bold text-slate-400">Tahun Ajaran</dt>
                            <dd class="font-semibold text-slate-900 dark:text-white">{{ $roster?->schoolClass?->academic_year ?? '-' }}</dd>
                        </div>
                    </dl>
                    <p class="mt-3 text-[11px] text-slate-400">
                        Data identitas siswa di atas bersumber dari roster sekolah dan hanya dapat diubah oleh Pengelola Sistem.
                    </p>
                </div>
            @else
                <div>
                    <label for="name" class="{{ $labelClass }}">Nama Tampilan <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                           class="{{ $input }}" maxlength="150" required>
                    @error('name')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div>
                <label for="email" class="{{ $labelClass }}">Alamat Email <span class="text-rose-500">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                       class="{{ $input }}" maxlength="255" required>
                @error('email')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-[11px] text-slate-400">
                    Bila alamat email diubah, status verifikasi akan direset dan email konfirmasi baru akan dikirimkan.
                </p>
            </div>

            @if ($user->isCounselor())
                <div>
                    <label for="phone_number" class="{{ $labelClass }}">Nomor Telepon</label>
                    <input id="phone_number" name="phone_number" type="text" value="{{ old('phone_number', $user->phone_number) }}"
                           class="{{ $input }}" maxlength="30" inputmode="tel" placeholder="Contoh: 081234567890">
                    @error('phone_number')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="{{ $labelClass }}">NIP (Nomor Induk Pegawai)</span>
                    <p class="mt-1.5 rounded-xl border border-slate-200 bg-slate-100/70 px-3.5 py-2.5 text-xs font-mono text-slate-600 dark:border-[#27273A] dark:bg-[#252538] dark:text-slate-300">
                        {{ $user->nip ?? 'Belum diisi oleh Pengelola Sistem' }}
                    </p>
                    <p class="mt-1 text-[11px] text-slate-400">NIP ditetapkan Pengelola Sistem dan bersifat tetap.</p>
                </div>
            @endif

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-[#27273A]">
                <a href="{{ route('profile.show') }}"
                   class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-[#2D2D3F] dark:text-slate-300 dark:hover:bg-[#252538]">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-gradient-to-r from-[#7C3AED] to-[#A855F7] px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-purple-600/30 transition hover:opacity-95">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection