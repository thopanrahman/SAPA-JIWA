@props(['hasPhotoRoute' => false])

@php
    $actionUrl = Route::has('profile.photo.update')
        ? route('profile.photo.update')
        : (Route::has('profile.update') ? route('profile.update') : null);
@endphp

<div x-show="openPhotoModal"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
     style="display: none;"
     @keydown.escape.window="openPhotoModal = false">

    <div @click.away="openPhotoModal = false"
         x-data="{ previewUrl: null }"
         class="relative w-full max-w-md rounded-3xl border border-purple-200/70 bg-white p-6 shadow-2xl sm:p-7 dark:border-slate-800 dark:bg-[#1C1C2A]">

        <button type="button"
                @click="openPhotoModal = false"
                class="absolute top-5 right-5 flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400"
                aria-label="Tutup modal">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Ubah Foto Profil</h3>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            Pilih foto profil yang sopan dan jelas (maksimal 2MB, format JPG/PNG/WebP).
        </p>

        @if ($actionUrl)
            <form method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                @method('PATCH')

                {{-- Input tersembunyi untuk menjaga integritas data akun --}}
                <input type="hidden" name="name" value="{{ Auth::user()->name }}">
                <input type="hidden" name="email" value="{{ Auth::user()->email }}">

                <div class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-purple-200 bg-purple-50/40 p-5 text-center dark:border-purple-900/60 dark:bg-slate-800/40">
                    <template x-if="previewUrl">
                        <img :src="previewUrl" alt="Pratinjau foto" class="mb-3 h-24 w-24 rounded-full object-cover border-2 border-purple-500 shadow-sm">
                    </template>

                    <label for="avatar_input" class="cursor-pointer rounded-xl bg-white px-4 py-2 text-xs font-bold text-purple-700 shadow-2xs border border-purple-200 hover:bg-purple-50 transition-colors dark:bg-slate-800 dark:text-purple-300 dark:border-slate-700">
                        <span>Pilih File Gambar</span>
                        <input id="avatar_input"
                               type="file"
                               name="avatar"
                               accept="image/png,image/jpeg,image/webp"
                               required
                               @change="const file = $event.target.files[0]; if(file) { previewUrl = URL.createObjectURL(file); }"
                               class="hidden">
                    </label>
                </div>

                @error('avatar')
                    <p class="text-xs font-medium text-rose-500">{{ $message }}</p>
                @enderror

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button"
                            @click="openPhotoModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-[#7C3AED] px-5 py-2 text-xs font-bold text-white shadow-xs hover:bg-purple-700">
                        Simpan Foto
                    </button>
                </div>
            </form>
        @else
            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
                Endpoint unggah foto profil belum tersedia pada konfigurasi route backend saat ini. Silakan hubungi pengelola sistem atau Guru BK untuk pembaruan foto profil.
            </div>
            <div class="mt-5 flex justify-end">
                <button type="button" @click="openPhotoModal = false" class="rounded-xl bg-purple-600 px-4 py-2 text-xs font-bold text-white">Tutup</button>
            </div>
        @endif
    </div>
</div>
