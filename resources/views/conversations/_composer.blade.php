@php($isOwner = true)

<form method="POST" action="{{ route('messages.store', $conversation) }}" enctype="multipart/form-data"
      class="space-y-2" data-composer @submit="submit">
    @csrf

    <label for="content" class="sr-only">Tulis pesan</label>
    <textarea id="content" name="content" rows="2" maxlength="5000" x-model="content"
              placeholder="Tulis pesan atau lampirkan foto/dokumen..."
              class="block w-full resize-none rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#7C3AED] focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100 dark:placeholder:text-slate-500"></textarea>

    {{-- Pratinjau lampiran sebelum dikirim (dirender aman oleh chat.js) --}}
    <div x-ref="attachmentPreview" class="hidden flex-wrap gap-2 rounded-xl border border-purple-100 bg-purple-50/40 p-2.5 dark:border-[#2D2D3F] dark:bg-[#11111B]"></div>

    {{-- Indikator proses unggah --}}
    <div x-show="uploading" x-cloak class="flex items-center gap-2 rounded-xl bg-purple-50 px-3 py-2 text-xs font-medium text-purple-800 dark:bg-purple-950/50 dark:text-purple-200" role="status" aria-live="polite">
        <span class="inline-block h-2.5 w-2.5 animate-pulse rounded-full bg-[#7C3AED]"></span>
        <span x-text="uploadStatusText">Mengunggah lampiran...</span>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 dark:text-slate-300">
            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 font-medium transition hover:border-purple-300 hover:text-[#7C3AED] dark:border-[#2D2D3F] dark:hover:border-purple-700 dark:hover:text-purple-300">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 10-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                </svg>
                <span>Foto / File</span>
                <input type="file" name="attachments[]" multiple x-ref="fileInput"
                       @change="handleFilesSelected"
                       accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip"
                       class="sr-only" aria-label="Pilih lampiran foto atau file">
            </label>

            @if ($isOwner)
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 font-medium transition hover:border-rose-300 hover:text-rose-600 dark:border-[#2D2D3F] dark:hover:border-rose-800 dark:hover:text-rose-300">
                    <input type="checkbox" name="is_urgent" value="1" class="h-3.5 w-3.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                    <span>Tandai prioritas</span>
                </label>
            @endif

            <span class="tabular-nums text-[11px] text-slate-400" aria-live="polite">
                <span x-text="count">0</span>/5000
            </span>
        </div>

        <button type="submit" :disabled="sending"
                class="inline-flex items-center gap-2 rounded-xl bg-[#7C3AED] px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-purple-900/20 transition hover:bg-[#6D28D9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-[#11111B]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 6l6 6-6 6"/>
            </svg>
            <span x-text="submitButtonText">Kirim</span>
        </button>
    </div>

    <p class="text-[11px] leading-relaxed text-slate-400">
        Maksimal 5 lampiran, 10 MB per berkas, 50 MB total. Berkas diperiksa keamanannya, disimpan privat, dan hanya dapat diunduh pihak berwenang.
    </p>

    @error('attachments')
        <p class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:bg-rose-950/40 dark:text-rose-300" role="alert">{{ $message }}</p>
    @enderror

    <p class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:bg-rose-950/40 dark:text-rose-300" x-show="error" x-text="error" x-cloak role="alert"></p>
</form>
