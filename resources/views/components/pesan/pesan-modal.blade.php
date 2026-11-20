{{-- 
    Komponen Modal Pesan Positif — SAPA JIWA MTs Muhammadiyah 1 Samarinda
    Referensi Desain: 4.png & 4_.png
--}}
<div x-show="activeModal"
     x-cloak
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex items-center justify-center bg-[#110C1D]/65 p-4 backdrop-blur-xs"
     style="display: none;"
     @keydown.escape.window="activeModal = false">

    <div @click.away="activeModal = false"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="relative w-full max-w-lg overflow-hidden rounded-[2rem] border border-purple-100 bg-white p-6 shadow-2xl sm:p-8 dark:border-purple-800/60 dark:bg-[#1A1429]">

        {{-- Aksen Dekoratif Cahaya di Sudut Modal --}}
        <div class="pointer-events-none absolute -right-12 -top-12 h-36 w-36 rounded-full bg-purple-200/40 blur-2xl dark:bg-purple-900/30"></div>
        <div class="pointer-events-none absolute -bottom-12 -left-12 h-32 w-32 rounded-full bg-indigo-200/30 blur-2xl dark:bg-indigo-900/20"></div>

        {{-- Tombol Tutup Silang --}}
        <button @click="activeModal = false"
                class="absolute right-5 top-5 flex h-9 w-9 items-center justify-center rounded-full bg-purple-50 text-slate-500 transition-colors hover:bg-purple-100 hover:text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 dark:hover:bg-purple-900/60 dark:hover:text-white"
                aria-label="Tutup modal pesan">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="relative">
            {{-- Kategori Badge --}}
            <span x-text="modalCategory"
                  class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-3.5 py-1 text-xs font-bold text-purple-700 dark:bg-purple-950/80 dark:text-purple-300">
            </span>

            {{-- Judul Pesan --}}
            <h3 x-text="modalTitle"
                class="mt-3 text-2xl font-black tracking-tight text-[#2B1B49] sm:text-[1.65rem] dark:text-white"></h3>

            {{-- Kotak Pesan Utama --}}
            <div class="mt-4 rounded-2xl border border-purple-100/80 bg-gradient-to-br from-purple-50/70 via-[#FAF7FF] to-indigo-50/60 p-5 dark:border-purple-900/40 dark:bg-gradient-to-br dark:from-[#211936] dark:via-[#1A1429] dark:to-[#1E1632]">
                <p x-text="modalContent"
                   class="text-sm sm:text-base leading-relaxed text-slate-700 dark:text-slate-200 font-medium"></p>
            </div>

            {{-- Tips / Refleksi Aksi --}}
            <template x-if="modalTip">
                <div class="mt-3.5 flex items-start gap-2.5 rounded-xl bg-amber-50/80 border border-amber-200/70 p-3.5 text-xs text-amber-900 dark:border-amber-800/40 dark:bg-amber-950/30 dark:text-amber-200">
                    <span class="text-base select-none shrink-0" aria-hidden="true">💡</span>
                    <div>
                        <strong class="font-bold">Langkah Kecil untukmu:</strong>
                        <p class="mt-0.5 leading-relaxed" x-text="modalTip"></p>
                    </div>
                </div>
            </template>

            {{-- Kutipan Penutup --}}
            <p class="mt-4 text-xs font-medium italic text-slate-500 dark:text-slate-400">
                — Pesan kasih dari SAPA JIWA MTs Muhammadiyah 1 Samarinda untuk harimu.
            </p>
        </div>

        {{-- Aksi Bawah Modal --}}
        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 pt-2">
            <a href="{{ route('story') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-purple-200 bg-white px-4 py-2.5 text-xs font-bold text-purple-700 shadow-xs transition hover:bg-purple-50 dark:border-purple-800/60 dark:bg-purple-950/40 dark:text-purple-300 dark:hover:bg-purple-900/50">
                <span>Ingin Bercerita?</span>
                <span aria-hidden="true">→</span>
            </a>
            <button @click="activeModal = false"
                    class="rounded-xl bg-[#7138D3] px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-purple-600/25 transition hover:bg-[#5E2BB8] dark:bg-purple-500 dark:text-slate-950 dark:hover:bg-purple-400">
                Tutup &amp; Pahami
            </button>
        </div>
    </div>
</div>
