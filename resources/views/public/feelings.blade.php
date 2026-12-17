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
            'langkah' => 'Tuliskan apa yang membuatmu senang hari ini. Kabar baik juga layak kamu bagikan kepada orang yang kamu percaya.',
            'bg' => 'bg-[#fff8dc] dark:bg-amber-950/60 dark:ring-1 dark:ring-amber-400/25',
            'ring' => 'group-hover:border-[#eccb5f]',
            'teks' => 'text-[#a9821f] dark:text-amber-300',
        ],
        [
            'slug' => 'sedih',
            'label' => 'Sedih',
            'ringkas' => 'Sesuatu terasa berat dan kamu butuh waktu.',
            'kenali' => 'Sedih bisa terasa sebagai lemas, ingin menyendiri, atau mudah menangis. Perasaan ini wajar dan tidak perlu dipaksa hilang.',
            'langkah' => 'Beri dirimu waktu. Bila sedih berlangsung lama atau mengganggu belajar, ceritakan kepada orang dewasa tepercaya atau guru BK di sekolah.',
            'bg' => 'bg-[#e9f1ff] dark:bg-sky-950/60 dark:ring-1 dark:ring-sky-400/25',
            'ring' => 'group-hover:border-[#8fb4ea]',
            'teks' => 'text-[#3f6bb0] dark:text-sky-300',
        ],
        [
            'slug' => 'marah',
            'label' => 'Marah',
            'ringkas' => 'Batasmu merasa dilanggar atau ada yang terasa tidak adil.',
            'kenali' => 'Marah sering disertai jantung berdebar, otot tegang, atau keinginan membalas. Amarah memberi tahu bahwa ada hal penting bagimu.',
            'langkah' => 'Tarik napas dan tunda keputusan besar. Bila perlu, sampaikan dengan tenang apa yang membuatmu marah kepada orang yang kamu percaya.',
            'bg' => 'bg-[#ffeaea] dark:bg-rose-950/60 dark:ring-1 dark:ring-rose-400/25',
            'ring' => 'group-hover:border-[#eb9292]',
            'teks' => 'text-[#b04444] dark:text-rose-300',
        ],
        [
            'slug' => 'cemas',
            'label' => 'Cemas',
            'ringkas' => 'Pikiran berputar pada hal yang belum pasti.',
            'kenali' => 'Cemas dapat terasa sebagai gelisah, sulit fokus, atau tegang menjelang ujian dan hal baru.',
            'langkah' => 'Tuliskan kekhawatiranmu satu per satu, lalu tandai mana yang bisa kamu kendalikan. Kamu bisa menyusun langkah kecilnya di Ruang Cerita.',
            'bg' => 'bg-[#f2e8ff] dark:bg-purple-950/70 dark:ring-1 dark:ring-purple-400/25',
            'ring' => 'group-hover:border-[#b891e8]',
            'teks' => 'text-[#7540c2] dark:text-purple-300',
        ],
        [
            'slug' => 'kecewa',
            'label' => 'Kecewa',
            'ringkas' => 'Harapan dan kenyataan belum bertemu.',
            'kenali' => 'Kecewa sering muncul setelah hasil yang tidak sesuai usaha, atau janji yang tidak ditepati.',
            'langkah' => 'Akui rasa kecewa tanpa menyalahkan diri berlebihan. Ceritakan apa yang kamu harapkan kepada orang yang kamu percaya.',
            'bg' => 'bg-[#fff0e2] dark:bg-orange-950/60 dark:ring-1 dark:ring-orange-400/25',
            'ring' => 'group-hover:border-[#e8b183]',
            'teks' => 'text-[#a9692c] dark:text-orange-300',
        ],
        [
            'slug' => 'bingung',
            'label' => 'Bingung',
            'ringkas' => 'Terlalu banyak pilihan atau informasi.',
            'kenali' => 'Bingung bisa membuat kamu berhenti di tengah jalan, sulit memutuskan, atau merasa kehilangan arah.',
            'langkah' => 'Pecah masalah menjadi bagian kecil dan pilih satu langkah pertama. Kamu bisa menuliskannya di Ruang Cerita untuk melihatnya lebih jelas.',
            'bg' => 'bg-[#e6f7f2] dark:bg-emerald-950/60 dark:ring-1 dark:ring-emerald-400/25',
            'ring' => 'group-hover:border-[#86cdbb]',
            'teks' => 'text-[#2c7f68] dark:text-emerald-300',
        ],
        [
            'slug' => 'lelah',
            'label' => 'Lelah',
            'ringkas' => 'Tenaga dan pikiranmu sedang terkuras.',
            'kenali' => 'Lelah bukan hanya soal tidur: bisa juga karena tugas menumpuk, tekanan sosial, atau beban yang dipendam.',
            'langkah' => 'Periksa istirahat dan beban harianmu. Bila lelah terus berlanjut, bicarakan dengan orang dewasa tepercaya atau guru BK di sekolah.',
            'bg' => 'bg-[#eef0ff] dark:bg-indigo-950/60 dark:ring-1 dark:ring-indigo-400/25',
            'ring' => 'group-hover:border-[#93a0e4]',
            'teks' => 'text-[#4a56a8] dark:text-indigo-300',
        ],
    ];
