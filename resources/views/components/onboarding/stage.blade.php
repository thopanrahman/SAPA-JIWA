@props([
    'inline' => false,
])

{{-- Panggung Simulasi Antarmuka 9 Scene (Terisolasi, CSP-safe, 100% data dummy) --}}
<div class="relative overflow-hidden rounded-2xl border border-purple-200/90 bg-[#faf7ff] shadow-inner dark:border-purple-900/60 dark:bg-[#110D1D]">
    {{-- Bilah Browser Simulasi --}}
    <div class="flex items-center justify-between gap-2 border-b border-purple-100 bg-white/90 px-3 py-2 dark:border-purple-900/50 dark:bg-[#1A1429]">
        <div class="flex min-w-0 items-center gap-1.5">
            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-rose-300 dark:bg-rose-400/80" aria-hidden="true"></span>
            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-300 dark:bg-amber-400/80" aria-hidden="true"></span>
            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-300 dark:bg-emerald-400/80" aria-hidden="true"></span>
            <span class="ml-1.5 truncate rounded-md bg-purple-50 px-2 py-0.5 text-[10px] font-bold text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-300">sapa-jiwa · Simulasi Visual</span>
        </div>
        <span class="shrink-0 rounded-full bg-purple-100/80 px-2 py-0.5 text-[10px] font-bold text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200" x-text="timeLabel">0:00 / 0:56</span>
    </div>

    {{-- Area Adegan Bergerak --}}
    <div x-ref="stepPanel" class="pointer-events-none relative min-h-[245px] select-none overflow-hidden p-3 sm:min-h-[275px] sm:p-4" aria-hidden="true">

        {{-- Kursor Virtual Bergerak + Ripple Klik --}}
        <div x-show="showCursor" x-ref="demoCursor" class="sapa-demo-cursor">
            <span class="sapa-demo-ripple"></span>
            <svg class="h-6 w-6 drop-shadow-md" viewBox="0 0 24 24" fill="none">
                <path d="M5 3L19 12.2L12.6 13.7L9.8 20L5 3Z" fill="#7138D3" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
            </svg>
        </div>

        {{-- SCENE 1: Pengenalan SAPA JIWA (Beranda) --}}
        <div x-show="isStep1" class="space-y-3">
            <div class="flex items-center justify-between rounded-xl border border-purple-100 bg-white px-3 py-2 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <div class="flex items-center gap-2">
                    <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="" class="h-6 w-6 object-contain">
                    <span class="text-xs font-black text-[#2e1c4b] dark:text-white">SAPA JIWA</span>
                </div>
                <div class="hidden items-center gap-2 text-[10px] font-bold text-slate-500 sm:flex dark:text-slate-300">
                    <span class="rounded-full bg-[#7138d3] px-2 py-0.5 text-white">Beranda</span>
                    <span>Kenali Perasaan</span>
                    <span>Ruang Cerita</span>
                    <span>Butuh Bantuan</span>
                </div>
                <span class="rounded-full bg-[#7138d3] px-2.5 py-1 text-[10px] font-extrabold text-white">Masuk</span>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] p-4 dark:border-purple-900/50 dark:from-[#211936] dark:via-[#19132B] dark:to-[#22193B]">
                <span class="inline-flex -rotate-2 items-center gap-1.5 rounded-full bg-[#c9f36b] px-2.5 py-0.5 text-[9px] font-black uppercase text-[#33244b]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#6a3db2]"></span> Ruang aman untukmu
                </span>
                <p class="mt-2 font-heading text-base font-extrabold text-[#38215f] sm:text-xl dark:text-white">
                    Setiap perasaanmu <span class="text-[#83c92f] dark:text-lime-400">Berarti.</span>
                </p>
                <p class="mt-1 max-w-md text-[11px] leading-relaxed text-[#65577b] dark:text-slate-300">
                    Ruang edukasi kesehatan mental dan tempat bercerita pribadi bagi siswa dan guru.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="rounded-full bg-[#6230b3] px-3 py-1 text-[10px] font-extrabold text-white">Mulai Bercerita →</span>
                    <span class="rounded-full border border-purple-200 bg-white px-3 py-1 text-[10px] font-extrabold text-[#6230b3] dark:border-purple-800 dark:bg-purple-950/50 dark:text-purple-200">Kenali Perasaan</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div class="rounded-xl border border-purple-100 bg-white p-2 text-[10px] font-bold text-[#382653] dark:border-purple-900/50 dark:bg-[#1A1429] dark:text-white">Kenali Perasaan</div>
                <div class="rounded-xl border border-purple-100 bg-white p-2 text-[10px] font-bold text-[#382653] dark:border-purple-900/50 dark:bg-[#1A1429] dark:text-white">Ruang Cerita</div>
                <div class="rounded-xl border border-purple-100 bg-white p-2 text-[10px] font-bold text-[#382653] dark:border-purple-900/50 dark:bg-[#1A1429] dark:text-white">Kata Penyemangat</div>
                <div class="rounded-xl border border-purple-100 bg-white p-2 text-[10px] font-bold text-[#382653] dark:border-purple-900/50 dark:bg-[#1A1429] dark:text-white">Butuh Bantuan</div>
            </div>
        </div>

        {{-- SCENE 2: Masuk ke Akun --}}
        <div x-show="isStep2" x-cloak class="space-y-3">
            <div x-show="isLoginHome" class="space-y-3">
                <div class="flex items-center justify-between rounded-xl border border-purple-100 bg-white px-3 py-2 dark:border-purple-900/50 dark:bg-[#1A1429]">
                    <div class="flex items-center gap-2">
                        <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="" class="h-6 w-6 object-contain">
                        <span class="text-xs font-black text-[#2e1c4b] dark:text-white">SAPA JIWA</span>
                    </div>
                    <span class="rounded-full bg-[#7138d3] px-3 py-1 text-[10px] font-extrabold text-white ring-4 ring-purple-300/70 dark:ring-purple-500/40">Masuk</span>
                </div>
                <div class="rounded-2xl border border-purple-100 bg-white/80 p-6 text-center dark:border-purple-900/50 dark:bg-[#1A1429]">
                    <p class="text-xs font-bold text-[#5B21B6] dark:text-purple-300">Menuju halaman masuk akun...</p>
                </div>
            </div>

            <div x-show="isLoginForm" class="mx-auto max-w-sm rounded-2xl border border-purple-200/80 bg-white p-4 shadow-md dark:border-purple-900/60 dark:bg-[#1A1429]">
                <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Masuk ke SAPA JIWA</p>
                <p class="text-[10px] text-slate-500 dark:text-slate-400">Contoh simulasi akun (bukan data asli)</p>
                <div class="mt-3 space-y-2.5">
                    <div>
                        <p class="text-[9px] font-bold uppercase text-purple-800 dark:text-purple-300">Email</p>
                        <div class="mt-1 flex min-h-[30px] items-center rounded-lg border border-purple-300 bg-purple-50/40 px-2.5 text-[11px] font-medium text-slate-800 dark:border-purple-700 dark:bg-[#130E21] dark:text-slate-100">
                            <span x-text="typedEmail"></span><span class="sapa-typing-caret"></span>
                        </div>
                    </div>
                    <div>
                        <p class="text-[9px] font-bold uppercase text-purple-800 dark:text-purple-300">Kata Sandi</p>
                        <div class="mt-1 flex min-h-[30px] items-center rounded-lg border border-purple-200 bg-white px-2.5 text-[11px] font-medium text-slate-800 dark:border-purple-800 dark:bg-[#130E21] dark:text-slate-100">
                            <span x-text="typedPassword"></span>
                        </div>
                    </div>
                    <div class="rounded-lg bg-[#7138d3] py-2 text-center text-[11px] font-extrabold text-white shadow-sm">Masuk</div>
                </div>
            </div>

            <div x-show="isLoginEntering" class="mx-auto max-w-sm rounded-2xl border border-emerald-200 bg-emerald-50/80 p-5 text-center dark:border-emerald-900/50 dark:bg-emerald-950/30">
                <p class="text-xs font-extrabold text-emerald-800 dark:text-emerald-200">Simulasi berhasil masuk!</p>
                <p class="mt-1 text-[11px] text-emerald-700 dark:text-emerald-300">Membuka Dashboard SAPA JIWA...</p>
            </div>
        </div>

        {{-- SCENE 3: Mengenal Dashboard --}}
        <div x-show="isStep3" x-cloak class="flex gap-2.5">
            <div class="w-28 shrink-0 rounded-xl bg-[#11111B] p-2 text-white sm:w-32">
                <p class="text-[10px] font-black tracking-tight">SAPA JIWA.</p>
                <div class="mt-2.5 space-y-1 text-[9px] font-semibold">
                    <div class="rounded-lg bg-purple-600 px-2 py-1 text-white">Dashboard</div>
                    <div class="rounded-lg px-2 py-1 transition" :class="dashKeluhanClass">Keluhan Saya</div>
                    <div class="rounded-lg px-2 py-1 transition" :class="dashChatClass">Percakapan</div>
                    <div class="rounded-lg px-2 py-1 text-slate-300">Pengumuman</div>
                    <div class="rounded-lg px-2 py-1 text-slate-300">Laporkan Kendala</div>
                    <div class="rounded-lg px-2 py-1 text-slate-300">Panduan Pengguna</div>
                </div>
            </div>
            <div class="min-w-0 flex-1 space-y-2.5">
                <div class="flex items-center justify-between rounded-xl border border-purple-100 bg-white px-3 py-2 dark:border-purple-900/50 dark:bg-[#1A1429]">
                    <span class="truncate text-[11px] font-bold text-[#2e1c4b] dark:text-white">Halo, Selamat Datang!</span>
                    <div class="flex items-center gap-1.5">
                        <span class="h-5 w-5 rounded-lg bg-purple-100 dark:bg-purple-900/60"></span>
                        <span class="h-5 w-5 rounded-full bg-[#7138d3] text-center text-[9px] leading-5 font-bold text-white">S</span>
                    </div>
                </div>
                <div class="rounded-xl border bg-gradient-to-r from-[#EDE8F8] to-[#E3D9F6] p-3 transition dark:from-[#241b38] dark:to-[#1c162b]" :class="dashHeroClass">
                    <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Bagaimana kabarmu hari ini?</p>
                    <p class="mt-0.5 text-[10px] text-[#5c5070] dark:text-slate-300">Kamu selalu punya ruang untuk bercerita.</p>
                    <span class="mt-2 inline-flex rounded-lg bg-[#7138d3] px-2.5 py-1 text-[9px] font-bold text-white">Mulai Bercerita →</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="rounded-xl border bg-white p-2 text-[9px] transition dark:bg-[#1A1429]" :class="dashCardsClass">
                        <p class="font-extrabold text-[#5B21B6] dark:text-purple-300">Identitas</p>
                        <p class="mt-0.5 text-slate-500 dark:text-slate-400">Siswa / Guru</p>
                    </div>
                    <div class="rounded-xl border bg-white p-2 text-[9px] transition dark:bg-[#1A1429]" :class="dashCardsClass">
                        <p class="font-extrabold text-[#5B21B6] dark:text-purple-300">Ruang Cerita</p>
                        <p class="mt-0.5 text-slate-500 dark:text-slate-400">Buka Chat</p>
                    </div>
                    <div class="rounded-xl border bg-white p-2 text-[9px] transition dark:bg-[#1A1429]" :class="dashCardsClass">
                        <p class="font-extrabold text-[#5B21B6] dark:text-purple-300">Edukasi</p>
                        <p class="mt-0.5 text-slate-500 dark:text-slate-400">Perasaan</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- SCENE 4: Informasi Edukasi --}}
        <div x-show="isStep4" x-cloak class="space-y-3">
            <div class="grid grid-cols-3 gap-2">
                <div class="rounded-xl border border-purple-200 bg-white p-2.5 text-center dark:border-purple-900/50 dark:bg-[#1A1429]">
                    <p class="text-[10px] font-extrabold text-[#38215f] dark:text-white">Kenali Perasaan</p>
                    <p class="mt-0.5 text-[9px] text-slate-500 dark:text-slate-400">7 emosi dasar</p>
                </div>
                <div class="rounded-xl border bg-purple-50/90 p-2.5 text-center ring-2 ring-[#7138d3]/50 dark:bg-purple-950/50">
                    <p class="text-[10px] font-extrabold text-[#5B21B6] dark:text-purple-200">Butuh Bantuan</p>
                    <p class="mt-0.5 text-[9px] text-[#5c5070] dark:text-slate-300">Komunikasi sehat</p>
                </div>
                <div class="rounded-xl border border-purple-200 bg-white p-2.5 text-center dark:border-purple-900/50 dark:bg-[#1A1429]">
                    <p class="text-[10px] font-extrabold text-[#38215f] dark:text-white">Kata Penyemangat</p>
                    <p class="mt-0.5 text-[9px] text-slate-500 dark:text-slate-400">Kata penguat</p>
                </div>
            </div>

            <div x-show="isEduList" class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <p class="text-[10px] font-black uppercase tracking-wider text-[#7138d3] dark:text-purple-300">Daftar Materi Edukasi</p>
                <div class="mt-2 space-y-1.5 text-[11px]">
                    <div class="rounded-lg bg-purple-50 px-3 py-1.5 font-bold text-[#38215f] ring-1 ring-purple-300 dark:bg-purple-950/60 dark:text-white">Menjaga Komunikasi Sehat di Rumah →</div>
                    <div class="rounded-lg bg-slate-50 px-3 py-1.5 font-medium text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">Cara Mengenali Rasa Cemas Sebelum Ujian</div>
                </div>
            </div>

            <div x-show="eduArticleOpen" class="rounded-2xl border border-purple-200 bg-white p-4 shadow-sm dark:border-purple-800/60 dark:bg-[#1A1429]">
                <span class="rounded-full bg-[#ede5fa] px-2.5 py-0.5 text-[9px] font-extrabold text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200">Materi Terbuka</span>
                <p class="mt-2 text-xs font-extrabold text-[#2e1c4b] dark:text-white">Menjaga Komunikasi Sehat di Rumah</p>
                <p class="mt-1 text-[11px] leading-relaxed text-[#5c5070] dark:text-slate-300">
                    Pilih waktu yang tenang untuk menyampaikan perasaanmu secara jujur tanpa saling menyalahkan. Jika terasa terlalu berat, kamu boleh meminta bantuan Guru BK atau orang dewasa tepercaya.
                </p>
            </div>
        </div>

        {{-- SCENE 5: Kategori Perasaan --}}
        <div x-show="isStep5" x-cloak class="space-y-3">
            <div class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#7138d3] dark:text-purple-300">1. Bagaimana perasaanmu sekarang?</p>
                <div class="mt-2 flex flex-wrap gap-1.5 text-[10px] font-bold">
                    <span class="rounded-xl border border-slate-200 px-2.5 py-1 text-slate-600 dark:border-slate-700 dark:text-slate-300">😊 Senang</span>
                    <span class="rounded-xl border border-slate-200 px-2.5 py-1 text-slate-600 dark:border-slate-700 dark:text-slate-300">😢 Sedih</span>
                    <span class="rounded-xl border border-slate-200 px-2.5 py-1 text-slate-600 dark:border-slate-700 dark:text-slate-300">😡 Marah</span>
                    <span class="rounded-xl border px-2.5 py-1 transition" :class="feelingCemasClass">😰 Cemas</span>
                    <span class="rounded-xl border border-slate-200 px-2.5 py-1 text-slate-600 dark:border-slate-700 dark:text-slate-300">😔 Kecewa</span>
                    <span class="rounded-xl border border-slate-200 px-2.5 py-1 text-slate-600 dark:border-slate-700 dark:text-slate-300">😶 Bingung</span>
                    <span class="rounded-xl border border-slate-200 px-2.5 py-1 text-slate-600 dark:border-slate-700 dark:text-slate-300">😴 Lelah</span>
                </div>
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#7138d3] dark:text-purple-300">2. Pilih kategori cerita</p>
                <div class="mt-2 flex flex-wrap gap-1.5 text-[10px] font-bold">
                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">Akademik</span>
                    <span class="rounded-full bg-pink-50 px-2.5 py-1 text-pink-700 dark:bg-pink-950/50 dark:text-pink-300">Pertemanan</span>
                    <span class="rounded-full px-2.5 py-1 transition" :class="categoryKeluargaClass">Keluarga</span>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Lingkungan</span>
                    <span class="rounded-full bg-purple-50 px-2.5 py-1 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300">Pribadi</span>
                </div>
            </div>
        </div>

        {{-- SCENE 6: Ruang Cerita (Formulir + Animasi Mengetik) --}}
        <div x-show="isStep6" x-cloak class="space-y-2.5">
            <div x-show="storySaved" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-200">
                ✓ Simulasi berhasil — cerita tersimpan di ruang pribadimu (tidak mengirim data nyata).
            </div>

            <div class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Tulis Cerita Baru</p>
                    <div class="flex gap-1.5 text-[9px] font-bold">
                        <span class="rounded-full bg-[#ede5fa] px-2 py-0.5 text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200">😰 Cemas</span>
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-amber-900 dark:bg-amber-950/60 dark:text-amber-200">Keluarga</span>
                    </div>
                </div>
                <div class="mt-2.5 min-h-[78px] rounded-xl border border-purple-200 bg-[#faf7ff] p-2.5 text-[11px] leading-relaxed text-slate-800 dark:border-purple-800/60 dark:bg-[#130E21] dark:text-slate-100">
                    <span x-text="typedStory"></span><span x-show="isStoryTyping" class="sapa-typing-caret"></span>
                </div>
                <div class="mt-2.5 flex items-center justify-between gap-2">
                    <span class="text-[10px] font-semibold text-slate-400" x-text="storyCounterText">0/5000</span>
                    <span class="rounded-xl bg-[#7138d3] px-3.5 py-1.5 text-[10px] font-extrabold text-white shadow-sm">Kirim Keluhan</span>
                </div>
            </div>
        </div>

        {{-- SCENE 7: Percakapan (Fokus Khusus + Lampiran + Privasi Jujur) --}}
        <div x-show="isStep7" x-cloak class="flex gap-2.5">
            <div class="hidden w-24 shrink-0 rounded-xl bg-[#11111B] p-2 text-white sm:block">
                <p class="text-[9px] font-black text-purple-300">Menu</p>
                <div class="mt-2 space-y-1 text-[9px] font-semibold">
                    <div class="rounded-lg px-2 py-1 text-slate-400">Dashboard</div>
                    <div class="rounded-lg px-2 py-1 text-slate-400">Keluhan</div>
                    <div class="rounded-lg bg-purple-600 px-2 py-1 text-white ring-2 ring-purple-300/60">Percakapan</div>
                </div>
            </div>

            <div class="min-w-0 flex-1 rounded-2xl border border-purple-100 bg-white p-3 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <div class="flex items-center justify-between border-b border-purple-100 pb-2 dark:border-purple-900/40">
                    <div>
                        <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Ruang Percakapan Pribadi</p>
                        <p class="text-[9px] text-slate-500 dark:text-slate-400">Hanya dapat diakses akunmu sendiri · Tidak otomatis dibaca Guru BK</p>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Real-time
                    </span>
                </div>

                <div class="mt-2 space-y-1.5">
                    <div class="ml-auto max-w-[85%] rounded-2xl rounded-br-sm bg-[#ede5fa] px-3 py-1.5 text-[10px] text-[#38215f] dark:bg-purple-900/50 dark:text-purple-100">
                        Halo, aku mulai menuliskan ceritaku hari ini di Ruang Cerita.
                    </div>

                    <div x-show="chatSent" class="ml-auto max-w-[88%] space-y-1 rounded-2xl rounded-br-sm bg-[#7138d3] px-3 py-2 text-[10px] text-white shadow-xs">
                        <p x-text="typedChat"></p>
                        <div class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2 py-0.5 text-[9px] font-semibold">
                            <span>📎</span><span>catatan-harian.png · 120 KB</span>
                        </div>
                        <p class="text-right text-[8px] text-purple-200">Terkirim ✓ · Dapat diedit</p>
                    </div>
                </div>

                <div class="mt-2 rounded-xl border border-purple-200/80 bg-[#faf7ff] p-2 dark:border-purple-800/60 dark:bg-[#130E21]">
                    <div x-show="chatAttachReady" class="mb-1 inline-flex items-center gap-1 rounded-lg bg-purple-100 px-2 py-0.5 text-[9px] font-bold text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200">
                        <span>📎</span><span>catatan-harian.png (Simulasi)</span>
                    </div>
                    <div class="min-h-[22px] text-[10px] text-slate-700 dark:text-slate-200">
                        <span x-show="isChatDraftVisible" x-text="typedChat"></span>
                        <span x-show="isChatDraftVisible" class="sapa-typing-caret"></span>
                        <span x-show="chatSent" class="text-slate-400">Tulis pesan lanjutan...</span>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between text-[9px]">
                        <span class="rounded-lg border border-purple-200 bg-white px-2 py-0.5 font-bold text-[#5B21B6] dark:border-purple-800 dark:bg-[#1A1429] dark:text-purple-200">📎 Foto / File</span>
                        <span class="rounded-lg bg-[#7138d3] px-2.5 py-0.5 font-extrabold text-white">Kirim</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- SCENE 8: Profil & Fitur Tambahan --}}
        <div x-show="isStep8" x-cloak class="space-y-2.5">
            <div class="grid grid-cols-4 gap-1.5 text-center text-[9px] font-extrabold">
                <div class="rounded-xl px-2 py-1.5 transition" :class="extraProfilClass">Profil</div>
                <div class="rounded-xl px-2 py-1.5 transition" :class="extraNotifClass">Notifikasi</div>
                <div class="rounded-xl px-2 py-1.5 transition" :class="extraPengumumanClass">Pengumuman</div>
                <div class="rounded-xl px-2 py-1.5 transition" :class="extraKendalaClass">Kendala</div>
            </div>

            <div x-show="isExtraProfil" class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#ede5fa] text-xs font-black text-[#5B21B6]">S</span>
                    <div>
                        <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Siswa Contoh</p>
                        <p class="text-[10px] text-emerald-600 dark:text-emerald-300">Email Terverifikasi · Ubah Foto &amp; Password</p>
                    </div>
                </div>
            </div>

            <div x-show="isExtraNotifikasi" class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Notifikasi Akun</p>
                    <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[9px] font-bold text-white">2 Baru</span>
                </div>
                <p class="mt-1.5 text-[10px] text-slate-600 dark:text-slate-300">Pemberitahuan aktivitas terbaru muncul di sini tanpa menampilkan isi cerita pribadimu.</p>
            </div>

            <div x-show="isExtraPengumuman" class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Pengumuman Sekolah</p>
                <p class="mt-1 text-[10px] text-slate-600 dark:text-slate-300">Baca informasi dan kabar penting resmi dari sekolah di satu tempat.</p>
            </div>

            <div x-show="isExtraKendala" class="rounded-2xl border border-purple-100 bg-white p-3.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
                <p class="text-xs font-extrabold text-[#2e1c4b] dark:text-white">Laporkan Kendala Teknis</p>
                <p class="mt-1 text-[10px] text-slate-600 dark:text-slate-300">Sampaikan laporan apabila menemukan error halaman atau kesulitan teknis saat memakai website.</p>
            </div>
        </div>

        {{-- SCENE 9: Penutup --}}
        <div x-show="isStep9" x-cloak class="flex min-h-[205px] flex-col items-center justify-center rounded-2xl bg-gradient-to-br from-[#f4eaff] via-[#fbf8ff] to-[#e8dcff] p-5 text-center dark:from-[#211936] dark:via-[#19132B] dark:to-[#22193B]">
            <img src="{{ asset('assets/brand/logo/logo-sapa-jiwa.png') }}" alt="" class="h-12 w-12 object-contain">
            <p class="mt-2 font-heading text-lg font-extrabold text-[#2e1c4b] dark:text-white">SAPA JIWA</p>
            <p class="mt-1 max-w-md text-xs leading-relaxed text-[#5c5070] dark:text-slate-300">
                Kamu siap mulai menjelajahi SAPA JIWA. Ingat, SAPA JIWA bukan layanan anonim dan bukan layanan darurat — ceritamu tetap pribadi pada akunmu sendiri dan tidak otomatis dibaca Guru BK.
            </p>
        </div>
    </div>

    @if ($inline)
        {{-- Bar kontrol Putar di bawah panggung (tidak pernah menutupi pratinjau scene) --}}
        <div x-show="showInlinePlayBadge"
             x-cloak
             class="flex flex-wrap items-center justify-between gap-2 border-t border-purple-100 bg-white/95 px-3.5 py-2.5 dark:border-purple-900/50 dark:bg-[#1A1429]">
            <p class="text-xs font-semibold text-[#5c5070] dark:text-slate-300">
                Panduan sedang dijeda. Tekan Putar untuk melanjutkan simulasi.
            </p>
            <button type="button"
                    @click="togglePlay"
                    class="inline-flex min-h-[44px] shrink-0 items-center gap-2 rounded-full bg-[#6230b3] px-4 py-2 text-xs font-extrabold text-white shadow-xs transition hover:bg-[#51239d] dark:bg-purple-600 dark:hover:bg-purple-500">
                <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z" />
                </svg>
                <span x-text="playPauseLabel">Putar</span>
            </button>
        </div>
    @endif
</div>
