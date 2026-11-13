@extends('layouts.guest')

@section('title', 'Verifikasi Email — SAPA JIWA')

@section('content')
    <h2 class="text-xl font-semibold text-slate-900">Verifikasi email</h2>
    <p class="mt-2 text-sm text-slate-600">
        Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()?->email }}</strong>.
        Buka tautan tersebut untuk mengaktifkan akses penuh.
    </p>
    <p class="mt-2 text-sm text-slate-500">
        Belum menerima email? Tekan tombol di bawah untuk mengirim ulang. Di lingkungan lokal, tautan tercatat pada
        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">storage/logs/laravel.log</code>.
    </p>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6 space-y-3">
        @csrf
        <button type="submit"
                class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Kirim ulang tautan verifikasi
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit"
                class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Keluar
        </button>
    </form>
@endsection
