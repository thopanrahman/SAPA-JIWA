@php
    $activeConversationId = $activeConversationId ?? null;
    $studentAvatarFallback = asset('assets/pages/profile/siswa/fiks/avatar siswa.png');

    $totalConversations = method_exists($conversations, 'total')
        ? $conversations->total()
        : $conversations->count();
@endphp

<div class="flex min-h-0 flex-1 flex-col" x-data="searchableList">
    <div class="border-b border-purple-100 p-4 dark:border-slate-800">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold tracking-tight text-slate-900 font-heading dark:text-white">Percakapan</h2>
                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $totalConversations }} siswa dalam pendampingan Anda.</p>
            </div>
            <a href="{{ route('counselor.dashboard') }}"
               class="rounded-xl border border-purple-200 px-2.5 py-1.5 text-[10px] font-bold text-[#7C3AED] transition hover:bg-purple-50 dark:border-purple-800/50 dark:text-purple-300 dark:hover:bg-purple-950/40">
                Dashboard
            </a>
        </div>

        <label class="relative mt-3 block">
            <span class="sr-only">Cari nama siswa</span>
            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
            <input type="search"
                   x-model.debounce.200ms="q"
                   placeholder="Cari nama siswa..."
                   class="w-full rounded-xl border border-slate-200 bg-[#F7F4FC] py-2 pr-3 pl-9 text-xs text-slate-700 placeholder-slate-400 focus:border-[#7C3AED] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#7C3AED] dark:border-slate-700 dark:bg-[#11111B] dark:text-slate-200">
        </label>
    </div>

    <div class="max-h-[60vh] flex-1 space-y-1.5 overflow-y-auto p-2.5 lg:max-h-[calc(100vh-21rem)]">
        @forelse ($conversations as $conversation)
            @php
                $unread = (int) ($unreadByConversation[$conversation->conversation_id] ?? 0);
                $last = $lastMessages[$conversation->conversation_id] ?? null;
                $student = $conversation->student;
                $name = $student?->name ?? 'Siswa';
                $className = $student?->roster?->schoolClass?->class_name;
                $isActive = $activeConversationId !== null
                    && (int) $activeConversationId === (int) $conversation->conversation_id;
            @endphp

            <a href="{{ route('counselor.conversations.show', $conversation) }}"
               x-show="matchesNameEl($el)"
               data-name="{{ \Illuminate\Support\Str::lower($name) }}"
               class="block rounded-2xl border p-3 transition-all {{ $isActive
                   ? 'border-purple-300 bg-[#EDE5FA] shadow-sm dark:border-purple-700 dark:bg-purple-950/40'
                   : 'border-transparent hover:border-purple-100 hover:bg-[#F7F4FC] dark:hover:border-slate-800 dark:hover:bg-white/[0.03]' }}">
                <div class="flex items-start gap-3">
                    <div class="relative shrink-0">
                        <div class="h-10 w-10 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#1C1C2A] dark:bg-purple-950/60">
                            <img src="{{ $studentAvatarFallback }}"
                                 alt="Foto profil {{ $name }}"
                                 class="h-full w-full object-cover object-top">
                        </div>
                        @if ($unread > 0)
                            <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white">
                                {{ $unread > 9 ? '9+' : $unread }}
                            </span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100">{{ $name }}</p>
                            <span class="shrink-0 text-[9px] text-slate-400">{{ $last?->created_at?->diffForHumans(short: true) ?? '' }}</span>
                        </div>

                        <p class="mt-0.5 truncate text-[11px] {{ $unread > 0 ? 'font-semibold text-slate-700 dark:text-slate-200' : 'text-slate-500 dark:text-slate-400' }}">
                            {{ $last?->content ?? 'Belum ada pesan' }}
                        </p>

                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[9px] text-slate-400">
                            <span>Kelas {{ $className ?? '—' }}</span>
                            @if ($last?->is_urgent)
                                <span class="rounded-full bg-rose-100 px-1.5 py-0.5 font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">Pesan prioritas</span>
                            @endif
                            @if ($isActive)
                                <span class="rounded-full bg-[#7C3AED] px-1.5 py-0.5 font-bold text-white">Dibuka</span>
                            @endif
                        </div>
                    </div>
                </div>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-purple-200 p-6 text-center dark:border-purple-900/40">
                <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                    </svg>
                </div>
                <p class="mt-3 text-xs font-semibold text-slate-700 dark:text-slate-200">Belum ada percakapan</p>
                <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Percakapan muncul setelah siswa mengirim keluhan dan memilih Anda sebagai Guru BK.
                </p>
            </div>
        @endforelse
    </div>
</div>
