@php($isStudent = auth()->user()->isStudent())

<form method="POST" action="{{ route('messages.store', $conversation) }}" enctype="multipart/form-data"
      class="mt-4" data-composer @submit="submit($event)">
    @csrf
    <div class="rounded-xl border border-slate-200 bg-white p-3">
        <label for="content" class="sr-only">Pesan</label>
        <textarea id="content" name="content" rows="2" required maxlength="5000"
                  placeholder="Tulis pesan untuk {{ $isStudent ? 'Guru BK' : 'siswa' }}..."
                  class="block w-full resize-none rounded-lg border-0 px-1 py-1 text-sm text-slate-800 focus:outline-none focus:ring-0"></textarea>

        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600">
                <label class="flex items-center gap-1.5">
                    <span class="font-medium">Lampiran</span>
                    <input type="file" name="attachments[]" multiple
                           accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip"
                           class="block max-w-[220px] text-xs text-slate-500 file:mr-2 file:rounded file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:text-xs">
                </label>

                @if ($isStudent)
                    <label class="flex items-center gap-1.5">
                        <input type="checkbox" name="is_urgent" value="1" class="h-3.5 w-3.5 rounded border-slate-300 text-rose-600">
                        Prioritas
                    </label>
                @endif
            </div>

            <button type="submit" :disabled="sending"
                    class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:opacity-60">
                <span x-text="sending ? 'Mengirim...' : 'Kirim'">Kirim</span>
            </button>
        </div>

        <p class="mt-2 text-[11px] text-slate-400">
            Maksimal 5 lampiran, 10 MB per berkas, 50 MB total. File disimpan privat dan hanya dapat diunduh pihak berwenang.
        </p>

        <p class="mt-2 text-xs text-rose-700" x-show="error" x-text="error" x-cloak></p>
    </div>
</form>
