@extends('layouts.guest')

@section('title', 'Persetujuan Privasi — SAPA JIWA')

@section('content')
    <h2 class="text-xl font-semibold text-slate-900">Persetujuan kebijakan privasi</h2>
    <p class="mt-1 text-sm text-slate-500">Versi kebijakan: {{ $version }}</p>

    <div class="mt-4 space-y-3 text-sm leading-relaxed text-slate-600">
        <p>
            SAPA JIWA menyimpan data akun, keluhan, dan percakapan Anda sebagai catatan pribadi di dalam aplikasi.
            Data bersifat privat dan hanya dapat diakses oleh pemilik akun.
        </p>
        <p>
            Keluhan tidak dapat diubah setelah dikirim. Keluhan, pesan, percakapan, dan lampiran dapat disembunyikan
            dari tampilan akun sendiri tanpa dihapus dari sistem.
        </p>
        <p>
            Sistem ini <strong>bukan layanan darurat</strong> dan bukan pengganti pendampingan profesional.
            Jika Anda dalam bahaya, segera temui orang dewasa tepercaya atau petugas sekolah.
        </p>
        <p>
            Anda dapat menanyakan data akun Anda melalui prosedur sekolah. Penghapusan permanen dilakukan melalui
            prosedur yang disetujui sekolah.
        </p>
    </div>

    <form method="POST" action="{{ route('privacy.store') }}" class="mt-6 space-y-4">
        @csrf
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" name="accepted" value="1" required
                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-300">
            <span>Saya telah membaca dan menyetujui kebijakan privasi versi {{ $version }}.</span>
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Setuju dan lanjutkan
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
