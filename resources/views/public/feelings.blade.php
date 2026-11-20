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
            'bg' => 'bg-[#fff8dc]',
            'ring' => 'group-hover:border-[#eccb5f]',
            'teks' => 'text-[#a9821f]',
        ],
        [
            'slug' => 'sedih',
            'label' => 'Sedih',
            'ringkas' => 'Sesuatu terasa berat dan kamu butuh waktu.',
            'kenali' => 'Sedih bisa terasa sebagai lemas, ingin menyendiri, atau mudah menangis. Perasaan ini wajar dan tidak perlu dipaksa hilang.',
            'langkah' => 'Beri dirimu waktu. Bila sedih berlangsung lama atau mengganggu belajar, ceritakan kepada Guru BK.',
            'bg' => 'bg-[#e9f1ff]',
            'ring' => 'group-hover:border-[#8fb4ea]',
            'teks' => 'text-[#3f6bb0]',
        ],
        [
            'slug' => 'marah',
            'label' => 'Marah',
            'ringkas' => 'Batasmu merasa dilanggar atau ada yang terasa tidak adil.',
            'kenali' => 'Marah sering disertai jantung berdebar, otot tegang, atau keinginan membalas. Amarah memberi tahu bahwa ada hal penting bagimu.',
            'langkah' => 'Tarik napas dan tunda keputusan besar. Bila perlu, sampaikan dengan tenang kepada Guru BK apa yang membuatmu marah.',
            'bg' => 'bg-[#ffeaea]',
            'ring' => 'group-hover:border-[#eb9292]',
            'teks' => 'text-[#b04444]',
        ],
        [
            'slug' => 'cemas',
            'label' => 'Cemas',
            'ringkas' => 'Pikiran berputar pada hal yang belum pasti.',
            'kenali' => 'Cemas dapat terasa sebagai gelisah, sulit fokus, atau tegang menjelang ujian dan hal baru.',
            'langkah' => 'Tuliskan kekhawatiranmu satu per satu, lalu tandai mana yang bisa kamu kendalikan. Guru BK dapat membantu menyusun langkahnya.',
            'bg' => 'bg-[#f2e8ff]',
            'ring' => 'group-hover:border-[#b891e8]',
            'teks' => 'text-[#7540c2]',
        ],
        [
            'slug' => 'kecewa',
            'label' => 'Kecewa',
            'ringkas' => 'Harapan dan kenyataan belum bertemu.',
            'kenali' => 'Kecewa sering muncul setelah hasil yang tidak sesuai usaha, atau janji yang tidak ditepati.',
            'langkah' => 'Akui rasa kecewa tanpa menyalahkan diri berlebihan. Ceritakan apa yang kamu harapkan kepada Guru BK.',
            'bg' => 'bg-[#fff0e2]',
            'ring' => 'group-hover:border-[#e8b183]',
            'teks' => 'text-[#a9692c]',
        ],
        [
            'slug' => 'bingung',
            'label' => 'Bingung',
            'ringkas' => 'Terlalu banyak pilihan atau informasi.',
            'kenali' => 'Bingung bisa membuat kamu berhenti di tengah jalan, sulit memutuskan, atau merasa kehilangan arah.',
            'langkah' => 'Pecah masalah menjadi bagian kecil dan pilih satu langkah pertama. Diskusikan prioritasnya bersama Guru BK.',
            'bg' => 'bg-[#e6f7f2]',
            'ring' => 'group-hover:border-[#86cdbb]',
            'teks' => 'text-[#2c7f68]',
        ],
        [
            'slug' => 'lelah',
            'label' => 'Lelah',
            'ringkas' => 'Tenaga dan pikiranmu sedang terkuras.',
            'kenali' => 'Lelah bukan hanya soal tidur: bisa juga karena tugas menumpuk, tekanan sosial, atau beban yang dipendam.',
            'langkah' => 'Periksa istirahat dan beban harianmu. Bila lelah terus berlanjut, bicarakan dengan Guru BK agar ada penyesuaian yang wajar.',
            'bg' => 'bg-[#eef0ff]',
            'ring' => 'group-hover:border-[#93a0e4]',
            'teks' => 'text-[#4a56a8]',
        ],
    ];
