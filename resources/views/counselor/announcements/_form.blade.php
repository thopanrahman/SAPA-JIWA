@php($isEdit = isset($announcement))
@php($action = $isEdit ? route('counselor.announcements.update', $announcement) : route('counselor.announcements.store'))

<form method="POST" action="{{ $action }}" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="title" class="block text-sm font-medium text-slate-700">Judul</label>
        <input id="title" name="title" type="text" required maxlength="200"
               value="{{ old('title', $announcement->title ?? '') }}"
               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">
    </div>

    <div>
        <label for="content" class="block text-sm font-medium text-slate-700">Isi pengumuman</label>
        <textarea id="content" name="content" rows="7" required maxlength="10000"
                  class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200">{{ old('content', $announcement->content ?? '') }}</textarea>
        <p class="mt-1 text-xs text-slate-500">
            Jangan menuliskan data pribadi siswa. Pengumuman dapat memuat informasi jadwal konseling.
        </p>
    </div>

    <label class="flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" name="publish" value="1"
               @checked(old('publish', $announcement->published_at ?? false))
               class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-300">
        Terbitkan sekarang (tanpa centang = simpan sebagai draf)
    </label>

    <div class="flex flex-wrap gap-3">
        <button type="submit"
                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
            Simpan
        </button>
        <a href="{{ route('counselor.announcements.index') }}"
           class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
            Batal
        </a>
    </div>
</form>
