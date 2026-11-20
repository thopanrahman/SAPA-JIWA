@extends('layouts.dashboard')

@section('title', 'Tulis Keluhan Saya — SAPA JIWA')

@section('content')
@php
    // Metadata tampilan kartu emosi berdasarkan aset SAPA JIWA
    $emotionsMeta = [
        'senang' => [
            'label' => 'Senang',
            'desc' => 'Ada hal baik yang ingin disyukuri atau diceritakan.',
            'bg' => 'bg-[#fff8dc]',
            'active_border' => 'border-purple-600',
        ],
        'sedih' => [
            'label' => 'Sedih',
            'desc' => 'Sesuatu terasa berat dan kamu butuh didengarkan.',
            'bg' => 'bg-[#e9f1ff]',
            'active_border' => 'border-purple-600',
        ],
        'marah' => [
            'label' => 'Marah',
            'desc' => 'Ada batasan yang dilanggar atau rasa tidak adil.',
            'bg' => 'bg-[#ffeaea]',
            'active_border' => 'border-purple-600',
        ],
        'cemas' => [
            'label' => 'Cemas',
            'desc' => 'Pikiran berputar pada hal yang belum pasti.',
            'bg' => 'bg-[#f2e8ff]',
            'active_border' => 'border-purple-600',
        ],
        'kecewa' => [
            'label' => 'Kecewa',
            'desc' => 'Harapan dan kenyataan belum berjalan sesuai rencana.',
            'bg' => 'bg-[#fff0e2]',
            'active_border' => 'border-purple-600',
        ],
        'bingung' => [
            'label' => 'Bingung',
            'desc' => 'Terlalu banyak pilihan atau beban yang menumpuk.',
            'bg' => 'bg-[#f0eaff]',
            'active_border' => 'border-purple-600',
        ],
        'lelah' => [
            'label' => 'Lelah',
            'desc' => 'Tenaga dan pikiranmu sedang terkuras hari ini.',
            'bg' => 'bg-[#eef0ff]',
            'active_border' => 'border-purple-600',
        ],
    ];

    // Styling container kategori tanpa logo/ikon (warna container sesuai kategori, bebas elemen hijau)
    $categoryContainers = [
        'akademik' => [
            'label' => 'Akademik',
            'desc' => 'Tugas sekolah, kesulitan memahami pelajaran, nilai, atau ujian',
            'border_default' => 'border-blue-200 dark:border-blue-900/60',
            'bg_default' => 'bg-blue-50/50 hover:bg-blue-50 dark:bg-blue-950/20 dark:hover:bg-blue-950/40',
            'text_title' => 'text-blue-900 dark:text-blue-300',
            'text_desc' => 'text-blue-700/80 dark:text-blue-400/80',
            'active_class' => 'border-blue-500 bg-blue-100/70 ring-2 ring-blue-400 shadow-md dark:border-blue-400 dark:bg-blue-900/50',
            'pill_color' => 'bg-blue-500 text-white',
        ],
        'pertemanan' => [
            'label' => 'Pertemanan',
            'desc' => 'Hubungan dengan teman sekelas, konflik sahabat, atau pergaulan',
            'border_default' => 'border-pink-200 dark:border-pink-900/60',
            'bg_default' => 'bg-pink-50/50 hover:bg-pink-50 dark:bg-pink-950/20 dark:hover:bg-pink-950/40',
            'text_title' => 'text-pink-900 dark:text-pink-300',
            'text_desc' => 'text-pink-700/80 dark:text-pink-400/80',
            'active_class' => 'border-pink-500 bg-pink-100/70 ring-2 ring-pink-400 shadow-md dark:border-pink-400 dark:bg-pink-900/50',
            'pill_color' => 'bg-pink-500 text-white',
        ],
        'keluarga' => [
            'label' => 'Keluarga',
            'desc' => 'Komunikasi di rumah, beban keluarga, atau suasana lingkungan rumah',
            'border_default' => 'border-amber-200 dark:border-amber-900/60',
            'bg_default' => 'bg-amber-50/50 hover:bg-amber-50 dark:bg-amber-950/20 dark:hover:bg-amber-950/40',
            'text_title' => 'text-amber-900 dark:text-amber-300',
            'text_desc' => 'text-amber-700/80 dark:text-amber-400/80',
            'active_class' => 'border-amber-500 bg-amber-100/70 ring-2 ring-amber-400 shadow-md dark:border-amber-400 dark:bg-amber-900/50',
            'pill_color' => 'bg-amber-500 text-white',
        ],
        'lingkungan' => [
            'label' => 'Lingkungan',
            'desc' => 'Kenyamanan belajar, fasilitas, suasana kelas, atau aturan sekolah',
            'border_default' => 'border-indigo-200 dark:border-indigo-900/60',
            'bg_default' => 'bg-indigo-50/50 hover:bg-indigo-50 dark:bg-indigo-950/20 dark:hover:bg-indigo-950/40',
            'text_title' => 'text-indigo-900 dark:text-indigo-300',
            'text_desc' => 'text-indigo-700/80 dark:text-indigo-400/80',
            'active_class' => 'border-indigo-500 bg-indigo-100/70 ring-2 ring-indigo-400 shadow-md dark:border-indigo-400 dark:bg-indigo-900/50',
            'pill_color' => 'bg-indigo-500 text-white',
        ],
        'pribadi' => [
            'label' => 'Pribadi',
            'desc' => 'Kecemasan diri, motivasi, emosi pribadi, atau rasa percaya diri',
            'border_default' => 'border-purple-200 dark:border-purple-900/60',
            'bg_default' => 'bg-purple-50/50 hover:bg-purple-50 dark:bg-purple-950/20 dark:hover:bg-purple-950/40',
            'text_title' => 'text-purple-900 dark:text-purple-300',
            'text_desc' => 'text-purple-700/80 dark:text-purple-400/80',
            'active_class' => 'border-purple-600 bg-purple-100/70 ring-2 ring-purple-500 shadow-md dark:border-purple-400 dark:bg-purple-900/50',
            'pill_color' => 'bg-purple-600 text-white',
        ],
    ];
