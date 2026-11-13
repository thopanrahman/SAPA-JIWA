@php
    $categories = config('sapa.complaint_categories');
    $feelings = config('sapa.feelings');
@endphp

<div class="space-y-3" data-timeline x-ref="timeline">
    @foreach ($timeline as $item)
        @if ($item['type'] === 'complaint')
            @php
                $complaint = $item['complaint'];
                $category = $categories[$complaint->category] ?? ['label' => $complaint->category, 'color' => '#64748B'];
                $feeling = $feelings[$complaint->feeling] ?? ['label' => $complaint->feeling, 'emoji' => '•'];
            @endphp
            <article class="rounded-xl border border-slate-200 border-l-4 bg-white p-4 shadow-sm"
                     style="border-left-color: {{ $category['color'] }};" data-entry="complaint">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full px-2 py-0.5 font-semibold"
                          style="color: {{ $category['color'] }}; background-color: {{ $category['color'] }}14;">
                        {{ $category['label'] }}
                    </span>
                    <span class="text-slate-500">{{ $feeling['emoji'] }} {{ $feeling['label'] }}</span>
                    @if ($complaint->is_urgent)
                        <span class="rounded-full bg-rose-50 px-2 py-0.5 font-semibold text-rose-700 ring-1 ring-rose-200">Prioritas</span>
                    @endif
                    <span class="ml-auto text-slate-400">{{ $complaint->created_at?->format('d/m/Y H:i') }}</span>
                </div>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $complaint->content }}</p>
                <p class="mt-2 text-[11px] uppercase tracking-wide text-slate-400">Keluhan</p>
            </article>
        @else
            @php
                $message = $item['message'];
                $mine = $message->sender_user_id === auth()->id();
            @endphp
            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}" data-entry="message" data-message-id="{{ $message->message_id }}">
                <div class="max-w-[85%] rounded-2xl px-4 py-2.5 {{ $mine ? 'bg-teal-600 text-white' : 'border border-slate-200 bg-white text-slate-800' }}">
                    @unless ($mine)
                        <p class="text-xs font-semibold text-slate-500">
                            {{ $message->sender?->name ?? 'Pengguna' }}
                            @if ($message->sender?->isCounselor())
                                <span class="font-normal text-slate-400">· Guru BK</span>
                            @endif
                        </p>
                    @endunless

                    <p class="whitespace-pre-line text-sm leading-relaxed" data-message-content>{{ $message->content }}</p>

                    @if ($message->relationLoaded('attachments') && $message->attachments->isNotEmpty())
                        <ul class="mt-2 space-y-1">
                            @foreach ($message->attachments as $attachment)
                                <li class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('attachments.download', $attachment) }}"
                                       class="inline-flex items-center gap-2 rounded-lg px-2 py-1 text-xs underline decoration-dotted {{ $mine ? 'bg-teal-700/40 text-teal-50' : 'bg-slate-100 text-slate-700' }}">
                                        📎 {{ $attachment->original_name }}
                                        <span class="opacity-70">{{ number_format($attachment->size_bytes / 1024, 0) }} KB</span>
                                    </a>
                                    <form method="POST" action="{{ route('attachments.hide', $attachment) }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] underline decoration-dotted opacity-70 hover:opacity-100">Sembunyikan</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] {{ $mine ? 'text-teal-100' : 'text-slate-400' }}"
                         data-message-meta>
                        <span>{{ $message->created_at?->format('H:i') }}</span>
                        @if ($mine)
                            <span data-read-tick>{{ $message->read_at ? 'Dibaca' : 'Terkirim' }}</span>
                        @endif
                        @if ($message->edited_at)
                            <span data-edited>&middot; Diedit</span>
                        @endif
                        @if ($message->is_urgent)
                            <span>&middot; Prioritas</span>
                        @endif
                    </div>

                    <div class="mt-1 flex items-center gap-3 text-[11px] {{ $mine ? 'text-teal-100' : 'text-slate-500' }}">
                        @if ($mine)
                            <details class="inline">
                                <summary class="cursor-pointer underline decoration-dotted">Ubah</summary>
                                <form method="POST" action="{{ route('messages.update', $message) }}" class="mt-2 space-y-1">
                                    @csrf
                                    @method('PATCH')
                                    <textarea name="content" rows="2" required maxlength="5000"
                                              class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs text-slate-800">{{ $message->content }}</textarea>
                                    <button type="submit" class="rounded-md bg-slate-900 px-2 py-1 text-[11px] font-semibold text-white">Simpan</button>
                                </form>
                            </details>
                        @endif

                        <form method="POST" action="{{ route('messages.hide', $message) }}">
                            @csrf
                            <button type="submit" class="underline decoration-dotted">Sembunyikan</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
</div>

@if ($hiddenMessages->isNotEmpty())
    <details class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
        <summary class="cursor-pointer text-sm font-medium text-slate-700">
            Pesan yang Anda sembunyikan ({{ $hiddenMessages->count() }})
        </summary>
        <ul class="mt-3 space-y-2">
            @foreach ($hiddenMessages as $hiddenMessage)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    <span class="line-clamp-1">{{ $hiddenMessage->content }}</span>
                    <form method="POST" action="{{ route('messages.hide', $hiddenMessage) }}">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-teal-700 hover:underline">Tampilkan</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </details>
@endif
