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

    {{-- Latar gelap & dialog panduan --}}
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
         class="fixed inset-0 z-[70] overflow-y-auto bg-slate-950/70 p-3 backdrop-blur-xs focus:outline-hidden sm:p-5"
         role="dialog"
         aria-modal="true"
         aria-labelledby="onboarding-modal-title"
         @click.self="skip"
         @keydown.tab="trapFocus">

        <div class="mx-auto flex min-h-full max-w-4xl items-center justify-center">
            <div class="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-3xl border border-purple-200/80 bg-white text-slate-800 shadow-2xl dark:border-purple-900/50 dark:bg-[#171226] dark:text-slate-100">

                <h2 id="onboarding-modal-title" class="sr-only">Panduan Pengguna SAPA JIWA</h2>

                {{-- Header: identitas panduan, progres, dan tombol lewati --}}
                <div class="border-b border-purple-100/90 bg-gradient-to-r from-[#f6efff] via-[#fbf8ff] to-[#f1e7ff] px-4 pb-3.5 pt-4 sm:px-6 dark:border-purple-900/40 dark:from-[#211936] dark:via-[#1C152E] dark:to-[#241B3B]">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7138d3] text-white shadow-sm shadow-purple-500/30">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-black uppercase tracking-[.16em] text-[#7a43c5] dark:text-purple-400">Panduan Pengguna</p>
                                <p class="truncate text-sm font-extrabold text-[#2e1c4b] dark:text-white">Mengenal SAPA JIWA</p>
                            </div>
                        </div>

                        <button type="button"
                                @click="skip"
                                class="inline-flex min-h-[36px] shrink-0 items-center rounded-full bg-white/80 px-3 py-1.5 text-xs font-bold text-[#65577b] shadow-2xs ring-1 ring-purple-100 transition hover:bg-white hover:text-[#4b238d] dark:bg-purple-950/60 dark:text-slate-300 dark:ring-purple-900/60 dark:hover:bg-purple-900/60 dark:hover:text-white">
                            Lewati
                        </button>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3">
                        <span class="text-[11px] font-bold text-[#5f4a7c] dark:text-slate-300" x-text="stepCounterText" aria-live="polite">Langkah 1 dari 8</span>
                        <span class="text-[10px] font-medium text-[#8b7aa3] dark:text-slate-400">± 2 menit</span>
                    </div>

                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-purple-200/70 dark:bg-slate-800" aria-hidden="true">
                        <div class="h-full rounded-full bg-[#7138d3] transition-all duration-300 dark:bg-purple-400"
                             :class="progressWidthClass"></div>
                    </div>
                </div>

                {{-- Isi langkah: pratinjau halaman di kiri, penjelasan singkat di kanan --}}
                <div x-ref="stepPanel" class="flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5">

                    {{-- 1. Beranda --}}
                    <div x-show="isStep1" class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="sapa-jiwa · Beranda">
                            <div class="flex gap-2">
                                <div class="hidden w-16 shrink-0 rounded-lg bg-[#171126] p-1.5 sm:block">
                                    <div class="flex items-center gap-1">
                                        <span class="h-3.5 w-3.5 rounded bg-purple-500/50"></span>
                                        <span class="h-1 w-7 rounded bg-white/70"></span>
                                    </div>
                                    <div class="mt-2 space-y-1">
                                        <div class="h-2 rounded bg-purple-500"></div>
                                        <div class="h-2 rounded bg-white/10"></div>
                                        <div class="h-2 rounded bg-white/10"></div>
                                        <div class="h-2 rounded bg-white/10"></div>
                                        <div class="h-2 rounded bg-white/10"></div>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <div class="h-1.5 w-20 rounded bg-slate-300"></div>
                                            <div class="mt-1 h-1 w-28 rounded bg-slate-200"></div>
                                        </div>
                                        <div class="flex gap-1">
                                            <span class="h-4 w-4 rounded-full bg-purple-100 dark:bg-purple-900/60"></span>
                                            <span class="h-4 w-4 rounded-full bg-purple-100 dark:bg-purple-900/60"></span>
                                        </div>
                                    </div>
                                    <div class="rounded-lg bg-gradient-to-r from-[#EDE8F8] to-[#E3D9F6] p-2 dark:from-[#241b38] dark:to-[#1c162b]">
                                        <div class="h-1.5 w-24 rounded bg-purple-500/60"></div>
                                        <div class="mt-1 h-1 w-32 rounded bg-purple-400/30"></div>
                                        <div class="mt-2 inline-flex h-4 items-center rounded bg-purple-600 px-2 text-[7px] font-bold text-white">Mulai Bercerita</div>
                                    </div>
                                    <div class="grid grid-cols-3 gap-1.5">
                                        <div class="rounded-md border border-purple-100 bg-white p-1.5 dark:border-purple-900/50 dark:bg-[#1c1530]">
                                            <div class="h-3 w-3 rounded-full bg-purple-200"></div>
                                            <div class="mt-1 h-1 w-10 rounded bg-slate-300"></div>
                                        </div>
                                        <div class="rounded-md border border-purple-100 bg-white p-1.5 dark:border-purple-900/50 dark:bg-[#1c1530]">
                                            <div class="h-1 w-8 rounded bg-slate-300"></div>
                                            <div class="mt-1 h-3 w-3 rounded-full bg-purple-200"></div>
                                        </div>
                                        <div class="rounded-md border border-purple-100 bg-white p-1.5 dark:border-purple-900/50 dark:bg-[#1c1530]">
                                            <div class="h-1 w-10 rounded bg-slate-300"></div>
                                            <div class="mt-1 h-3 w-6 rounded bg-rose-100"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-purple-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-[#6832bc] dark:bg-purple-950/70 dark:text-purple-300">1 · Beranda</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Mulai dari ringkasan harianmu</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                Setelah masuk, kamu mendarat di Beranda. Di sini ada sapaan, ringkasan akun, serta akses cepat ke Kenali Perasaan dan Ruang Cerita.
                            </p>
                            <ul class="space-y-2 text-xs leading-relaxed text-[#5c5070] dark:text-slate-300">
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-purple-500"></span><span>Kartu <strong class="text-[#38215f] dark:text-white">Mulai Bercerita</strong> membuka formulir cerita baru.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-purple-500"></span><span>Kartu <strong class="text-[#38215f] dark:text-white">Ruang Cerita</strong> menampilkan status percakapanmu.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-purple-500"></span><span>Ikon lonceng di header membuka halaman notifikasi.</span></li>
                            </ul>
                        </div>
                    </div>

                    {{-- 2. Menu navigasi --}}
                    <div x-show="isStep2" x-cloak class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="Menu samping">
                            <div class="rounded-xl bg-[#171126] p-2 text-white">
                                <div class="flex items-center gap-1.5">
                                    <span class="h-4 w-4 rounded bg-purple-500/50"></span>
                                    <span class="text-[9px] font-extrabold tracking-tight">SAPA JIWA.</span>
                                </div>
                                <div class="mt-2 space-y-1">
                                    <div class="flex items-center gap-1.5 rounded-md bg-purple-600 px-1.5 py-1 text-[8px] font-semibold"><span class="h-1.5 w-1.5 rounded-full bg-white/80"></span>Dashboard</div>
                                    <div class="flex items-center gap-1.5 rounded-md px-1.5 py-1 text-[8px] text-slate-300"><span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>Keluhan Saya</div>
                                    <div class="flex items-center gap-1.5 rounded-md px-1.5 py-1 text-[8px] text-slate-300"><span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>Percakapan</div>
                                    <div class="flex items-center gap-1.5 rounded-md px-1.5 py-1 text-[8px] text-slate-300"><span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>Pengumuman</div>
                                    <div class="flex items-center gap-1.5 rounded-md px-1.5 py-1 text-[8px] text-slate-300"><span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>Laporkan Kendala</div>
                                    <div class="flex items-center gap-1.5 rounded-md px-1.5 py-1 text-[8px] text-slate-300"><span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>Panduan Pengguna</div>
                                </div>
                                <div class="mt-2 border-t border-white/10 pt-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-4 w-4 rounded-full bg-purple-500/35"></span>
                                        <div><div class="h-1 w-12 rounded bg-white/70"></div><div class="mt-1 h-1 w-8 rounded bg-purple-300/40"></div></div>
                                    </div>
                                    <div class="mt-1.5 text-[8px] text-rose-300">Keluar</div>
                                </div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">2 · Menu</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Temukan semua menu penting</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                Menu samping berisi Dashboard, Keluhan Saya, Percakapan, Pengumuman, Laporkan Kendala, dan Panduan Pengguna. Kartu profil dan tombol Keluar ada di bagian bawah.
                            </p>
                            <div class="rounded-2xl border border-purple-100 bg-[#faf7ff] p-3 text-xs leading-relaxed text-[#5c5070] dark:border-purple-900/40 dark:bg-[#231B38] dark:text-slate-300">
                                <p><strong class="text-[#38215f] dark:text-white">Di desktop:</strong> tutup menu lewat ikon kontrol di header sidebar. Saat menu tertutup, logo SAPA JIWA di header halaman berubah menjadi ikon menu saat disentuh kursor.</p>
                                <p class="mt-2"><strong class="text-[#38215f] dark:text-white">Di ponsel:</strong> buka menu lewat logo/ikon menu, lalu geser ke kiri untuk menutupnya. Tombol kontrol tetap tersedia.</p>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Informasi edukasi --}}
                    <div x-show="isStep3" x-cloak class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="Informasi edukasi">
                            <div class="grid grid-cols-3 gap-2">
                                <div class="rounded-xl border border-amber-200/70 bg-amber-50/80 p-2 text-center dark:border-amber-900/50 dark:bg-amber-950/30">
                                    <div class="mx-auto flex h-7 w-7 items-center justify-center rounded-full bg-white text-sm font-black text-amber-600 shadow-2xs dark:bg-amber-900/40 dark:text-amber-300">♥</div>
                                    <p class="mt-1 text-[8px] font-extrabold text-amber-900 dark:text-amber-200">Kenali Perasaan</p>
                                    <div class="mt-1 h-1 w-full rounded bg-amber-200/70"></div>
                                </div>
                                <div class="rounded-xl border border-sky-200/70 bg-sky-50/80 p-2 text-center dark:border-sky-900/50 dark:bg-sky-950/30">
                                    <div class="mx-auto flex h-7 w-7 items-center justify-center rounded-full bg-white text-sm font-black text-sky-600 shadow-2xs dark:bg-sky-900/40 dark:text-sky-300">“</div>
                                    <p class="mt-1 text-[8px] font-extrabold text-sky-900 dark:text-sky-200">Pesan untuk Jiwa</p>
                                    <div class="mt-1 h-1 w-full rounded bg-sky-200/70"></div>
                                </div>
                                <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/80 p-2 text-center dark:border-emerald-900/50 dark:bg-emerald-950/30">
                                    <div class="mx-auto flex h-7 w-7 items-center justify-center rounded-full bg-white text-sm font-black text-emerald-600 shadow-2xs dark:bg-emerald-900/40 dark:text-emerald-300">?</div>
                                    <p class="mt-1 text-[8px] font-extrabold text-emerald-900 dark:text-emerald-200">Butuh Bantuan</p>
                                    <div class="mt-1 h-1 w-full rounded bg-emerald-200/70"></div>
                                </div>
                            </div>
                            <div class="mt-2 rounded-xl border border-purple-100 bg-[#faf7ff] p-2 dark:border-purple-900/40 dark:bg-[#231B38]">
                                <div class="h-1.5 w-24 rounded bg-purple-300/70"></div>
                                <div class="mt-1 h-1 w-full rounded bg-purple-200/60"></div>
                                <div class="mt-1 h-1 w-4/5 rounded bg-purple-200/60"></div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">3 · Edukasi</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Kenali perasaan, temukan kata penguat</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                SAPA JIWA punya halaman edukasi yang bisa kamu baca kapan saja. Gunakan sebagai teman merenung, bukan sebagai diagnosis.
                            </p>
                            <ul class="space-y-2 text-xs leading-relaxed text-[#5c5070] dark:text-slate-300">
                                <li class="rounded-xl border border-purple-100 bg-[#faf7ff] p-2.5 dark:border-purple-900/40 dark:bg-[#231B38]"><strong class="text-[#38215f] dark:text-white">Kenali Perasaan</strong> — tujuh kartu perasaan: senang, sedih, marah, cemas, kecewa, bingung, dan lelah.</li>
                                <li class="rounded-xl border border-purple-100 bg-[#faf7ff] p-2.5 dark:border-purple-900/40 dark:bg-[#231B38]"><strong class="text-[#38215f] dark:text-white">Pesan untuk Jiwa</strong> — kalimat penyemangat singkat saat harimu terasa berat.</li>
                                <li class="rounded-xl border border-purple-100 bg-[#faf7ff] p-2.5 dark:border-purple-900/40 dark:bg-[#231B38]"><strong class="text-[#38215f] dark:text-white">Butuh Bantuan</strong> — panduan mencari dukungan dari orang tua, Guru BK, atau orang dewasa tepercaya.</li>
                            </ul>
                            <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">Kenali Perasaan bisa dibuka dari kartu di Beranda. Pesan untuk Jiwa dan Butuh Bantuan tersedia di halaman publik SAPA JIWA.</p>
                        </div>
                    </div>

                    {{-- 4. Ruang Cerita & kategori --}}
                    <div x-show="isStep4" x-cloak class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="Ruang Cerita · kategori">
                            <div class="rounded-xl border border-purple-100 bg-[#faf7ff] p-2.5 dark:border-purple-900/40 dark:bg-[#231B38]">
                                <p class="text-[8px] font-black uppercase tracking-wider text-purple-500 dark:text-purple-300">Ruang Cerita</p>
                                <p class="mt-0.5 text-[10px] font-extrabold text-[#38215f] dark:text-white">Pilih topik yang paling dekat</p>
                                <div class="mt-2 flex flex-wrap gap-1">
                                    <span class="rounded-full bg-blue-100 px-2 py-1 text-[8px] font-bold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">Akademik</span>
                                    <span class="rounded-full bg-pink-100 px-2 py-1 text-[8px] font-bold text-pink-700 dark:bg-pink-950/60 dark:text-pink-300">Pertemanan</span>
                                    <span class="rounded-full bg-amber-100 px-2 py-1 text-[8px] font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">Keluarga</span>
                                    <span class="rounded-full bg-emerald-100 px-2 py-1 text-[8px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">Lingkungan</span>
                                    <span class="rounded-full bg-purple-100 px-2 py-1 text-[8px] font-bold text-purple-700 dark:bg-purple-950/60 dark:text-purple-300">Pribadi</span>
                                </div>
                                <div class="mt-2 rounded-lg border border-purple-100 bg-white p-2 dark:border-purple-900/50 dark:bg-[#171226]">
                                    <div class="h-1 w-20 rounded bg-slate-300"></div>
                                    <div class="mt-1 h-1 w-full rounded bg-slate-200"></div>
                                    <div class="mt-1 h-1 w-5/6 rounded bg-slate-200"></div>
                                    <div class="mt-1 h-1 w-2/3 rounded bg-slate-200"></div>
                                </div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-pink-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-pink-700 dark:bg-pink-950/60 dark:text-pink-300">4 · Kategori</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Pilih satu kategori, tanpa menghakimi</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                Saat menulis cerita, pilih satu kategori agar topiknya lebih mudah dipahami. Ada lima pilihan:
                            </p>
                            <div class="grid gap-2 text-xs sm:grid-cols-2">
                                <div class="rounded-xl border border-blue-200/70 bg-blue-50/70 p-2.5 dark:border-blue-900/50 dark:bg-blue-950/30"><strong class="text-blue-900 dark:text-blue-200">Akademik</strong><p class="mt-0.5 leading-relaxed text-blue-800/90 dark:text-blue-100/80">Tugas, pelajaran, nilai, atau ujian.</p></div>
                                <div class="rounded-xl border border-pink-200/70 bg-pink-50/70 p-2.5 dark:border-pink-900/50 dark:bg-pink-950/30"><strong class="text-pink-900 dark:text-pink-200">Pertemanan</strong><p class="mt-0.5 leading-relaxed text-pink-800/90 dark:text-pink-100/80">Relasi, konflik, atau pergaulan dengan teman.</p></div>
                                <div class="rounded-xl border border-amber-200/70 bg-amber-50/70 p-2.5 dark:border-amber-900/50 dark:bg-amber-950/30"><strong class="text-amber-900 dark:text-amber-200">Keluarga</strong><p class="mt-0.5 leading-relaxed text-amber-800/90 dark:text-amber-100/80">Komunikasi dan suasana di rumah.</p></div>
                                <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/70 p-2.5 dark:border-emerald-900/50 dark:bg-emerald-950/30"><strong class="text-emerald-900 dark:text-emerald-200">Lingkungan</strong><p class="mt-0.5 leading-relaxed text-emerald-800/90 dark:text-emerald-100/80">Suasana kelas, fasilitas, atau aturan sekolah.</p></div>
                                <div class="rounded-xl border border-purple-200/70 bg-purple-50/70 p-2.5 dark:border-purple-900/50 dark:bg-purple-950/30"><strong class="text-purple-900 dark:text-purple-200">Pribadi</strong><p class="mt-0.5 leading-relaxed text-purple-800/90 dark:text-purple-100/80">Kecemasan, motivasi, atau kepercayaan diri.</p></div>
                            </div>
                        </div>
                    </div>

                    {{-- 5. Formulir cerita --}}
                    <div x-show="isStep5" x-cloak class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="Tulis cerita">
                            <div class="space-y-2">
                                <div class="flex flex-wrap gap-1">
                                    <span class="rounded-full bg-amber-100 px-2 py-1 text-[8px] font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">Senang</span>
                                    <span class="rounded-full bg-sky-100 px-2 py-1 text-[8px] font-bold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">Sedih</span>
                                    <span class="rounded-full bg-rose-100 px-2 py-1 text-[8px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">Marah</span>
                                    <span class="rounded-full bg-purple-100 px-2 py-1 text-[8px] font-bold text-purple-700 dark:bg-purple-950/60 dark:text-purple-300">Cemas</span>
                                    <span class="rounded-full bg-slate-100 px-2 py-1 text-[8px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">+3</span>
                                </div>
                                <div class="rounded-xl border border-purple-100 bg-white p-2 dark:border-purple-900/50 dark:bg-[#171226]">
                                    <div class="h-1 w-24 rounded bg-slate-300"></div>
                                    <div class="mt-1.5 h-1 w-full rounded bg-slate-200"></div>
                                    <div class="mt-1 h-1 w-full rounded bg-slate-200"></div>
                                    <div class="mt-1 h-1 w-3/4 rounded bg-slate-200"></div>
                                    <div class="mt-2 flex justify-between text-[7px] text-slate-400"><span>0/5000</span><span class="rounded bg-purple-600 px-2 py-1 font-bold text-white">Kirim Keluhan</span></div>
                                </div>
                                <div class="flex items-center gap-2 rounded-lg bg-rose-50 px-2 py-1.5 text-[8px] font-semibold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                                    <span class="flex h-2.5 w-2.5 items-center justify-center rounded border border-rose-300 bg-white text-[6px]">✓</span>
                                    Tandai prioritas bila perlu
                                </div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">5 · Cerita</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Tulis dengan bahasamu sendiri</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                Buka <strong class="text-[#38215f] dark:text-white">Keluhan Saya</strong> lalu pilih tulis cerita. Pilih perasaan dan kategori, tulis ceritamu, lalu kirim.
                            </p>
                            <ul class="space-y-2 text-xs leading-relaxed text-[#5c5070] dark:text-slate-300">
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>Cerita maksimal <strong class="text-[#38215f] dark:text-white">5.000 karakter</strong>. Tidak perlu langsung panjang atau sempurna.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>Centang <strong class="text-[#38215f] dark:text-white">prioritas</strong> hanya bila terasa mendesak. Ini bukan layanan darurat.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>Baca penjelasan privasi sebelum mengirim. Cerita yang sudah dikirim tidak dapat diubah, tetapi bisa disembunyikan dari tampilan akunmu.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span><span>SAPA JIWA <strong class="text-[#38215f] dark:text-white">bukan layanan anonim</strong>. Cerita terhubung dengan akunmu dan tidak dikirim otomatis ke Guru BK.</span></li>
                            </ul>
                        </div>
                    </div>

                    {{-- 6. Percakapan --}}
                    <div x-show="isStep6" x-cloak class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="Percakapan">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <div><p class="text-[9px] font-extrabold text-[#38215f] dark:text-white">Ruang Cerita</p><p class="text-[7px] text-slate-400">Percakapan pribadi</p></div>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-1.5 py-0.5 text-[7px] font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300"><span class="h-1 w-1 rounded-full bg-emerald-500"></span>Real-time</span>
                                </div>
                                <div class="space-y-1.5 rounded-xl border border-purple-100 bg-[#faf7ff] p-2 dark:border-purple-900/40 dark:bg-[#1c1530]">
                                    <div class="max-w-[82%] rounded-lg rounded-bl-sm bg-[#EDE5FA] px-2 py-1.5 text-[8px] text-[#4b356d] dark:bg-purple-900/50 dark:text-purple-100">Halo, aku ingin bercerita tentang hari ini...</div>
                                    <div class="ml-auto max-w-[78%] rounded-lg rounded-br-sm bg-[#7138d3] px-2 py-1.5 text-[8px] text-white">Terima kasih sudah mendengarkan.</div>
                                    <div class="flex items-center justify-end gap-1 text-[7px] text-slate-400"><span>Terkirim</span><span>·</span><span>Diedit</span></div>
                                </div>
                                <div class="rounded-xl border border-purple-100 bg-white p-2 dark:border-purple-900/50 dark:bg-[#171226]">
                                    <div class="h-1 w-28 rounded bg-slate-200"></div>
                                    <div class="mt-1.5 flex items-center justify-between gap-2 text-[7px]">
                                        <span class="rounded border border-slate-200 px-1.5 py-0.5 text-slate-500 dark:border-slate-700 dark:text-slate-300">Foto / File</span>
                                        <span class="text-slate-400">0/5000</span>
                                        <span class="rounded bg-purple-600 px-2 py-0.5 font-bold text-white">Kirim</span>
                                    </div>
                                </div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-violet-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-violet-700 dark:bg-violet-950/60 dark:text-violet-300">6 · Percakapan</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Lanjutkan lewat Percakapan</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                Setelah cerita pertamamu terkirim, ruang Percakapan tersedia di menu Percakapan. Kamu bisa menulis pesan lanjutan, mengunggah foto atau dokumen, dan menandai pesan prioritas bila perlu.
                            </p>
                            <ul class="space-y-2 text-xs leading-relaxed text-[#5c5070] dark:text-slate-300">
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-violet-500"></span><span>Lampiran maksimal <strong class="text-[#38215f] dark:text-white">5 berkas</strong>, 10 MB per berkas, dan 50 MB total.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-violet-500"></span><span>Pesan yang kamu kirim bisa <strong class="text-[#38215f] dark:text-white">diubah</strong> dan diberi penanda “Diedit”.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-violet-500"></span><span>Status <strong class="text-[#38215f] dark:text-white">Terkirim/Dibaca</strong> dan indikator real-time tampil bila koneksi aktif.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-violet-500"></span><span>Pesan atau lampiran bisa disembunyikan dari tampilanmu tanpa menghapusnya secara global.</span></li>
                            </ul>
                        </div>
                    </div>

                    {{-- 7. Profil --}}
                    <div x-show="isStep7" x-cloak class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="Profil Saya">
                            <div class="rounded-xl border border-purple-100 bg-white p-2.5 dark:border-purple-900/50 dark:bg-[#171226]">
                                <div class="flex items-center gap-2">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#EDE5FA] text-[10px] font-black text-[#7C3AED] dark:bg-purple-950/70 dark:text-purple-300">S</div>
                                    <div class="min-w-0">
                                        <p class="text-[9px] font-extrabold text-[#38215f] dark:text-white">Nama Siswa</p>
                                        <p class="text-[7px] text-slate-400">Siswa · Kelas</p>
                                    </div>
                                </div>
                                <div class="mt-2 space-y-1 border-t border-slate-100 pt-2 dark:border-slate-800">
                                    <div class="flex justify-between text-[7px]"><span class="text-slate-400">Nama tampilan</span><span class="font-semibold text-slate-700 dark:text-slate-200">Dapat diubah</span></div>
                                    <div class="flex justify-between text-[7px]"><span class="text-slate-400">Email</span><span class="font-semibold text-slate-700 dark:text-slate-200">nama@email</span></div>
                                    <div class="flex justify-between text-[7px]"><span class="text-slate-400">Status email</span><span class="font-semibold text-emerald-600 dark:text-emerald-300">Terverifikasi</span></div>
                                </div>
                                <div class="mt-2 flex gap-1">
                                    <span class="rounded bg-purple-600 px-1.5 py-1 text-[7px] font-bold text-white">Simpan Perubahan</span>
                                    <span class="rounded border border-purple-200 px-1.5 py-1 text-[7px] font-bold text-purple-700 dark:border-purple-800 dark:text-purple-300">Ganti Password</span>
                                </div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-indigo-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">7 · Profil</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Atur identitas dan keamanan akun</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                Buka <strong class="text-[#38215f] dark:text-white">Profil Saya</strong> dari kartu di sidebar atau menu akun. Di sini kamu bisa melihat identitas akun, mengubah nama tampilan, email, dan nomor telepon, mengganti foto, serta mengatur kata sandi.
                            </p>
                            <ul class="space-y-2 text-xs leading-relaxed text-[#5c5070] dark:text-slate-300">
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span><span>Nama tampilan, email, dan nomor telepon dapat kamu ubah sendiri lewat formulir <strong class="text-[#38215f] dark:text-white">Ubah Informasi Akun</strong>.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span><span>Jika email diubah, kamu perlu <strong class="text-[#38215f] dark:text-white">verifikasi ulang</strong> sebelum memakai aplikasi kembali.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span><span>Gunakan <strong class="text-[#38215f] dark:text-white">Ganti Password</strong> secara berkala dan jangan bagikan kata sandi.</span></li>
                            </ul>
                        </div>
                    </div>

                    {{-- 8. Notifikasi & pengumuman --}}
                    <div x-show="isStep8" x-cloak class="grid gap-4 lg:grid-cols-[1.05fr_.95fr] lg:items-start">
                        <x-onboarding.preview label="Notifikasi & Pengumuman">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <p class="text-[9px] font-extrabold text-[#38215f] dark:text-white">Notifikasi</p>
                                    <span class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[7px] font-bold text-white">3</span>
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-start gap-1.5 rounded-lg border border-purple-100 bg-[#faf7ff] p-1.5 dark:border-purple-900/40 dark:bg-[#1c1530]">
                                        <span class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-purple-500"></span>
                                        <div class="min-w-0 flex-1"><div class="h-1 w-20 rounded bg-slate-300"></div><div class="mt-1 h-1 w-full rounded bg-slate-200"></div></div>
                                        <span class="text-[6px] text-slate-400">Baru</span>
                                    </div>
                                    <div class="flex items-start gap-1.5 rounded-lg border border-purple-100 bg-white p-1.5 dark:border-purple-900/40 dark:bg-[#171226]">
                                        <span class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300"></span>
                                        <div class="min-w-0 flex-1"><div class="h-1 w-16 rounded bg-slate-300"></div><div class="mt-1 h-1 w-4/5 rounded bg-slate-200"></div></div>
                                    </div>
                                </div>
                                <div class="rounded-lg border border-purple-100 bg-purple-50/70 p-2 dark:border-purple-900/40 dark:bg-purple-950/30">
                                    <p class="text-[7px] font-black uppercase tracking-wider text-purple-500 dark:text-purple-300">Pengumuman</p>
                                    <div class="mt-1 h-1 w-24 rounded bg-purple-300/70"></div>
                                    <div class="mt-1 h-1 w-full rounded bg-purple-200/60"></div>
                                </div>
                            </div>
                        </x-onboarding.preview>

                        <div class="space-y-3">
                            <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">8 · Notifikasi</span>
                            <h3 class="font-heading text-lg font-extrabold tracking-tight text-[#2e1c4b] sm:text-xl dark:text-white">Jangan lewatkan kabar penting</h3>
                            <p class="text-sm leading-relaxed text-[#5c5070] dark:text-slate-300">
                                Ikon lonceng di header menampilkan jumlah notifikasi yang belum dibaca. Buka halaman <strong class="text-[#38215f] dark:text-white">Notifikasi</strong> untuk membaca dan menandainya sudah dibaca.
                            </p>
                            <ul class="space-y-2 text-xs leading-relaxed text-[#5c5070] dark:text-slate-300">
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500"></span><span>Notifikasi tidak memuat isi cerita atau pesan pribadimu.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500"></span><span>Kabar sekolah ada di menu <strong class="text-[#38215f] dark:text-white">Pengumuman</strong>.</span></li>
                                <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500"></span><span>Butuh bantuan teknis? Gunakan menu <strong class="text-[#38215f] dark:text-white">Laporkan Kendala</strong>.</span></li>
                            </ul>
                            <div class="rounded-2xl border border-amber-200/80 bg-amber-50/80 p-3 text-[11px] leading-relaxed text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
                                <strong>SAPA JIWA bukan layanan darurat.</strong> Jika kamu dalam bahaya segera, hubungi orang dewasa terdekat atau layanan darurat setempat.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer: indikator langkah dan navigasi --}}
                <div class="border-t border-purple-100/90 bg-white px-4 py-3 sm:px-6 sm:py-4 dark:border-purple-900/40 dark:bg-[#161124]">
                    <div class="mb-3 flex items-center justify-center gap-1.5" aria-label="Indikator langkah panduan">
                        <button type="button" @click="goToStep1" aria-label="Langkah 1: Beranda" class="h-2.5 rounded-full transition-all" :class="dot1Class"></button>
                        <button type="button" @click="goToStep2" aria-label="Langkah 2: Menu" class="h-2.5 rounded-full transition-all" :class="dot2Class"></button>
                        <button type="button" @click="goToStep3" aria-label="Langkah 3: Edukasi" class="h-2.5 rounded-full transition-all" :class="dot3Class"></button>
                        <button type="button" @click="goToStep4" aria-label="Langkah 4: Kategori" class="h-2.5 rounded-full transition-all" :class="dot4Class"></button>
                        <button type="button" @click="goToStep5" aria-label="Langkah 5: Cerita" class="h-2.5 rounded-full transition-all" :class="dot5Class"></button>
                        <button type="button" @click="goToStep6" aria-label="Langkah 6: Percakapan" class="h-2.5 rounded-full transition-all" :class="dot6Class"></button>
                        <button type="button" @click="goToStep7" aria-label="Langkah 7: Profil" class="h-2.5 rounded-full transition-all" :class="dot7Class"></button>
                        <button type="button" @click="goToStep8" aria-label="Langkah 8: Notifikasi" class="h-2.5 rounded-full transition-all" :class="dot8Class"></button>
                    </div>

                    <div class="flex items-center justify-between gap-2.5">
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
                            <span class="hidden text-[10px] font-medium text-slate-400 sm:inline">Bisa dibuka lagi dari menu Panduan Pengguna.</span>
                            <button type="button"
                                    x-ref="primaryNext"
                                    x-show="hasNext"
                                    @click="next"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-2xl bg-[#7138d3] px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-purple-500/25 transition hover:bg-[#5c29b8] dark:bg-purple-600 dark:hover:bg-purple-500">
                                <span>Selanjutnya</span>
                                <span aria-hidden="true">→</span>
                            </button>

                            <button type="button"
                                    x-ref="primaryFinish"
                                    x-show="isLastStep"
                                    x-cloak
                                    @click="finish"
                                    class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-2xl bg-[#7138d3] px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-purple-500/25 transition hover:bg-[#5c29b8] dark:bg-purple-600 dark:hover:bg-purple-500">
                                <span>Selesai</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
