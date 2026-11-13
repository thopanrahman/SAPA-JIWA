@extends('layouts.app')

@section('title', 'Profil Saya - SAPA JIWA')

@php
    $roleLabel = ['student' => 'Siswa', 'counselor' => 'Guru BK', 'system_admin' => 'Pengelola Sistem'][$user->role] ?? $user->role;
    $roster = $user->roster;
    $displayName = $user->isStudent() ? ($roster?->student_name ?? $user->name) : $user->name;
    $row = 'flex flex-wrap justify-between gap-2 border-b border-slate-100 py-3 last:border-0';
    $label = 'text-sm text-slate-500';
    $value = 'text-sm font-medium text-slate-900';
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Profil Saya</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $displayName }} &middot; {{ $roleLabel }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('profile.edit') }}"
               class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">
                Ubah profil
            </a>
            <a href="{{ route('password.change.edit') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                Ganti password
            </a>
        </div>
    </div>

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                {{ $user->isStudent() ? 'Identitas sekolah' : 'Identitas akun' }}
            </h2>

            <div class="mt-2">
                @if ($user->isStudent())
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Nama resmi</span>
                        <span class="{{ $value }}">{{ $roster?->student_name ?? 'Belum terhubung ke roster' }}</span>
                    </div>
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">NIS</span>
                        <span class="{{ $value }}">{{ $roster?->nis ?? '-' }}</span>
                    </div>
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Kelas</span>
                        <span class="{{ $value }}">{{ $roster?->schoolClass?->class_name ?? 'Belum terhubung ke kelas' }}</span>
                    </div>
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Tahun ajaran</span>
                        <span class="{{ $value }}">{{ $roster?->schoolClass?->academic_year ?? '-' }}</span>
                    </div>
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Nama tampilan akun</span>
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
                            <span class="{{ $label }}">Nomor telepon</span>
                            <span class="{{ $value }}">{{ $user->phone_number ?? '-' }}</span>
                        </div>
                    @endif
                    <div class="{{ $row }}">
                        <span class="{{ $label }}">Role</span>
                        <span class="{{ $value }}">{{ $roleLabel }}</span>
                    </div>
                @endif
            </div>

            <p class="mt-4 text-xs text-slate-500">
                @if ($user->isStudent())
                    Nama resmi, NIS, kelas, dan tahun ajaran berasal dari roster sekolah dan hanya dapat diubah oleh
                    Pengelola Sistem lewat data roster.
                @elseif ($user->isCounselor())
                    NIP dan role ditetapkan Pengelola Sistem dan tidak dapat diubah dari halaman profil.
                @else
                    Role dan hak akses ditetapkan sistem dan tidak dapat diubah dari halaman profil.
                @endif
            </p>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Akun</h2>

            <div class="mt-2">
                <div class="{{ $row }}">
                    <span class="{{ $label }}">Email</span>
                    <span class="{{ $value }}">{{ $user->email }}</span>
                </div>
                <div class="{{ $row }}">
                    <span class="{{ $label }}">Status email</span>
                    <span class="{{ $value }}">
                        @if ($user->email_verified_at)
                            <span class="rounded-full bg-teal-50 px-2 py-0.5 text-xs font-medium text-teal-700 ring-1 ring-teal-200">
                                Terverifikasi {{ $user->email_verified_at->format('d/m/Y') }}
                            </span>
                        @else
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-amber-200">
                                Belum terverifikasi
                            </span>
                        @endif
                    </span>
                </div>
                <div class="{{ $row }}">
                    <span class="{{ $label }}">Status akun</span>
                    <span class="{{ $value }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="{{ $row }}">
                    <span class="{{ $label }}">Password awal wajib diganti</span>
                    <span class="{{ $value }}">{{ $user->must_change_password ? 'Ya' : 'Tidak' }}</span>
                </div>
            </div>
        </section>
    </div>
@endsection
