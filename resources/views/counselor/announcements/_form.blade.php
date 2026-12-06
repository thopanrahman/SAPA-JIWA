@php
    $isEdit = isset($announcement);
    $action = $isEdit ? route('counselor.announcements.update', $announcement) : route('counselor.announcements.store');
@endphp

<form method="POST" action="{{ $action }}"
      class="max-w-3xl space-y-5 rounded-[1.75rem] border border-purple-100 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-[#1C1C2A]">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="title" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Judul</label>
        <input id="title" name="title" type="text" required maxlength="200"
               value="{{ old('title', $announcement->title ?? '') }}"
               placeholder="Masukkan judul pengumuman..."
               class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-[#F7F4FC] px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-slate-700 dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/60">
    </div>

    <div>
        <label for="content" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Isi pengumuman</label>
        <textarea id="content" name="content" rows="7" required maxlength="10000"
                  placeholder="Tuliskan informasi jadwal konseling atau pengumuman sekolah..."
                  class="mt-1.5 block w-full rounded-2xl border border-slate-200 bg-[#F7F4FC] px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-200 dark:border-slate-700 dark:bg-[#11111B] dark:text-white dark:focus:ring-purple-900/60">{{ old('content', $announcement->content ?? '') }}</textarea>
        <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
            Jangan menuliskan data pribadi siswa. Pengumuman dapat memuat informasi jadwal konseling.
        </p>
    </div>

    <label class="flex items-center gap-2.5 rounded-xl border border-purple-100 bg-[#F7F4FC]/70 px-4 py-3 text-xs font-semibold text-slate-700 dark:border-slate-800 dark:bg-[#11111B] dark:text-slate-200">
        <input type="checkbox" name="publish" value="1"
               @checked(old('publish', $announcement->published_at ?? false))
               class="h-4 w-4 rounded border-slate-300 text-[#7C3AED] focus:ring-purple-300">
        <span>Terbitkan sekarang (tanpa centang = simpan sebagai draf)</span>
    </label>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit"
                class="rounded-xl bg-[#7C3AED] px-5 py-2.5 text-xs font-bold text-white shadow-sm shadow-purple-900/20 transition hover:bg-[#6D28D9]">
            Simpan
        </button>
        <a href="{{ route('counselor.announcements.index') }}"
           class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
            Batal
        </a>
    </div>
</form>
