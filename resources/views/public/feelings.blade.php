@extends('public.layout')

@section('title', 'Kenali Perasaan - SAPA JIWA')
@section('description', 'Tujuh kartu perasaan untuk membantu siswa menamai dan memahami apa yang dirasakan.')

@php
    // Mengikuti taksonomi perasaan yang dipakai backend (complaints.feeling).
    $feelings = [
        [
            'slug' => 'senang',
            'label' => 'Senang',
            'ringkas' => 'Ada hal baik yang ingin kamu syukuri atau bagikan.',
            'kenali' => 'Senang bisa muncul sebagai rasa ringan, ingin bercerita, atau keinginan berbagi kabar baik dengan orang lain.',
            'langkah' => 'Tuliskan apa yang membuatmu senang hari ini. Kabar baik juga layak diceritakan kepada Guru BK.',
        ],
        [
            'slug' => 'sedih',
            'label' => 'Sedih',
            'ringkas' => 'Sesuatu terasa berat dan kamu butuh waktu.',
            'kenali' => 'Sedih bisa terasa sebagai lemas, ingin menyendiri, atau mudah menangis. Perasaan ini wajar dan tidak perlu dipaksa hilang.',
            'langkah' => 'Beri dirimu waktu. Bila sedih berlangsung lama atau mengganggu belajar, ceritakan kepada Guru BK.',
        ],
        [
            'slug' => 'marah',
            'label' => 'Marah',
            'ringkas' => 'Batasmu merasa dilanggar atau ada yang terasa tidak adil.',
            'kenali' => 'Marah sering disertai jantung berdebar, otot tegang, atau keinginan membalas. Amarah memberi tahu bahwa ada hal penting bagimu.',
            'langkah' => 'Tarik napas dan tunda keputusan besar. Bila perlu, sampaikan dengan tenang kepada Guru BK apa yang membuatmu marah.',
        ],
        [
            'slug' => 'cemas',
            'label' => 'Cemas',
            'ringkas' => 'Pikiran berputar pada hal yang belum pasti.',
            'kenali' => 'Cemas dapat terasa sebagai gelisah, sulit fokus, atau tegang menjelang ujian dan hal baru.',
            'langkah' => 'Tuliskan kekhawatiranmu satu per satu, lalu tandai mana yang bisa kamu kendalikan. Guru BK dapat membantu menyusun langkahnya.',
        ],
        [
            'slug' => 'kecewa',
            'label' => 'Kecewa',
            'ringkas' => 'Harapan dan kenyataan belum bertemu.',
            'kenali' => 'Kecewa sering muncul setelah hasil yang tidak sesuai usaha, atau janji yang tidak ditepati.',
            'langkah' => 'Akui rasa kecewa tanpa menyalahkan diri berlebihan. Ceritakan apa yang kamu harapkan kepada Guru BK.',
        ],
        [
            'slug' => 'bingung',
            'label' => 'Bingung',
            'ringkas' => 'Terlalu banyak pilihan atau informasi.',
            'kenali' => 'Bingung bisa membuat kamu berhenti di tengah jalan, sulit memutuskan, atau merasa kehilangan arah.',
            'langkah' => 'Pecah masalah menjadi bagian kecil dan pilih satu langkah pertama. Diskusikan prioritasnya bersama Guru BK.',
        ],
        [
            'slug' => 'lelah',
            'label' => 'Lelah',
            'ringkas' => 'Tenaga dan pikiranmu sedang terkuras.',
            'kenali' => 'Lelah bukan hanya soal tidur: bisa juga karena tugas menumpuk, tekanan sosial, atau beban yang dipendam.',
            'langkah' => 'Periksa istirahat dan beban harianmu. Bila lelah terus berlanjut, bicarakan dengan Guru BK agar ada penyesuaian yang wajar.',
        ],
    ];
@endphp

@section('content')
    <header class="max-w-3xl">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Kenali Perasaan</h1>
        <p class="mt-2 text-slate-600">
            Pilih kartu yang paling mendekati perasaanmu. Setiap kartu berisi penjelasan singkat dan langkah awal.
            Tidak ada data yang dikirim atau disimpan dari halaman ini.
        </p>
    </header>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($feelings as $feeling)
            <button type="button"
                    data-dialog-target="dialog-{{ $feeling['slug'] }}"
                    aria-haspopup="dialog"
                    class="rounded-2xl border border-slate-200 bg-white p-5 text-left transition hover:border-teal-300 hover:bg-teal-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-teal-700 text-sm font-bold text-white">
                    {{ mb_substr($feeling['label'], 0, 1) }}
                </span>
                <span class="mt-3 block text-base font-semibold text-slate-900">{{ $feeling['label'] }}</span>
                <span class="mt-1 block text-sm text-slate-600">{{ $feeling['ringkas'] }}</span>
                <span class="mt-3 block text-xs font-medium text-teal-700">Buka penjelasan</span>
            </button>
        @endforeach
    </div>

    <p class="mt-8 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
        Jika kamu merasa dalam bahaya atau berpikir menyakiti diri, jangan menunggu. Temui orang dewasa tepercaya,
        Guru BK, atau petugas sekolah saat itu juga.
    </p>

    @foreach ($feelings as $feeling)
        <dialog id="dialog-{{ $feeling['slug'] }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="dialog-{{ $feeling['slug'] }}-judul"
                aria-describedby="dialog-{{ $feeling['slug'] }}-ringkas"
                class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 text-slate-800 shadow-xl backdrop:bg-slate-900/50">
            <div class="flex items-start justify-between gap-4">
                <h2 id="dialog-{{ $feeling['slug'] }}-judul" class="text-xl font-bold tracking-tight text-slate-900">
                    Perasaan {{ strtolower($feeling['label']) }}
                </h2>
                <button type="button" data-dialog-close
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                    Tutup
                </button>
            </div>

            <p id="dialog-{{ $feeling['slug'] }}-ringkas" class="mt-3 text-sm text-slate-600">{{ $feeling['ringkas'] }}</p>

            <p class="mt-4 text-sm leading-relaxed text-slate-700">{{ $feeling['kenali'] }}</p>

            <div class="mt-4 rounded-xl bg-teal-50 px-4 py-3 ring-1 ring-teal-200">
                <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Langkah awal</p>
                <p class="mt-1 text-sm text-teal-900">{{ $feeling['langkah'] }}</p>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('story') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">
                    Lanjut ke Ruang Cerita
                </a>
                <button type="button" data-dialog-close
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    Kembali ke kartu
                </button>
            </div>
        </dialog>
    @endforeach
@endsection

@push('scripts')
    <script>
        // <dialog> modal: Esc, penahanan fokus, dan pengembalian fokus ke kartu
        // ditangani browser. Skrip ini hanya membuka/menutup dialog.
        document.querySelectorAll('[data-dialog-target]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                document.getElementById(trigger.dataset.dialogTarget)?.showModal();
            });
        });

        document.querySelectorAll('dialog [data-dialog-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                button.closest('dialog')?.close();
            });
        });
    </script>
@endpush