@endphp

<div class="mx-auto max-w-5xl space-y-8" 
     x-data="{ 
         selectedFeeling: '{{ old('feeling', '') }}', 
         selectedCategory: '{{ old('category', '') }}',
         contentLength: {{ strlen(old('content', '')) }}
     }">

    {{-- Tombol Navigasi Kembali --}}
    <div>
        <a href="{{ route('student.complaints.index') }}" 
           class="inline-flex items-center gap-2 text-sm font-bold text-purple-600 transition-colors hover:text-purple-800 dark:text-purple-400 dark:hover:text-purple-300">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Keluhan Saya</span>
        </a>
    </div>

    {{-- Header Halaman Tulis Keluhan --}}
    <div class="rounded-3xl border border-purple-200/80 bg-gradient-to-br from-[#FAF5FF] via-white to-[#F2E8FF] p-6 sm:p-10 shadow-xs dark:border-purple-900/50 dark:from-[#1C1829] dark:via-[#191526] dark:to-[#161222]">
        <div class="inline-flex items-center gap-2 rounded-full bg-purple-100 px-4 py-1.5 text-xs font-bold text-purple-700 dark:bg-purple-950/80 dark:text-purple-300">
            <span class="h-2 w-2 rounded-full bg-purple-600 animate-pulse"></span>
            <span>Ruang Curhat & Keluhan Pribadi</span>
        </div>
        <h1 class="mt-4 font-heading text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl lg:text-4xl dark:text-white">
            Tulis Keluhan Saya
        </h1>
        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base dark:text-slate-300">
            Setiap perasaanmu berharga dan didengar. Ceritakan apa yang sedang kamu rasakan dengan tenang. Keluhan ini bersifat rahasia dan hanya dapat dibaca olehmu serta Guru BK.
        </p>
    </div>

    {{-- Formulir Tulis Keluhan --}}
    <form method="POST" action="{{ route('student.complaints.store') }}" class="space-y-8">
        @csrf

        {{-- =================================================================
             LANGKAH 1: PILIH PERASAAN (MASKOT EMOSI BISA DI-KLIK)
        ================================================================== --}}
        <fieldset class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-purple-600 text-sm font-extrabold text-white shadow-sm shadow-purple-600/30">
                    1
                </div>
                <div>
                    <legend class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">
                        Bagaimana perasaan Anda sekarang?
                    </legend>
                    <p class="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                        Klik gambar maskot emosi yang paling menggambarkan apa yang sedang kamu rasakan.
                    </p>
                </div>
            </div>

            {{-- Grid Kartu Emosi Berlogo yang Bisa Diklik --}}
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                @foreach ($feelings as $slug => $feeling)
                    @php
                        $meta = $emotionsMeta[$slug] ?? [
                            'label' => $feeling['label'],
                            'desc' => '',
                            'bg' => 'bg-purple-50',
                            'active_border' => 'border-purple-600',
                        ];
                    @endphp

                    <label class="group relative flex cursor-pointer flex-col items-center justify-between rounded-2xl border p-3.5 text-center transition-all duration-200 hover:-translate-y-1 hover:shadow-md focus-within:ring-2 focus-within:ring-purple-500"
                           :class="selectedFeeling === '{{ $slug }}' ? 'border-purple-600 bg-purple-50/90 shadow-md ring-2 ring-purple-500/80 dark:border-purple-400 dark:bg-purple-950/50' : 'border-slate-200 bg-white hover:border-purple-300 dark:border-slate-800 dark:bg-[#161622] dark:hover:border-purple-700'">
                        
                        {{-- Radio Input Asli --}}
                        <input type="radio" 
                               name="feeling" 
                               value="{{ $slug }}" 
                               x-model="selectedFeeling"
                               class="sr-only" 
                               @checked(old('feeling') === $slug) 
                               required>

                        {{-- Indikator Centang Terpilih --}}
                        <div x-show="selectedFeeling === '{{ $slug }}'" 
                             x-cloak
                             class="absolute right-2 top-2 flex h-5 w-5 items-center justify-center rounded-full bg-purple-600 text-white shadow-xs">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </div>

                        {{-- Wadah Gambar Maskot Emosi SAPA JIWA (Bisa Diklik) --}}
                        <div class="flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-2xl {{ $meta['bg'] }} transition-transform duration-200 group-hover:scale-105 shadow-2xs">
                            <img src="{{ asset('assets/emotions/emotion-'.$slug.'.png') }}" 
                                 alt="Maskot emosi {{ $feeling['label'] }}" 
                                 class="h-12 w-12 sm:h-16 sm:w-16 object-contain"
                                 loading="lazy">
                        </div>

                        {{-- Label Emosi --}}
                        <div class="mt-3 w-full">
                            <span class="block text-sm font-extrabold text-slate-900 group-hover:text-purple-600 transition-colors dark:text-white dark:group-hover:text-purple-300">
                                {{ $feeling['label'] }}
                            </span>
                            @if (!empty($meta['desc']))
                                <span class="mt-1 hidden text-[11px] font-medium leading-tight text-slate-500 sm:line-clamp-2 dark:text-slate-400">
                                    {{ $meta['desc'] }}
                                </span>
                            @endif
                        </div>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- =================================================================
             LANGKAH 2: PILIH KATEGORI KELUHAN
             (Container diberi warna sesuai kategori, TANPA LOGO/IKON)
        ================================================================== --}}
        <fieldset class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-purple-600 text-sm font-extrabold text-white shadow-sm shadow-purple-600/30">
                    2
                </div>
                <div>
                    <legend class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">
                        Kategori Keluhan
                    </legend>
                    <p class="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                        Pilih kategori yang paling sesuai dengan topik yang ingin kamu ceritakan.
                    </p>
                </div>
            </div>

            {{-- Grid Container Pilihan Kategori Berwarna (Murni Warna Tanpa Logo) --}}
            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $slug => $category)
                    @php
                        $cStyle = $categoryContainers[$slug] ?? [
                            'label' => $category['label'],
                            'desc' => 'Keluhan terkait topik ini',
                            'border_default' => 'border-purple-200',
                            'bg_default' => 'bg-purple-50/50 hover:bg-purple-50',
                            'text_title' => 'text-purple-900',
                            'text_desc' => 'text-purple-700/80',
                            'active_class' => 'border-purple-600 bg-purple-100 ring-2 ring-purple-500',
                            'pill_color' => 'bg-purple-600 text-white',
                        ];
                    @endphp

                    <label class="relative flex cursor-pointer flex-col justify-between rounded-2xl border p-5 transition-all duration-200 hover:-translate-y-1 hover:shadow-md focus-within:ring-2 focus-within:ring-purple-500 {{ $cStyle['border_default'] }} {{ $cStyle['bg_default'] }}"
                           :class="selectedCategory === '{{ $slug }}' ? '{{ $cStyle['active_class'] }}' : ''">
                        
                        {{-- Radio Input Kategori --}}
                        <input type="radio" 
                               name="category" 
                               value="{{ $slug }}" 
                               x-model="selectedCategory"
                               class="sr-only" 
                               @checked(old('category') === $slug) 
                               required>

                        {{-- Bagian Atas: Label & Badge Terpilih --}}
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-base font-extrabold {{ $cStyle['text_title'] }}">
                                {{ $category['label'] }}
                            </span>
                            
                            {{-- Indikator Saat Dipilih --}}
                            <div class="flex h-5 w-5 items-center justify-center rounded-full border border-current"
                                 :class="selectedCategory === '{{ $slug }}' ? '{{ $cStyle['pill_color'] }} border-transparent' : 'opacity-30'">
                                <span x-show="selectedCategory === '{{ $slug }}'" x-cloak class="text-[10px] font-bold leading-none">✓</span>
                            </div>
                        </div>

                        {{-- Bagian Bawah: Penjelasan Singkat Kategori (Tanpa Logo) --}}
                        <p class="mt-3 text-xs leading-relaxed {{ $cStyle['text_desc'] }}">
                            {{ $cStyle['desc'] }}
                        </p>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- =================================================================
             LANGKAH 3: TULISKAN CERITA KELUHAN
        ================================================================== --}}
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-purple-600 text-sm font-extrabold text-white shadow-sm shadow-purple-600/30">
                        3
                    </div>
                    <div>
                        <label for="content" class="text-base sm:text-lg font-bold text-slate-900 dark:text-white block">
                            Ceritakan Keluhan Anda
                        </label>
                        <p class="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                            Tuliskan secara jujur dan apa adanya. Tidak perlu khawatir tentang pilihan kata.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Kolom Isian Cerita --}}
            <div class="mt-6">
                <textarea id="content" 
                          name="content" 
                          rows="8" 
                          required 
                          maxlength="5000"
                          x-on:input="contentLength = $event.target.value.length"
                          class="block w-full rounded-2xl border border-slate-300 bg-[#FAF9FC] p-4 text-sm sm:text-base leading-relaxed text-slate-800 shadow-2xs transition-colors placeholder:text-slate-400 focus:border-purple-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-500/15 dark:border-slate-700 dark:bg-[#151520] dark:text-slate-100 dark:focus:bg-[#1C1C2A]"
                          placeholder="Tuliskan apa yang sedang terjadi, bagaimana perasaanmu, dan bantuan apa yang kamu harapkan dari Guru BK...">{{ old('content') }}</textarea>
                
                {{-- Penghitung Karakter --}}
                <div class="mt-2.5 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span>Maksimal 5.000 karakter.</span>
                    <span :class="contentLength > 4500 ? 'text-amber-600 font-bold' : ''">
                        <span x-text="contentLength"></span> / 5.000
                    </span>
                </div>
            </div>
        </div>

        {{-- =================================================================
             LANGKAH 4: PENANDA SITUASI MENDESAK (PRIORITAS)
        ================================================================== --}}
        <div class="rounded-3xl border border-rose-200 bg-rose-50/70 p-6 sm:p-7 dark:border-rose-900/50 dark:bg-rose-950/20">
            <label class="flex cursor-pointer items-start gap-3.5 text-sm text-rose-950 dark:text-rose-200">
                <input type="checkbox" 
                       name="is_urgent" 
                       value="1" 
                       @checked(old('is_urgent'))
                       class="mt-1 h-5 w-5 rounded-lg border-rose-300 text-purple-600 focus:ring-purple-500/30">
                <div>
                    <span class="font-extrabold text-rose-900 dark:text-rose-300 block text-sm sm:text-base">
                        Tandai sebagai situasi mendesak / butuh perhatian segera
                    </span>
                    <p class="mt-1 text-xs leading-relaxed text-rose-800/90 dark:text-rose-300/80">
                        Gunakan hanya untuk risiko keselamatan, ancaman bahaya, perundungan berat, atau risiko menyakiti diri. Ini bukan kategori keluhan biasa, dan sistem tidak menjanjikan respons instan.
                    </p>
                </div>
            </label>
        </div>

        {{-- =================================================================
             TOMBOL AKSI: SEMUA TOMBOL WARNA UNGU ATAU PUTIH (BEBAS HIJAU)
        ================================================================== --}}
        <div class="flex flex-wrap items-center gap-4 pt-2">
            {{-- Tombol Kirim: Warna Ungu Utama --}}
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2.5 rounded-2xl bg-purple-600 px-8 py-3.5 text-base font-bold text-white shadow-lg shadow-purple-600/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-purple-700 focus:outline-none focus:ring-4 focus:ring-purple-500/20">
                <span>Kirim Keluhan</span>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
            </button>

            {{-- Tombol Batal: Warna Putih Bersih --}}
            <a href="{{ route('student.complaints.index') }}" 
               class="inline-flex items-center justify-center rounded-2xl border border-purple-200 bg-white px-7 py-3.5 text-base font-bold text-purple-700 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:bg-purple-50 dark:border-purple-900/60 dark:bg-[#1C1C2A] dark:text-purple-300 dark:hover:bg-purple-950/40">
                Batal
            </a>
        </div>
    </form>

    {{-- Banner Informasi Keamanan & Perlindungan Siswa --}}
    <div class="rounded-2xl border border-purple-100 bg-white p-5 text-xs sm:text-sm text-slate-600 shadow-2xs dark:border-slate-800 dark:bg-[#1C1C2A] dark:text-slate-300 flex items-start gap-3">
        <svg class="h-5 w-5 shrink-0 text-purple-600 dark:text-purple-400 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
        </svg>
        <p class="leading-relaxed">
            Jika kamu sedang berada dalam bahaya mendesak atau situasi darurat di sekolah, segera temui Guru BK, wali kelas, atau orang dewasa yang kamu percayai secara langsung. SAPA JIWA hadir sebagai ruang pendampingan yang aman untukmu.
        </p>
    </div>

</div>
@endsection
