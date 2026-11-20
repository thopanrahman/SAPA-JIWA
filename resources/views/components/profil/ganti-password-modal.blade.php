@props(['hasPasswordRoute' => false])

@php
    $actionUrl = Route::has('password.change.update')
        ? route('password.change.update')
        : (Route::has('password.update') ? route('password.update') : null);
    $usePutMethod = !Route::has('password.change.update') && Route::has('password.update');
    $isAvailable = $hasPasswordRoute || ($actionUrl !== null);
@endphp

<div x-show="openPasswordModal"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
     style="display: none;"
     @keydown.escape.window="openPasswordModal = false">

    <div @click.away="openPasswordModal = false"
         class="relative w-full max-w-md rounded-3xl border border-purple-200/70 bg-white p-6 shadow-2xl sm:p-7 dark:border-slate-800 dark:bg-[#1C1C2A]">

        <button type="button"
                @click="openPasswordModal = false"
                class="absolute top-5 right-5 flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400"
                aria-label="Tutup modal">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Ganti Password</h3>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            Pastikan akunmu menggunakan kata sandi yang aman dan tidak mudah ditebak.
        </p>

        @if ($isAvailable && $actionUrl)
            <form method="POST" action="{{ $actionUrl }}" class="mt-5 space-y-4">
                @csrf
                @if ($usePutMethod)
                    @method('PUT')
                @endif

                <div>
                    <label for="current_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Password Saat Ini</label>
                    <input id="current_password"
                           name="current_password"
                           type="password"
                           required
                           autocomplete="current-password"
                           class="mt-1 w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-purple-600 focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('current_password')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @else
                        @error('current_password', 'updatePassword')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Password Baru</label>
                    <input id="new_password"
                           name="password"
                           type="password"
                           required
                           autocomplete="new-password"
                           class="mt-1 w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-purple-600 focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('password')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @else
                        @error('password', 'updatePassword')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Konfirmasi Password Baru</label>
                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           required
                           autocomplete="new-password"
                           class="mt-1 w-full rounded-xl border border-purple-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-purple-600 focus:outline-none dark:border-slate-700 dark:bg-[#11111B] dark:text-white">
                    @error('password_confirmation')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @else
                        @error('password_confirmation', 'updatePassword')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    @enderror
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button"
                            @click="openPasswordModal = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-[#7C3AED] px-5 py-2 text-xs font-bold text-white shadow-xs hover:bg-purple-700">
                        Perbarui Password
                    </button>
                </div>
            </form>
        @else
            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
                Fitur perubahan password mandiri belum aktif pada konfigurasi route sistem saat ini. Silakan hubungi Guru BK atau administrator sekolah untuk reset kata sandi.
            </div>
            <div class="mt-5 flex justify-end">
                <button type="button" @click="openPasswordModal = false" class="rounded-xl bg-purple-600 px-4 py-2 text-xs font-bold text-white">Tutup</button>
            </div>
        @endif
    </div>
</div>