@endphp

@section('content')
    <section aria-labelledby="hero-judul" class="relative isolate overflow-hidden rounded-[2rem] border border-[#eadfff] bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] px-6 pb-8 pt-8 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-9 sm:pt-10 lg:px-12 lg:py-11">
    <div aria-hidden="true" class="absolute -right-24 -top-28 -z-10 h-80 w-80 rounded-full border-[26px] border-white/45"></div>
    <div aria-hidden="true" class="absolute -bottom-20 left-1/3 -z-10 h-48 w-48 rounded-full bg-[#d9c3ff]/40 blur-2xl"></div>
    <div class="relative z-10 grid items-center gap-8 lg:grid-cols-[1.02fr_.98fr] lg:gap-10">
        <div class="max-w-[600px]">
                <p class="inline-flex -rotate-2 items-center gap-2 rounded-full bg-[#c9f36b] px-4 py-2 text-[10px] font-black uppercase tracking-[.13em] text-[#33244b] shadow-sm sm:text-xs">
                    <span class="h-2 w-2 rounded-full bg-[#6a3db2]"></span> Ruang aman untukmu
                </p>
                <h1 id="hero-judul" class="mt-5 max-w-[620px] font-heading text-[2.3rem] font-extrabold leading-[1] tracking-[-.05em] text-[#38215f] sm:text-[2.9rem] lg:text-[3.05rem] xl:text-[3.4rem]">
                    Kenali Perasaanmu, <span class="text-[#7a43c5]">Pahami Dirimu.</span>
                </h1>
                <p class="mt-5 max-w-[480px] text-sm font-semibold leading-relaxed text-[#65577b] sm:text-base">
                    Setiap perasaan yang kamu rasakan itu wajar dan punya cerita tersendiri. Mari kenali bersama, satu perasaan dulu.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#kartu-emosi" class="inline-flex items-center gap-2 rounded-full bg-[#6230b3] px-6 py-3 text-xs font-extrabold text-white shadow-lg shadow-violet-300/60 transition hover:-translate-y-1 hover:bg-[#51239d]">
                        <span>Jelajahi Perasaan</span><span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('story') }}" class="inline-flex items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/80 px-5 py-3 text-xs font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white">Ruang Cerita</a>
                </div>
            </div>
        <img src="{{ asset('assets/pages/kenali-perasaan/heading 2.png') }}" alt="Ilustrasi tujuh perasaan yang bisa dikenali di SAPA JIWA" class="mx-auto w-full max-w-[560px] rounded-[1.4rem] object-contain" width="1859" height="846" fetchpriority="high">
    </div>