@endphp

@section('content')
    <section aria-labelledby="hero-judul" class="relative isolate overflow-hidden rounded-[2rem] border border-[#eadfff] bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] px-5 pb-8 pt-8 shadow-[0_18px_60px_-35px_rgba(91,48,151,.35)] sm:px-9 sm:pt-10 lg:px-12 lg:py-11 dark:border-purple-900/40 dark:from-[#1E1830] dark:via-[#161224] dark:to-[#1C1630]">
    <div aria-hidden="true" class="absolute -right-24 -top-28 -z-10 h-80 w-80 rounded-full border-[26px] border-white/45 dark:border-purple-900/20"></div>
    <div aria-hidden="true" class="absolute -bottom-20 left-1/3 -z-10 h-48 w-48 rounded-full bg-[#d9c3ff]/40 blur-2xl dark:bg-purple-950/40"></div>
    <div class="relative z-10 grid items-center gap-8 lg:grid-cols-[1.02fr_.98fr] lg:gap-10">
        <div class="max-w-[600px]">
                <p class="inline-flex -rotate-2 items-center gap-2 rounded-full bg-[#c9f36b] px-4 py-2 text-[11px] font-black uppercase tracking-[.12em] text-[#33244b] shadow-sm sm:text-xs">
                    <span class="h-2 w-2 rounded-full bg-[#6a3db2]"></span> Ruang aman untukmu
                </p>
                <h1 id="hero-judul" class="mt-5 max-w-[620px] font-heading text-[2.2rem] font-extrabold leading-[1.03] tracking-[-.045em] text-[#38215f] sm:text-[2.9rem] lg:text-[3.05rem] xl:text-[3.4rem] dark:text-white">
                    Kenali Perasaanmu, <span class="text-[#7a43c5] dark:text-purple-400">Pahami Dirimu.</span>
                </h1>
                <p class="mt-5 max-w-[480px] text-sm font-semibold leading-relaxed text-[#65577b] sm:text-base dark:text-slate-300">
                    Setiap perasaan yang kamu rasakan itu wajar dan punya cerita tersendiri. Mari kenali bersama, satu perasaan dulu.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#kartu-emosi" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#6230b3] px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-violet-300/60 transition hover:-translate-y-1 hover:bg-[#51239d] dark:shadow-none">
                        <span>Jelajahi Perasaan</span><span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#d7c4f1] bg-white/85 px-5 py-3 text-sm font-extrabold text-[#6230b3] transition hover:-translate-y-1 hover:bg-white dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-200 dark:hover:bg-purple-900/50">Ruang Cerita</a>
                </div>
            </div>
        <div class="relative mx-auto w-full max-w-[560px] overflow-hidden rounded-[1.6rem] border border-[#eadfff] shadow-[0_16px_40px_-20px_rgba(91,48,151,.25)] dark:border-purple-900/40">
            <img src="{{ asset('assets/pages/kenali-perasaan/heading 2.png') }}" alt="Ilustrasi tujuh perasaan yang bisa dikenali di SAPA JIWA" class="h-auto w-full object-cover dark:brightness-95" width="1859" height="846" fetchpriority="high">
        </div>
    </div>
