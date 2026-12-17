{{-- Container Video Panduan Animasi Langsung di Dalam Halaman Beranda (Tanpa Pop-up / Modal) --}}
<section id="panduan-penggunaan"
         aria-labelledby="panduan-beranda-judul"
         x-data="onboardingGuide"
         data-mode="inline"
         data-auto-play="1"
         data-auto-open="0"
         data-completed="0"
         data-authenticated="{{ auth()->check() ? '1' : '0' }}"
         data-storage-key="sapa_jiwa_home_guide_seen_v2"
         data-complete-url=""
         class="mt-8 rounded-[1.8rem] border border-[#e6d9fb] bg-white p-5 shadow-[0_14px_45px_-30px_rgba(91,48,151,.35)] sm:mt-10 sm:p-7 dark:border-purple-900/50 dark:bg-[#1A1429]">

    {{-- Header Container --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-2xl">
            <p class="text-xs font-black uppercase tracking-[.12em] text-[#7540c2] dark:text-purple-400">Panduan Visual · Tanpa Suara</p>
            <h2 id="panduan-beranda-judul" class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#382653] sm:text-2xl dark:text-white">
                Kenali Cara Menggunakan SAPA JIWA
            </h2>
            <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#65577b] sm:text-sm dark:text-slate-300">
                Tonton simulasi singkat ini untuk melihat alur penggunaan SAPA JIWA dari beranda, ruang cerita, hingga percakapan pribadi.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <span x-show="isInlineActive" class="rounded-full bg-[#f4ecff] px-3 py-1.5 text-xs font-bold text-[#6230b3] dark:bg-purple-950/70 dark:text-purple-200" x-text="stepCounterText" aria-live="polite">Scene 1 dari 9</span>
            <button type="button"
                    x-show="isInlineActive"
                    @click="skip"
                    class="inline-flex min-h-[44px] items-center rounded-full border border-[#dfd0f7] bg-white px-4 py-2 text-xs font-bold text-[#5c5070] transition hover:bg-purple-50 hover:text-[#4b238d] dark:border-purple-800/60 dark:bg-[#231B38] dark:text-slate-200 dark:hover:bg-purple-900/50">
                Lewati Panduan
            </button>
        </div>
    </div>

    {{-- Keadaan Ringkas Saat Panduan Dilewati --}}
    <div x-show="skippedInline"
         x-cloak
         class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-purple-100 bg-[#faf7ff] px-4 py-3.5 dark:border-purple-900/50 dark:bg-[#201833]">
        <p class="text-xs font-semibold text-[#5c5070] sm:text-sm dark:text-slate-300">
            Panduan visual dilewati. Kamu tetap bisa memutarnya kapan saja dari sini.
        </p>
        <button type="button"
                @click="restoreInline"
                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-[#6230b3] px-4 py-2 text-xs font-extrabold text-white transition hover:bg-[#51239d] dark:bg-purple-600 dark:hover:bg-purple-500">
            Putar Ulang Panduan
        </button>
    </div>

    {{-- Konten Player Video Animasi (2 Kolom Proporsional di Desktop, Ringkas di Mobile) --}}
    <div x-show="isInlineActive" class="mt-5 grid gap-5 lg:grid-cols-[1.28fr_.72fr] lg:items-start">
        {{-- Kolom Kiri: Area Pemutar Video Animasi --}}
        <x-onboarding.stage :inline="true" />

        {{-- Kolom Kanan: Penjelasan Adegan Sinkron & Kontrol Video --}}
        <div class="flex h-full flex-col justify-between gap-4 rounded-2xl border border-purple-100 bg-[#faf7ff] p-4 dark:border-purple-900/40 dark:bg-[#201833]">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex rounded-full bg-[#ede5fa] px-2.5 py-1 text-xs font-black uppercase tracking-wider text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200" x-text="currentSceneBadge">Scene 1 · Pengenalan</span>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400" x-show="reducedMotion" x-cloak>Mode gerak dikurangi</span>
                </div>
                <h3 class="mt-2 font-heading text-base font-extrabold tracking-tight text-[#2e1c4b] sm:text-lg dark:text-white" x-text="currentSceneTitle">Mengenal SAPA JIWA</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-[#5c5070] sm:text-sm dark:text-slate-300" x-text="currentSceneDescription">
                    SAPA JIWA adalah ruang aman untuk belajar kesehatan mental dan menyampaikan cerita atau keluhan secara pribadi.
                </p>
            </div>

            <div class="space-y-3 border-t border-purple-200/70 pt-3.5 dark:border-purple-900/50">
                {{-- Progress Bar + Indikator Waktu --}}
                <div>
                    <div class="mb-1.5 flex items-center justify-between text-xs font-bold text-[#5f4a7c] dark:text-slate-300">
                        <span>Progres Panduan</span>
                        <span x-text="timeLabel">0:00 / 0:56</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-purple-200/70 dark:bg-slate-800" aria-hidden="true">
                        <div x-ref="progressFill" class="sapa-video-progress-fill h-full rounded-full bg-[#6230b3] dark:bg-purple-400"></div>
                    </div>
                </div>

                {{-- 9 Tombol Chapter (area sentuh minimal 44x44 px di mobile & desktop) --}}
                <div class="grid grid-cols-5 gap-2" aria-label="Pilih scene panduan">
                    <button type="button" @click="goToStep1" aria-label="Scene 1: Beranda" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch1Class">1</button>
                    <button type="button" @click="goToStep2" aria-label="Scene 2: Masuk" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch2Class">2</button>
                    <button type="button" @click="goToStep3" aria-label="Scene 3: Dashboard" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch3Class">3</button>
                    <button type="button" @click="goToStep4" aria-label="Scene 4: Edukasi" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch4Class">4</button>
                    <button type="button" @click="goToStep5" aria-label="Scene 5: Perasaan" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch5Class">5</button>
                    <button type="button" @click="goToStep6" aria-label="Scene 6: Ruang Cerita" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch6Class">6</button>
                    <button type="button" @click="goToStep7" aria-label="Scene 7: Percakapan" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch7Class">7</button>
                    <button type="button" @click="goToStep8" aria-label="Scene 8: Profil dan Fitur Lain" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch8Class">8</button>
                    <button type="button" @click="goToStep9" aria-label="Scene 9: Penutup" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch9Class">9</button>
                </div>

                {{-- Kontrol Play/Pause, Ulangi, Sebelumnya, Berikutnya --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="togglePlay"
                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl bg-[#6230b3] px-4 py-2 text-xs font-extrabold text-white shadow-xs transition hover:bg-[#51239d] dark:bg-purple-600 dark:hover:bg-purple-500">
                        <span x-text="playPauseLabel">Putar</span>
                    </button>

                    <button type="button"
                            @click="replay"
                            class="inline-flex min-h-[44px] items-center rounded-xl border border-purple-200 bg-white px-3.5 py-2 text-xs font-bold text-[#5B21B6] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#231B38] dark:text-purple-200 dark:hover:bg-purple-900/50">
                        Ulangi
                    </button>

                    <button type="button"
                            x-show="hasPrev"
                            x-cloak
                            @click="prev"
                            aria-label="Scene sebelumnya"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl border border-purple-200 bg-white px-3 py-2 text-xs font-bold text-[#5B21B6] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#231B38] dark:text-purple-200 dark:hover:bg-purple-900/50">
                        ←
                    </button>

                    <button type="button"
                            x-show="hasNext"
                            @click="next"
                            class="inline-flex min-h-[44px] items-center gap-1 rounded-xl border border-purple-200 bg-white px-3.5 py-2 text-xs font-bold text-[#5B21B6] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#231B38] dark:text-purple-200 dark:hover:bg-purple-900/50">
                        <span>Berikutnya</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>
