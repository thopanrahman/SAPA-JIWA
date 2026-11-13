@extends('public.layout')

@section('title', 'Butuh Bantuan - SAPA JIWA')
@section('description', 'Panduan bantuan SAPA JIWA dan batas layanan yang tersedia di sekolah.')

@section('content')
    <header class="max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Butuh Bantuan</h1>
        <p class="mt-2 text-slate-600">
            SAPA JIWA adalah kanal komunikasi dengan Guru Bimbingan dan Konseling (BK).
            Sistem ini <strong>bukan layanan darurat</strong> dan tidak menggantikan pertemuan langsung dengan Guru BK.
        </p>
    </header>

    <section class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-6">
        <h2 class="text-lg font-bold text-rose-900">Jika kamu dalam bahaya saat ini</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-rose-900">
            <li>Segera temui orang dewasa tepercaya: orang tua/wali, guru, atau Guru BK di sekolah.</li>
            <li>Jika ada ancaman kekerasan atau risiko menyakiti diri, hubungi petugas sekolah atau layanan darurat setempat.</li>
            <li>Jangan menunggu balasan chat. SAPA JIWA tidak menjanjikan respons seketika.</li>
            <li>Untuk keadaan darurat medis, hubungi layanan gawat darurat di wilayahmu.</li>
        </ul>
    </section>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-900">Menghubungi Guru BK</h2>
        <p class="mt-2 text-sm text-slate-600">
            Gunakan menu <strong>Percakapan</strong> setelah masuk untuk mengirim pesan kepada Guru BK.
            Kamu dapat memilih atau mengganti Guru BK kapan saja.
        </p>
        <p class="mt-2 text-sm text-slate-600">
            Untuk urusan mendesak di sekolah, datangi langsung ruang Bimbingan dan Konseling pada jam sekolah.
        </p>
        <div class="mt-4 flex flex-wrap gap-2">
            @guest
                <a href="{{ route('login') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">Masuk</a>
            @else
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">Buka dashboard</a>
            @endguest
            <a href="{{ route('help') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                Panduan lengkap
            </a>
        </div>
    </section>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-900">Kontak sekolah</h2>
        <p class="mt-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
            Informasi bantuan resmi sedang dikonfirmasi dengan pihak sekolah.
        </p>
        <p class="mt-3 text-sm text-slate-600">
            Halaman ini tidak memuat nomor telepon, email, atau kontak darurat yang belum diverifikasi. Sampai
            informasi resmi tersedia, hubungi kantor sekolah atau Guru BK secara langsung pada jam sekolah.
        </p>
    </section>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-900">Privasi dan data</h2>
        <p class="mt-2 text-sm text-slate-600">
            Keluhan dan percakapan hanya dapat dibaca olehmu dan Guru BK yang berwenang. Data tidak dibagikan ke
            pihak ketiga. Penghapusan data mengikuti prosedur yang disetujui sekolah.
        </p>
    </section>
@endsection
