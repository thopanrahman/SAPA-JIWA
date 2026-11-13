@extends('layouts.app')

@section('title', 'Ubah Profil - SAPA JIWA')

@php
    $roleLabel = ['student' => 'Siswa', 'counselor' => 'Guru BK', 'system_admin' => 'Pengelola Sistem'][$user->role] ?? $user->role;
    $roster = $user->roster;
    $input = 'mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200';
    $labelClass = 'block text-sm font-medium text-slate-700';
@endphp

@section('content')
    <a href="{{ route('profile.show') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke profil</a>

    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Ubah Profil</h1>
    <p class="mt-1 text-sm text-slate-600">{{ $roleLabel }}</p>

    <form method="POST" action="{{ route('profile.update') }}" class="mt-6 max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')

        @if ($user->isStudent())
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                <dl class="grid gap-2 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Nama resmi</dt>
                        <dd class="font-medium text-slate-900">{{ $roster?->student_name ?? 'Belum terhubung ke roster' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">NIS</dt>
                        <dd class="font-medium text-slate-900">{{ $roster?->nis ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Kelas</dt>
                        <dd class="font-medium text-slate-900">{{ $roster?->schoolClass?->class_name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Tahun ajaran</dt>
                        <dd class="font-medium text-slate-900">{{ $roster?->schoolClass?->academic_year ?? '-' }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-slate-500">
                    Data ini berasal dari roster sekolah. Hubungi Guru BK atau Pengelola Sistem bila ada yang salah.
                </p>
            </div>
        @else
            <div>
                <label for="name" class="{{ $labelClass }}">Nama tampilan</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                       class="{{ $input }}" maxlength="150" required>
                @error('name')
                    <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div>
            <label for="email" class="{{ $labelClass }}">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                   class="{{ $input }}" maxlength="255" required>
            @error('email')
                <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-xs text-slate-500">
                Jika email diubah, status verifikasi direset dan tautan verifikasi dikirim ke alamat baru.
            </p>
        </div>

        @if ($user->isCounselor())
            <div>
                <label for="phone_number" class="{{ $labelClass }}">Nomor telepon</label>
                <input id="phone_number" name="phone_number" type="text" value="{{ old('phone_number', $user->phone_number) }}"
                       class="{{ $input }}" maxlength="30" inputmode="tel" placeholder="Opsional">
                @error('phone_number')
                    <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <span class="{{ $labelClass }}">NIP</span>
                <p class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                    {{ $user->nip ?? 'Belum diisi Pengelola Sistem' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">NIP ditetapkan Pengelola Sistem dan tidak dapat diubah sendiri.</p>
            </div>
        @endif

        <div class="flex flex-wrap gap-2 pt-2">
            <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">
                Simpan perubahan
            </button>
            <a href="{{ route('profile.show') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                Batal
            </a>
        </div>
    </form>

    <p class="mt-4 text-sm text-slate-600">
        Ingin mengganti password?
        <a href="{{ route('password.change.edit') }}" class="font-medium text-teal-700 hover:underline">Buka halaman ganti password</a>.
    </p>
@endsection