</section>

    <section id="kartu-emosi" class="mt-10" aria-labelledby="kartu-judul">
        <div class="max-w-[620px]">
            <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#8a65bd]">Tujuh perasaan</p>
            <h2 id="kartu-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl">Setiap Perasaan Punya Cerita</h2>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#76698b]">
                Pilih kartu yang paling mendekati perasaanmu. Tidak ada data yang dikirim atau disimpan dari halaman ini.
            </p>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($feelings as $feeling)
                <button type="button"
                        data-dialog-target="dialog-{{ $feeling['slug'] }}"
                        aria-haspopup="dialog"
                        class="group flex flex-col items-center rounded-[1.4rem] border border-[#eee5fb] bg-white px-5 py-6 text-center shadow-[0_10px_30px_-24px_rgba(65,35,108,.55)] transition hover:-translate-y-1 hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] {{ $feeling['ring'] }}">
                    <span class="flex h-20 w-20 items-center justify-center rounded-2xl {{ $feeling['bg'] }} transition group-hover:scale-105">
                        <img src="{{ asset('assets/emotions/emotion-'.$feeling['slug'].'.png') }}" alt="Maskot perasaan {{ strtolower($feeling['label']) }}" class="h-16 w-16 object-contain" loading="lazy">
                    </span>
                    <span class="mt-4 block text-base font-extrabold text-[#382653]">{{ $feeling['label'] }}</span>
                    <span class="mt-1 block text-[11px] font-semibold leading-relaxed text-[#8b7d9f]">{{ $feeling['ringkas'] }}</span>
                    <span class="mt-4 block text-[10px] font-extrabold uppercase tracking-[.1em] {{ $feeling['teks'] }} group-hover:underline">Pahami lebih lanjut →</span>
                </button>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="cerita-judul" class="relative isolate mt-10 overflow-hidden rounded-[1.7rem] bg-[#1b1c31] px-6 py-8 text-white sm:px-9 sm:py-10">
        <div aria-hidden="true" class="absolute -right-16 -top-20 h-56 w-56 rounded-full border border-violet-300/20"></div>
        <div aria-hidden="true" class="absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-[#7a43c5]/30 blur-2xl"></div>
        <div class="relative z-10 grid gap-6 lg:grid-cols-[1.15fr_.85fr] lg:items-center">
            <div class="max-w-xl">
                <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#c9f36b]">Kamu tidak sendiri</p>
                <h2 id="cerita-judul" class="mt-2 font-heading text-xl font-extrabold leading-tight sm:text-2xl">Kalau ada yang mengganjal, kamu boleh bercerita.</h2>
                <p class="mt-2 text-xs font-semibold leading-relaxed text-white/70">
                    Tidak perlu menunggu terasa berat. Guru BK bisa mendengarkan dan membantu menyusun langkah kecil berikutnya.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('story') }}" class="inline-flex items-center gap-2 rounded-full bg-[#c9f36b] px-5 py-3 text-[10px] font-extrabold text-[#241334] transition hover:bg-[#d7f88b]">
                        Buka Ruang Cerita <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('bantuan') }}" class="inline-flex items-center gap-2 rounded-full border border-white/25 px-5 py-3 text-[10px] font-extrabold text-white transition hover:bg-white/10">Butuh Bantuan</a>
                </div>
            </div>
            <img src="{{ asset('assets/pages/kenali-perasaan/body/body bawah.png') }}" alt="Ilustrasi siswa berbagi cerita dengan Guru BK" class="w-full max-w-[396px] justify-self-center object-contain lg:justify-self-end" width="396" height="173" loading="lazy">
        </div>
    </section>

    @foreach ($feelings as $feeling)
        <dialog id="dialog-{{ $feeling['slug'] }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="dialog-{{ $feeling['slug'] }}-judul"
                aria-describedby="dialog-{{ $feeling['slug'] }}-ringkas"
                class="w-full max-w-lg rounded-[1.6rem] border border-[#eee5fb] bg-white p-6 text-[#241b3a] shadow-xl backdrop:bg-[#1b1c31]/60">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl {{ $feeling['bg'] }}">
                        <img src="{{ asset('assets/emotions/emotion-'.$feeling['slug'].'.png') }}" alt="" aria-hidden="true" class="h-11 w-11 object-contain">
                    </span>
                    <h2 id="dialog-{{ $feeling['slug'] }}-judul" class="text-xl font-extrabold tracking-tight text-[#382653]">
                        Perasaan {{ strtolower($feeling['label']) }}
                    </h2>
                </div>
                <button type="button" data-dialog-close
                        class="shrink-0 rounded-full border border-[#e4d9f5] px-3 py-1.5 text-xs font-bold text-[#5f5375] transition hover:bg-violet-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5]">
                    Tutup
                </button>
            </div>

            <p id="dialog-{{ $feeling['slug'] }}-ringkas" class="mt-4 text-sm font-semibold text-[#76698b]">{{ $feeling['ringkas'] }}</p>

            <p class="mt-3 text-sm leading-relaxed text-[#514568]">{{ $feeling['kenali'] }}</p>

            <div class="mt-4 rounded-xl {{ $feeling['bg'] }} px-4 py-3">
                <p class="text-[10px] font-black uppercase tracking-[.12em] {{ $feeling['teks'] }}">Langkah awal</p>
                <p class="mt-1 text-sm font-semibold leading-relaxed text-[#3b285a]">{{ $feeling['langkah'] }}</p>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('story') }}" class="rounded-full bg-[#6230b3] px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">
                    Ceritakan ke Guru BK
                </a>
                <button type="button" data-dialog-close
                        class="rounded-full border border-[#e4d9f5] px-4 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50">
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
