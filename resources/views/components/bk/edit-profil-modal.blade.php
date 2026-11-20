@props([
    'hasRoute' => false,
    'nama' => '',
    'email' => '',
    'phone' => '',
    'avatar' => null,
])

@php
    $actionUrl = Route::has('profile.update') ? route('profile.update') : null;
    $isAvailable = $hasRoute && $actionUrl !== null;
@endphp

<div x-show="editModalOpen"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
     style="display: none;"
     @keydown.escape.window="editModalOpen = false">

    <div @click.away="editModalOpen = false"
         class="relative w-full max-w-md rounded-3xl border border-purple-200/70 bg-white p-6 shadow-2xl sm:p-7 dark:border-slate-800 dark:bg-[#1C1C2A]">

        <button type="button"
                @click="editModalOpen = false"
                class="absolute top-5 right-5 flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition-colors hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700"
                aria-label="Tutup modal">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="flex items-center gap-3">
            @if ($avatar)
                <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full border-2 border-[#EDE5FA] bg-[#EDE5FA] dark:border-purple-900/70 dark:bg-purple-950/70">
                    <img src="{{ $avatar }}"
                         alt="Foto profil Guru BK"
                         class="h-full w-full object-cover object-top"
                         onerror="this.parentElement.style.display='none'">
                </div>
            @endif
            <div>
                <h3 class="text-xl font-bold text-slate-900 dark:text-white">Edit Profil</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Perbarui informasi akun Guru BK Anda.
                </p>
            </div>
        </div>

        @if ($isAvailable)
            <form method="POST" action="{{ $actionUrl }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="edit_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nama Lengkap</label>
                    <input id="edit_name"
                           name="name"
                           type="text"
                           required
                           maxlength="150"
                           autocomplete="name"
                           value="{{ old('name', $nama) }}"
                           class="mt-1 w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-purple-600 focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('name')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="edit_email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Email Akun</label>
                    <input id="edit_email"
                           name="email"
                           type="email"
                           required
                           maxlength="255"
                           autocomplete="email"
                           value="{{ old('email', $email) }}"
                           class="mt-1 w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-purple-600 focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                        Jika email diubah, verifikasi ulang diperlukan sebelum akun dipakai kembali.
                    </p>
                </div>

                <div>
                    <label for="edit_phone" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nomor Telepon</label>
                    <input id="edit_phone"
                           name="phone_number"
                           type="tel"
                           maxlength="30"
                           autocomplete="tel"
                           value="{{ old('phone_number', $phone === 'Belum diisi' ? '' : $phone) }}"
                           placeholder="Contoh: 081234567890"
                           class="mt-1 w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-purple-600 focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('phone_number')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-2xl bg-[#EDE5FA]/70 px-3.5 py-2.5 text-[11px] leading-relaxed text-purple-950 dark:bg-purple-950/40 dark:text-purple-200">
                    Peran, NIP, status akun, dan foto profil dikelola oleh sistem sekolah.
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button"
                            @click="editModalOpen = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-[#7C3AED] px-5 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-purple-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        @else
            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
                Fitur perubahan profil belum aktif pada konfigurasi route sistem saat ini. Silakan hubungi Pengelola Sistem sekolah.
            </div>
            <div class="mt-5 flex justify-end">
                <button type="button"
                        @click="editModalOpen = false"
                        class="rounded-xl bg-[#7C3AED] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-purple-700">
                    Tutup
                </button>
            </div>
        @endif
    </div>
</div>
