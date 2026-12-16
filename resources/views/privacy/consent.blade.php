@extends('layouts.guest')

@section('title', 'Persetujuan Privasi — SAPA JIWA')

@section('content')
    <h2 class="font-heading text-xl font-bold text-slate-900 dark:text-white">Persetujuan kebijakan privasi</h2>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Versi kebijakan: {{ $version }}</p>

    <div class="mt-4 space-y-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
        <p>
            SAPA JIWA menyimpan data akun, keluhan, dan percakapan Anda sebagai catatan pribadi di dalam aplikasi.
            Data bersifat privat dan hanya dapat diakses oleh pemilik akun.
        </p>
        <p>
            Keluhan tidak dapat diubah setelah dikirim. Keluhan, pesan, percakapan, dan lampiran dapat disembunyikan
            dari tampilan akun sendiri tanpa dihapus dari sistem.
        </p>
        <p>
            Sistem ini <strong class="text-slate-900 dark:text-white">bukan layanan darurat</strong> dan bukan pengganti pendampingan profesional.
            Jika Anda dalam bahaya, segera temui orang dewasa tepercaya atau petugas sekolah.
        </p>
        <p>
            Anda dapat menanyakan data akun Anda melalui prosedur sekolah. Penghapusan permanen dilakukan melalui
            prosedur yang disetujui sekolah.
        </p>
    </div>

    <form method="POST" action="{{ route('privacy.store') }}" class="mt-6 space-y-4">
        @csrf
        <label class="flex items-start gap-3 text-sm text-slate-700 dark:text-slate-200">
            <input type="checkbox" name="accepted" value="1" required
                   class="mt-0.5 h-4 w-4 rounded border-purple-300 text-[#7138D3] focus:ring-[#7138D3]/30 dark:border-purple-700 dark:bg-[#141022]">
            <span>Saya telah membaca dan menyetujui kebijakan privasi versi {{ $version }}.</span>
        </label>

        <button type="submit"
                class="w-full rounded-xl bg-[#7138D3] px-4 py-3 text-sm font-bold text-white shadow-md shadow-purple-700/20 transition hover:bg-[#5B21B6] dark:bg-purple-600 dark:hover:bg-purple-500">
            Setuju dan lanjutkan
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit"
                class="w-full rounded-xl border border-purple-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-purple-50 dark:border-purple-900/60 dark:text-slate-200 dark:hover:bg-purple-950/40">
            Keluar
        </button>
    </form>
@endsection
