@php
    $categories = config('sapa.complaint_categories');
    $feelings = config('sapa.feelings');
    $currentDate = null;
@endphp

<div class="space-y-4" data-timeline x-ref="timeline">
    @forelse ($timeline as $item)
        @php
            $dateKey = $item['at']?->translatedFormat('l, d F Y') ?? 'Tanpa tanggal';
        @endphp
        @if ($dateKey !== $currentDate)
            @php
                $currentDate = $dateKey;
            @endphp
            <div class="flex items-center gap-3" data-date-separator>
                <span class="h-px flex-1 bg-slate-200 dark:bg-[#27273A]"></span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#27273A] dark:text-slate-400">
                    {{ $dateKey }}
                </span>
                <span class="h-px flex-1 bg-slate-200 dark:bg-[#27273A]"></span>
            </div>
        @endif

        @if ($item['type'] === 'complaint')
            @php
                $complaint = $item['complaint'];
                $category = $categories[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#7C3AED'];
                $catClass = array_key_exists($complaint->category, $categories) ? 'sapa-cat-' . $complaint->category : 'sapa-cat-default';
                $feeling = $feelings[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
            @endphp
            <article class="rounded-2xl border border-purple-100 border-l-4 bg-[#EDE5FA]/50 p-4 dark:border-[#2D2D3F] dark:bg-purple-950/20 {{ $catClass }} sapa-cat-border-l"
                     data-entry="complaint">
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $catClass }} sapa-cat-pill">
                        {{ $category['label'] }}
                    </span>
                    <span class="text-slate-600 dark:text-slate-300">{{ $feeling['emoji'] }} {{ $feeling['label'] }}</span>
                    @if ($complaint->is_urgent)
                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 font-semibold text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-900">
                            Prioritas
                        </span>
                    @endif
                    <span class="ml-auto text-slate-400">{{ $complaint->created_at?->format('H:i') }}</span>
                </div>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-800 dark:text-slate-100">{{ $complaint->content }}</p>
                <p class="mt-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Keluhan</p>
            </article>
        @else
            @php
                $message = $item['message'];
                $mine = $message->sender_user_id === auth()->id();
                $senderName = $message->sender?->name ?? 'Pengguna';
                $senderAvatar = $message->sender
                    ? $message->sender->avatarUrl()
                    : asset('assets/pages/profile/siswa/fiks/avatar siswa.png');
            @endphp
            <div class="flex items-end gap-2 {{ $mine ? 'justify-end' : 'justify-start' }}"
                 data-entry="message" data-message-id="{{ $message->message_id }}">
                @unless ($mine)
                    <div class="mb-1 h-8 w-8 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60"
                         aria-hidden="true">
                        <img src="{{ $senderAvatar }}"
                             alt=""
                             class="h-full w-full object-cover object-top">
                    </div>
                @endunless

                <div class="max-w-[85%] rounded-2xl px-4 py-2.5 shadow-xs sm:max-w-[75%] {{ $mine
                    ? 'rounded-br-md bg-[#7C3AED] text-white'
                    : 'rounded-bl-md border border-slate-200 bg-white text-slate-800 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100' }}">
                    @unless ($mine)
                        <p class="text-[11px] font-semibold text-[#7C3AED] dark:text-purple-300">
                            {{ $senderName }}
                            @if ($message->sender?->isTeacher())
                                <span class="font-normal text-slate-400">· Guru</span>
                            @endif
                        </p>
                    @endunless

                    @if ($message->is_urgent)
                        <span class="mb-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $mine
                            ? 'bg-white/20 text-white'
                            : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">
                            Prioritas
                        </span>
                    @endif

                    @if ($message->content !== '')
                        <p class="whitespace-pre-line break-words text-sm leading-relaxed" data-message-content>{{ $message->content }}</p>
                    @endif

                    @if ($message->relationLoaded('attachments') && $message->attachments->isNotEmpty())
                        <ul class="mt-2 space-y-2">
                            @foreach ($message->attachments as $attachment)
                                <li class="space-y-1.5">
                                    @if ($attachment->isAvailable() && $attachment->hasSafePublishedStorageKey())
                                        @if ($attachment->isImage())
                                            <a href="{{ route('attachments.download', ['attachment' => $attachment, 'inline' => 1]) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="block overflow-hidden rounded-xl border {{ $mine ? 'border-white/20 bg-white/10' : 'border-slate-200 bg-slate-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]' }}">
                                                <img src="{{ route('attachments.download', ['attachment' => $attachment, 'inline' => 1]) }}"
                                                     alt="Lampiran gambar {{ $attachment->original_name }}"
                                                     loading="lazy"
                                                     class="max-h-56 w-full object-cover">
                                            </a>
                                        @endif
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('attachments.download', $attachment) }}"
                                               class="inline-flex max-w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs underline decoration-dotted underline-offset-2 {{ $mine
                                                   ? 'bg-white/15 text-white hover:bg-white/25'
                                                   : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-[#1C1C2A] dark:text-slate-200 dark:hover:bg-[#27273A]' }}">
                                                <span class="rounded bg-black/15 px-1.5 py-0.5 text-[10px] font-bold uppercase">{{ $attachment->typeLabel() }}</span>
                                                <span class="truncate">{{ $attachment->original_name }}</span>
                                                <span class="shrink-0 opacity-75">{{ $attachment->humanSize() }}</span>
                                            </a>
                                            <form method="POST" action="{{ route('attachments.hide', $attachment) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-md px-1 text-[10px] underline decoration-dotted {{ $mine ? 'text-white/80 hover:text-white' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
                                                    Sembunyikan
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex max-w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs {{ $mine
                                                ? 'bg-white/10 text-purple-100'
                                                : 'bg-slate-100 text-slate-500 dark:bg-[#1C1C2A] dark:text-slate-400' }}">
                                                <span aria-hidden="true">&#128274;</span>
                                                <span>{{ $attachment->isPending() ? 'Lampiran sedang diperiksa...' : 'Lampiran tidak tersedia' }}</span>
                                            </span>
                                            <form method="POST" action="{{ route('attachments.hide', $attachment) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-md px-1 text-[10px] underline decoration-dotted {{ $mine ? 'text-white/80 hover:text-white' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
                                                    Sembunyikan
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-1 flex flex-wrap items-center gap-2 text-[10px] {{ $mine ? 'text-purple-100' : 'text-slate-400' }}"
                         data-message-meta>
                        <span>{{ $message->created_at?->format('H:i') }}</span>
                        @if ($mine)
                            <span data-read-tick>{{ $message->read_at ? 'Dibaca' : 'Terkirim' }}</span>
                        @endif
                        @if ($message->edited_at)
                            <span data-edited>&middot; Diedit</span>
                        @endif
                    </div>

                    <div class="mt-1 flex items-center gap-3 text-[10px] {{ $mine ? 'text-purple-100' : 'text-slate-500 dark:text-slate-400' }}">
                        @if ($mine)
                            <details class="inline-block w-full">
                                <summary class="cursor-pointer rounded underline decoration-dotted underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-current">
                                    Ubah
                                </summary>
                                <form method="POST" action="{{ route('messages.update', $message) }}" class="mt-2 space-y-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <textarea name="content" rows="2" required maxlength="5000" aria-label="Ubah isi pesan"
                                              class="w-full rounded-lg border border-purple-200 px-2 py-1.5 text-xs text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED]">{{ $message->content }}</textarea>
                                    <button type="submit"
                                            class="rounded-md bg-white px-2.5 py-1 text-[11px] font-semibold text-[#7C3AED] hover:bg-purple-50">
                                        Simpan
                                    </button>
                                </form>
                            </details>
                        @endif

                        <form method="POST" action="{{ route('messages.hide', $message) }}">
                            @csrf
                            <button type="submit" class="rounded underline decoration-dotted underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-current">
                                Sembunyikan
                            </button>
                        </form>
                    </div>
                </div>
                @if ($mine)
                    <div class="mb-1 h-8 w-8 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60"
                         aria-hidden="true">
                        <img src="{{ $senderAvatar }}"
                             alt=""
                             class="h-full w-full object-cover object-top">
                    </div>
                @endif
            </div>
        @endif
    @empty
        <div class="py-10 text-center" data-empty-timeline>
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EDE5FA] text-[#7C3AED] dark:bg-purple-950/50 dark:text-purple-300">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 12h.01M12 12h.01M16 12h.01M21 12a9 9 0 11-4.2-7.6L21 3v9z"/>
                </svg>
            </div>
            <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada pesan di sini.</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tulis pesan pertama untuk memulai percakapan yang aman dan rahasia.</p>
        </div>
    @endforelse
</div>

@if ($hiddenMessages->isNotEmpty())
    <details class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]">
        <summary class="cursor-pointer rounded text-sm font-medium text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7C3AED] dark:text-slate-200">
            Pesan yang Anda sembunyikan ({{ $hiddenMessages->count() }})
        </summary>
        <ul class="mt-3 space-y-2">
            @foreach ($hiddenMessages as $hiddenMessage)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600 dark:bg-[#11111B] dark:text-slate-300">
                    <span class="line-clamp-1">{{ $hiddenMessage->content }}</span>
                    <form method="POST" action="{{ route('messages.hide', $hiddenMessage) }}">
                        @csrf
                        <button type="submit" class="rounded text-xs font-semibold text-[#7C3AED] hover:underline dark:text-purple-300">Tampilkan</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </details>
@endif
