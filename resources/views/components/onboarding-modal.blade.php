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
     data-auto-open="{{ $shouldAutoOpen ? '1' : '0' }}"
     data-completed="{{ $isCompleted ? '1' : '0' }}"
     data-authenticated="{{ $isAuthenticated ? '1' : '0' }}"
     data-storage-key="{{ $storageKey }}"
     data-complete-url="{{ $completeUrl }}">

    {{-- Backdrop & Dialog Modal --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs"
         role="dialog"
         aria-modal="true"
         aria-labelledby="onboarding-modal-title">

        <div @click.away="skip"
             class="relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl border border-purple-200/80 bg-white text-slate-800 shadow-2xl dark:border-purple-900/50 dark:bg-[#1A1429] dark:text-slate-100">

            {{-- Header Progres & Tombol Lewati --}}
            <div class="border-b border-purple-100/90 bg-gradient-to-r from-[#f6efff] via-[#fbf8ff] to-[#f1e7ff] px-5 pt-5 pb-4 sm:px-6 dark:border-purple-900/40 dark:from-[#211936] dark:via-[#1C152E] dark:to-[#241B3B]">
                <div class="flex items-center justify-between gap-3">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/90 px-3 py-1 text-xs font-extrabold text-[#6430b5] shadow-2xs dark:bg-purple-950/70 dark:text-purple-300">
                        <span class="h-2 w-2 rounded-full bg-[#7138d3] dark:bg-purple-400"></span>
                        <span x-text="stepCounterText">Langkah 1 dari 5</span>
                    </span>

                    <button type="button"
                            @click="skip"
                            class="inline-flex min-h-[36px] items-center rounded-full px-3 py-1.5 text-xs font-bold text-[#65577b] transition hover:bg-purple-100/80 hover:text-[#4b238d] dark:text-slate-300 dark:hover:bg-purple-900/50 dark:hover:text-white">
                        Lewati
                    </button>
                </div>

                {{-- Progress Bar (CSP-safe via Tailwind width classes) --}}
                <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bg-purple-200/70 dark:bg-slate-800" aria-hidden="true">
                    <div class="h-full rounded-full bg-[#7138d3] transition-all duration-300 dark:bg-purple-400"
                         :class="progressWidthClass"></div>
                </div>
            </div>

            {{-- Konten Langkah Interaktif --}}
            <div class="flex-1 overflow-y-auto px-5 py-5 sm:px-6 sm:py-6">

                {{-- LANGKAH 1: Mengenal SAPA JIWA --}}
                <div x-show="isStep1" class="space-y-4">
                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-purple-100 text-[#6832bc] dark:bg-purple-950/70 dark:text-purple-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7a43c5] dark:text-purple-400">Mengenal SAPA JIWA</p>
                        <h2 id="onboarding-modal-title" class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#2e1c4b] sm:text-2xl dark:text-white">
                            Ruang Aman untuk Belajar &amp; Bercerita
                        </h2>
                        <p class="mt-2.5 text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                            SAPA JIWA membantumu memahami kesehatan mental dengan bahasa yang sederhana sekaligus menjadi tempat untuk menyampaikan cerita atau keluhan yang sedang kamu hadapi.
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-purple-100 bg-[#faf7ff] p-3.5 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <p class="text-xs font-extrabold text-[#38215f] dark:text-white">Informasi Edukasi</p>
                            <p class="mt-1 text-xs leading-relaxed text-[#65577b] dark:text-slate-300">
                                Kenali perasaanmu, baca kata penyemangat, dan pelajari cara menghadapi masalah sehari-hari.
                            </p>
                        </div>
                        <div class="rounded-2xl border border-purple-100 bg-[#faf7ff] p-3.5 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <p class="text-xs font-extrabold text-[#38215f] dark:text-white">Ruang Cerita</p>
                            <p class="mt-1 text-xs leading-relaxed text-[#65577b] dark:text-slate-300">
                                Tuliskan cerita atau keluhanmu kapan saja saat terasa berat untuk dipendam sendiri.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- LANGKAH 2: Menjelajahi Informasi --}}
                <div x-show="isStep2" x-cloak class="space-y-4">
                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7a43c5] dark:text-purple-400">Menjelajahi Informasi</p>
                        <h2 class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#2e1c4b] sm:text-2xl dark:text-white">
                            Temukan Bacaan yang Mudah Dipahami
                        </h2>
                        <p class="mt-2.5 text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                            Kamu bisa menjelajahi informasi kesehatan mental melalui menu utama kapan saja, baik sebelum maupun sesudah bercerita.
                        </p>
                    </div>

                    <ul class="space-y-2.5 text-xs">
                        <li class="flex items-start gap-3 rounded-2xl border border-purple-100 bg-[#faf7ff] p-3 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-purple-600 text-[11px] font-black text-white">1</span>
                            <div>
                                <p class="font-extrabold text-[#38215f] dark:text-white">Kenali Perasaan</p>
                                <p class="mt-0.5 leading-relaxed text-[#65577b] dark:text-slate-300">Pahami rasa cemas, sedih, marah, atau lelah yang sedang kamu rasakan.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 rounded-2xl border border-purple-100 bg-[#faf7ff] p-3 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-purple-600 text-[11px] font-black text-white">2</span>
                            <div>
                                <p class="font-extrabold text-[#38215f] dark:text-white">Pesan untuk Jiwa</p>
                                <p class="mt-0.5 leading-relaxed text-[#65577b] dark:text-slate-300">Baca kalimat penyemangat singkat saat harimu terasa berat.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 rounded-2xl border border-purple-100 bg-[#faf7ff] p-3 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-purple-600 text-[11px] font-black text-white">3</span>
                            <div>
                                <p class="font-extrabold text-[#38215f] dark:text-white">Butuh Bantuan</p>
                                <p class="mt-0.5 leading-relaxed text-[#65577b] dark:text-slate-300">Lihat panduan langkah mencari dukungan, termasuk komunikasi sehat bersama orang tua.</p>
                            </div>
                        </li>
                    </ul>
                </div>

                {{-- LANGKAH 3: Memilih Kategori Cerita --}}
                <div x-show="isStep3" x-cloak class="space-y-4">
                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7a43c5] dark:text-purple-400">Memilih Kategori Cerita</p>
                        <h2 class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#2e1c4b] sm:text-2xl dark:text-white">
                            Pilih Topik yang Paling Dekat dengan Ceritamu
                        </h2>
                        <p class="mt-2.5 text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                            Saat menulis cerita, pilih satu kategori agar topikmu jelas. Selain Akademik dan Pertemanan, tiga kategori utama yang sering digunakan adalah:
                        </p>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="rounded-2xl border border-amber-200/80 bg-amber-50/70 p-3 dark:border-amber-800/50 dark:bg-amber-950/30">
                            <p class="font-extrabold text-amber-900 dark:text-amber-200">Keluarga</p>
                            <p class="mt-0.5 leading-relaxed text-amber-800/90 dark:text-amber-100/80">Contoh: beda pendapat dengan orang tua, sulit terbuka di rumah, atau suasana keluarga yang membuatmu tertekan.</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/70 p-3 dark:border-emerald-800/50 dark:bg-emerald-950/30">
                            <p class="font-extrabold text-emerald-900 dark:text-emerald-200">Lingkungan</p>
                            <p class="mt-0.5 leading-relaxed text-emerald-800/90 dark:text-emerald-100/80">Contoh: merasa tidak nyaman di lingkungan sekolah, pergaulan, atau sekitar tempat tinggal.</p>
                        </div>
                        <div class="rounded-2xl border border-purple-200/80 bg-purple-50/70 p-3 dark:border-purple-800/50 dark:bg-purple-950/30">
                            <p class="font-extrabold text-purple-900 dark:text-purple-200">Pribadi</p>
                            <p class="mt-0.5 leading-relaxed text-purple-800/90 dark:text-purple-100/80">Contoh: cemas, sedih berkepanjangan, kurang percaya diri, atau bingung dengan perasaan sendiri.</p>
                        </div>
                    </div>
                </div>

                {{-- LANGKAH 4: Menyampaikan Cerita --}}
                <div x-show="isStep4" x-cloak class="space-y-4">
                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.748.177-7.066.513C3.353 3.746 2.25 5.14 2.25 6.741v6.518z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7a43c5] dark:text-purple-400">Menyampaikan Cerita</p>
                        <h2 class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#2e1c4b] sm:text-2xl dark:text-white">
                            Tulis dengan Bahasamu Sendiri
                        </h2>
                        <p class="mt-2.5 text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                            Tidak perlu menunggu ceritamu rapi atau panjang. Kamu bisa mulai dari hal kecil melalui alur sederhana berikut:
                        </p>
                    </div>

                    <ol class="space-y-2.5 text-xs">
                        <li class="flex items-start gap-3 rounded-2xl border border-purple-100 bg-[#faf7ff] p-3 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#c9f36b] text-[11px] font-black text-[#2e1c4b]">1</span>
                            <p class="leading-relaxed text-[#5c5070] dark:text-slate-300"><strong class="text-[#38215f] dark:text-white">Buka menu Keluhan Saya</strong> lalu klik tombol tulis cerita baru.</p>
                        </li>
                        <li class="flex items-start gap-3 rounded-2xl border border-purple-100 bg-[#faf7ff] p-3 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#c9f36b] text-[11px] font-black text-[#2e1c4b]">2</span>
                            <p class="leading-relaxed text-[#5c5070] dark:text-slate-300"><strong class="text-[#38215f] dark:text-white">Pilih perasaan &amp; kategori</strong>, lalu tuliskan apa yang sedang kamu alami dan kirim.</p>
                        </li>
                        <li class="flex items-start gap-3 rounded-2xl border border-purple-100 bg-[#faf7ff] p-3 dark:border-purple-900/40 dark:bg-[#231B38]">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#c9f36b] text-[11px] font-black text-[#2e1c4b]">3</span>
                            <p class="leading-relaxed text-[#5c5070] dark:text-slate-300"><strong class="text-[#38215f] dark:text-white">Lanjutkan di menu Percakapan</strong> untuk mengirim pesan tambahan atau lampiran bila diperlukan.</p>
                        </li>
                    </ol>
                </div>

                {{-- LANGKAH 5: Privasi Pengguna --}}
                <div x-show="isStep5" x-cloak class="space-y-4">
                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-100 text-[#6832bc] dark:bg-purple-950/70 dark:text-purple-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-black uppercase tracking-[.14em] text-[#7a43c5] dark:text-purple-400">Privasi Pengguna</p>
                        <h2 class="mt-1 font-heading text-xl font-extrabold tracking-tight text-[#2e1c4b] sm:text-2xl dark:text-white">
                            Pahami Penjelasan Privasi Sebelum Bercerita
                        </h2>
                        <p class="mt-2.5 text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                            Sebelum menyampaikan cerita, luangkan waktu untuk memahami cara data akun dan ceritamu dikelola di SAPA JIWA agar kamu merasa lebih tenang saat menggunakannya.
                        </p>
                    </div>

                    <div class="space-y-2.5 rounded-2xl border border-purple-200/80 bg-[#faf7ff] p-4 text-xs leading-relaxed text-[#5c5070] dark:border-purple-900/40 dark:bg-[#231B38] dark:text-slate-300">
                        <p>
                            <strong class="text-[#38215f] dark:text-white">Terhubung dengan akunmu:</strong> SAPA JIWA menggunakan akun terverifikasi (bukan layanan anonim) sehingga riwayat ceritamu tersimpan rapi pada akunmu sendiri dan tidak dapat dilihat pengguna lain.
                        </p>
                        <p>
                            <strong class="text-[#38215f] dark:text-white">Batas layanan:</strong> SAPA JIWA bukan layanan darurat. Jika kamu berada dalam situasi mendesak, segera hubungi Guru BK, orang tua, atau orang dewasa tepercaya di sekitarmu.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Footer Navigasi & Indikator Titik --}}
            <div class="border-t border-purple-100/90 bg-white px-5 py-4 sm:px-6 dark:border-purple-900/40 dark:bg-[#161124]">
                {{-- Indikator Titik Langkah --}}
                <div class="mb-4 flex items-center justify-center gap-2" aria-label="Indikator langkah panduan">
                    <button type="button" @click="goToStep1" aria-label="Langkah 1" class="h-2.5 rounded-full transition-all" :class="dot1Class"></button>
                    <button type="button" @click="goToStep2" aria-label="Langkah 2" class="h-2.5 rounded-full transition-all" :class="dot2Class"></button>
                    <button type="button" @click="goToStep3" aria-label="Langkah 3" class="h-2.5 rounded-full transition-all" :class="dot3Class"></button>
                    <button type="button" @click="goToStep4" aria-label="Langkah 4" class="h-2.5 rounded-full transition-all" :class="dot4Class"></button>
                    <button type="button" @click="goToStep5" aria-label="Langkah 5" class="h-2.5 rounded-full transition-all" :class="dot5Class"></button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2">
                        <button type="button"
                                x-show="hasPrev"
                                x-cloak
                                @click="prev"
                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-2xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-extrabold text-[#5a2da8] transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-[#231B38] dark:text-purple-200 dark:hover:bg-purple-900/50">
                            <span aria-hidden="true">←</span>
                            <span>Kembali</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button"
                                x-show="hasNext"
                                @click="next"
                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-2xl bg-[#7138d3] px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-purple-500/25 transition hover:bg-[#5c29b8] dark:bg-purple-600 dark:hover:bg-purple-500">
                            <span>Selanjutnya</span>
                            <span aria-hidden="true">→</span>
                        </button>

                        <button type="button"
                                x-show="isLastStep"
                                x-cloak
                                @click="finish"
                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-2xl bg-[#7138d3] px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-purple-500/25 transition hover:bg-[#5c29b8] dark:bg-purple-600 dark:hover:bg-purple-500">
                            <span>Mulai Menggunakan SAPA JIWA</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
