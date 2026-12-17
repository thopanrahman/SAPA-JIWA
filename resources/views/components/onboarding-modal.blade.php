@props([
    'autoOpen' => false,
])

@php
    $user = auth()->user();
    $isAuthenticated = $user !== null;
    $isCompleted = $isAuthenticated && $user->onboarding_completed_at !== null;
    $shouldAutoOpen = (bool) $autoOpen && $isAuthenticated && ! $isCompleted;
    $storageKey = $isAuthenticated
        ? 'sapa_jiwa_onboarding_v2_user_' . $user->user_id
        : 'sapa_jiwa_onboarding_v2_guest';
    $completeUrl = $isAuthenticated && Route::has('onboarding.complete')
        ? route('onboarding.complete')
        : '';
@endphp

<div id="sapa-onboarding-root"
     x-data="onboardingGuide"
     @sapa:open-onboarding.window="openGuide"
     @keydown.escape.window="handleEscape"
     @keydown.space.window="handleSpaceKey"
     data-mode="modal"
     data-auto-open="{{ $shouldAutoOpen ? '1' : '0' }}"
     data-completed="{{ $isCompleted ? '1' : '0' }}"
     data-authenticated="{{ $isAuthenticated ? '1' : '0' }}"
     data-storage-key="{{ $storageKey }}"
     data-complete-url="{{ $completeUrl }}">

    {{-- Latar gelap & dialog pop-up video animasi (khusus Dashboard & menu panduan) --}}
    <div x-show="open"
         x-cloak
         x-ref="dialog"
         tabindex="-1"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[70] overflow-y-auto bg-slate-950/75 p-2.5 backdrop-blur-xs focus:outline-hidden sm:p-5"
         role="dialog"
         aria-modal="true"
         aria-labelledby="onboarding-modal-title"
         @click.self="skip"
         @keydown.tab="trapFocus">

        <div class="mx-auto flex min-h-full max-w-4xl items-center justify-center">
            <div class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-3xl border border-purple-200/80 bg-white text-slate-800 shadow-2xl dark:border-purple-900/50 dark:bg-[#171226] dark:text-slate-100">

                <h2 id="onboarding-modal-title" class="sr-only">Panduan Video Animasi SAPA JIWA</h2>

                {{-- Header Player --}}
                <div class="border-b border-purple-100/90 bg-gradient-to-r from-[#f6efff] via-[#fbf8ff] to-[#f1e7ff] px-3.5 py-3 sm:px-6 sm:py-3.5 dark:border-purple-900/40 dark:from-[#211936] dark:via-[#1C152E] dark:to-[#241B3B]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#7138d3] text-white shadow-sm shadow-purple-500/30 sm:h-9 sm:w-9">
                                <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-[10px] font-black uppercase tracking-[.14em] text-[#7138d3] dark:text-purple-400">Panduan Visual · Tanpa Suara</p>
                                <p class="truncate text-xs font-extrabold text-[#2e1c4b] sm:text-sm dark:text-white">Cara Menggunakan SAPA JIWA</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                            <span class="hidden rounded-full bg-white/85 px-2.5 py-1 text-[11px] font-bold text-[#5B21B6] ring-1 ring-purple-100 sm:inline-flex dark:bg-purple-950/60 dark:text-purple-200 dark:ring-purple-800/60" x-text="stepCounterText" aria-live="polite">Scene 1 dari 9</span>
                            <button type="button"
                                    @click="skip"
                                    class="inline-flex min-h-[44px] shrink-0 items-center rounded-full bg-white/90 px-4 py-2 text-xs font-bold text-[#5c5070] shadow-2xs ring-1 ring-purple-200/80 transition hover:bg-white hover:text-[#4b238d] dark:bg-purple-950/60 dark:text-slate-200 dark:ring-purple-800/60 dark:hover:bg-purple-900/60">
                                Lewati
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Body: Panggung Video Simulasi + Panel Penjelasan Sinkron --}}
                <div class="flex-1 overflow-y-auto px-3.5 py-3.5 sm:px-6 sm:py-4">
                    <x-onboarding.stage :inline="false" />

                    <div class="mt-3.5 rounded-2xl border border-purple-100 bg-[#faf7ff] px-4 py-3.5 dark:border-purple-900/40 dark:bg-[#201833]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex rounded-full bg-[#ede5fa] px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200" x-text="currentSceneBadge">Scene 1 · Pengenalan</span>
                            <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400" x-show="reducedMotion" x-cloak>Mode gerak dikurangi aktif</span>
                        </div>
                        <h3 class="mt-1.5 font-heading text-base font-extrabold tracking-tight text-[#2e1c4b] sm:text-lg dark:text-white" x-text="currentSceneTitle">Mengenal SAPA JIWA</h3>
                        <p class="mt-1 text-xs leading-relaxed text-[#5c5070] sm:text-sm dark:text-slate-300" x-text="currentSceneDescription">
                            SAPA JIWA adalah ruang aman untuk belajar kesehatan mental dan menyampaikan cerita atau keluhan secara pribadi.
                        </p>
                    </div>
                </div>

                {{-- Footer Kontrol Video Animasi --}}
                <div class="border-t border-purple-100/90 bg-white px-3.5 py-3 sm:px-6 sm:py-3.5 dark:border-purple-900/40 dark:bg-[#161124]">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-purple-200/70 dark:bg-slate-800" aria-hidden="true">
                        <div x-ref="progressFill" class="sapa-video-progress-fill h-full rounded-full bg-[#7138d3] dark:bg-purple-400"></div>
                    </div>

                    <div class="mt-2.5 grid grid-cols-5 gap-1.5 sm:grid-cols-9" aria-label="Pilih scene panduan">
                        <button type="button" @click="goToStep1" aria-label="Scene 1: Beranda" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch1Class">1</button>
                        <button type="button" @click="goToStep2" aria-label="Scene 2: Masuk" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch2Class">2</button>
                        <button type="button" @click="goToStep3" aria-label="Scene 3: Dashboard" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch3Class">3</button>
                        <button type="button" @click="goToStep4" aria-label="Scene 4: Edukasi" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch4Class">4</button>
                        <button type="button" @click="goToStep5" aria-label="Scene 5: Perasaan" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch5Class">5</button>
                        <button type="button" @click="goToStep6" aria-label="Scene 6: Ruang Cerita" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch6Class">6</button>
                        <button type="button" @click="goToStep7" aria-label="Scene 7: Percakapan" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch7Class">7</button>
                        <button type="button" @click="goToStep8" aria-label="Scene 8: Profil dan Fitur Lain" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch8Class">8</button>
                        <button type="button" @click="goToStep9" aria-label="Scene 9: Penutup" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-2 text-xs font-extrabold transition" :class="ch9Class">9</button>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button"
                                    @click="togglePlay"
                                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl bg-[#7138d3] px-4 py-2 text-xs font-extrabold text-white shadow-xs transition hover:bg-[#5B21B6] dark:bg-purple-600 dark:hover:bg-purple-500">
                                <span x-text="playPauseLabel">Jeda</span>
                            </button>

                            <button type="button"
                                    @click="replay"
                                    class="inline-flex min-h-[44px] items-center gap-1 rounded-xl border border-purple-200 bg-white px-3.5 py-2 text-xs font-bold text-[#5B21B6] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#231B38] dark:text-purple-200 dark:hover:bg-purple-900/50">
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
                                <span>Scene Berikutnya</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </div>

                        <button type="button"
                                @click="finish"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#2e1c4b] px-4 py-2 text-xs font-extrabold text-white transition hover:bg-[#43286d] dark:bg-purple-500 dark:hover:bg-purple-400">
                            Mulai Menggunakan SAPA JIWA
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