</section>

    <section id="kartu-emosi" class="mt-10" aria-labelledby="kartu-judul">
        <div class="max-w-[620px]">
            <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7540c2] dark:text-purple-400">Tujuh perasaan</p>
            <h2 id="kartu-judul" class="mt-1 font-heading text-2xl font-extrabold tracking-tight text-[#382653] sm:text-3xl dark:text-white">Setiap Perasaan Punya Cerita</h2>
            <p class="mt-2 text-sm font-semibold leading-relaxed text-[#65577b] dark:text-slate-300">
                Pilih kartu yang paling mendekati perasaanmu. Tidak ada data yang dikirim atau disimpan dari halaman ini.
            </p>
        </div>

        <div class="mt-6 flex flex-wrap items-stretch justify-center gap-4">
            @foreach ($feelings as $feeling)
                <button type="button"
                        data-dialog-target="dialog-{{ $feeling['slug'] }}"
                        aria-haspopup="dialog"
                        class="group flex w-full flex-col items-center rounded-[1.4rem] border border-[#eee5fb] bg-white px-5 py-6 text-center shadow-[0_10px_30px_-24px_rgba(65,35,108,.55)] transition hover:-translate-y-1 hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] sm:w-[calc((100%-1rem)/2)] md:w-[calc((100%-2rem)/3)] lg:w-[calc((100%-3rem)/4)] dark:border-purple-900/40 dark:bg-[#1A1429] {{ $feeling['ring'] }}">
                    <span class="flex h-20 w-20 items-center justify-center rounded-2xl {{ $feeling['bg'] }} transition group-hover:scale-105">
                        <img src="{{ asset('assets/emotions/emotion-'.$feeling['slug'].'.png') }}" alt="Maskot perasaan {{ strtolower($feeling['label']) }}" class="h-16 w-16 object-contain drop-shadow-xs" loading="lazy">
                    </span>
                    <span class="mt-4 block text-base font-extrabold text-[#382653] dark:text-white">{{ $feeling['label'] }}</span>
                    <span class="mt-1.5 block text-xs font-semibold leading-relaxed text-[#76698b] dark:text-slate-300">{{ $feeling['ringkas'] }}</span>
                    <span class="mt-auto block pt-4 text-xs font-extrabold uppercase tracking-[.08em] {{ $feeling['teks'] }} group-hover:underline dark:text-purple-300">Pahami lebih lanjut →</span>
                </button>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="cerita-judul" class="relative isolate mt-10 overflow-hidden rounded-[1.7rem] bg-[#1b1c31] px-6 py-8 text-white sm:px-9 sm:py-10">
        <div aria-hidden="true" class="absolute -right-16 -top-20 h-56 w-56 rounded-full border border-violet-300/20"></div>
        <div aria-hidden="true" class="absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-[#7a43c5]/30 blur-2xl"></div>
        <div class="relative z-10 grid gap-6 lg:grid-cols-[1.15fr_.85fr] lg:items-center">
            <div class="max-w-xl">
                <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#c9f36b]">Kamu tidak sendiri</p>
                <h2 id="cerita-judul" class="mt-2 font-heading text-xl font-extrabold leading-tight sm:text-2xl">Kalau ada yang mengganjal, kamu boleh bercerita.</h2>
                <p class="mt-2.5 text-xs font-semibold leading-relaxed text-white/80 sm:text-sm">
                    Tidak perlu menunggu terasa berat. Kamu bisa mulai menuliskan ceritamu dan menyusun langkah kecil berikutnya di Ruang Cerita.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('story') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#c9f36b] px-5 py-3 text-xs font-extrabold text-[#241334] transition hover:bg-[#d7f88b]">
                        Buka Ruang Cerita <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('bantuan') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-white/25 px-5 py-3 text-xs font-extrabold text-white transition hover:bg-white/10">Butuh Bantuan</a>
                </div>
            </div>
            <img src="{{ asset('assets/pages/kenali-perasaan/body/body bawah.png') }}" alt="Ilustrasi siswa menuliskan cerita" class="w-full max-w-[396px] justify-self-center object-contain lg:justify-self-end" width="396" height="173" loading="lazy">
        </div>
    </section>

    @foreach ($feelings as $feeling)
        <dialog id="dialog-{{ $feeling['slug'] }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="dialog-{{ $feeling['slug'] }}-judul"
                aria-describedby="dialog-{{ $feeling['slug'] }}-ringkas"
                class="w-full max-w-lg rounded-[1.6rem] border border-[#eee5fb] bg-white p-6 text-[#241b3a] shadow-xl backdrop:bg-[#1b1c31]/60 dark:border-purple-900/40 dark:bg-[#1A1429] dark:text-white">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl {{ $feeling['bg'] }}">
                        <img src="{{ asset('assets/emotions/emotion-'.$feeling['slug'].'.png') }}" alt="" aria-hidden="true" class="h-11 w-11 object-contain">
                    </span>
                    <h2 id="dialog-{{ $feeling['slug'] }}-judul" class="text-xl font-extrabold tracking-tight text-[#382653] dark:text-white">
                        Perasaan {{ strtolower($feeling['label']) }}
                    </h2>
                </div>
                <button type="button" data-dialog-close
                        class="shrink-0 rounded-full border border-[#e4d9f5] px-3.5 py-2 text-xs font-bold text-[#5f5375] transition hover:bg-violet-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7a43c5] dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Tutup
                </button>
            </div>

            <p id="dialog-{{ $feeling['slug'] }}-ringkas" class="mt-4 text-sm font-semibold text-[#65577b] dark:text-slate-300">{{ $feeling['ringkas'] }}</p>

            <p class="mt-3 text-sm leading-relaxed text-[#514568] dark:text-slate-200">{{ $feeling['kenali'] }}</p>

            <div class="mt-4 rounded-xl {{ $feeling['bg'] }} px-4 py-3.5">
                <p class="text-xs font-black uppercase tracking-[.1em] {{ $feeling['teks'] }}">Langkah awal</p>
                <p class="mt-1 text-sm font-semibold leading-relaxed text-[#3b285a] dark:text-slate-100">{{ $feeling['langkah'] }}</p>
            </div>

            <div class="mt-5 flex flex-wrap gap-2.5">
                <a href="{{ route('story') }}" class="inline-flex min-h-[42px] items-center rounded-full bg-[#6230b3] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#51239d]">
                    Tulis di Ruang Cerita
                </a>
                <button type="button" data-dialog-close
                        class="inline-flex min-h-[42px] items-center rounded-full border border-[#e4d9f5] px-5 py-2.5 text-xs font-extrabold text-[#5f5375] transition hover:bg-violet-50 dark:border-purple-800/60 dark:text-slate-300 dark:hover:bg-purple-950/60">
                    Kembali ke kartu
                </button>
            </div>
        </dialog>
    @endforeach
@endsection
