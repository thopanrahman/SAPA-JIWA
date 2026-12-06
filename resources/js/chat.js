/**
 * Komponen chat real-time.
 *
 * Pesan tetap disimpan lewat HTTP; WebSocket hanya untuk pengiriman cepat.
 * Semua konten dimasukkan dengan textContent agar aman dari XSS.
 */
export function chatRoom(conversationId = null, currentUserId = null) {
    return {
        conversationId,
        currentUserId,
        content: '',
        online: [],
        realtime: 'connecting',
        rendered: new Set(),
        sending: false,
        error: null,

        get count() {
            return this.content.length;
        },

        get realtimeBadgeClass() {
            if (this.realtime === 'online') {
                return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
            }
            if (this.realtime === 'connecting') {
                return 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
            }
            return 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300';
        },

        get realtimeDotClass() {
            if (this.realtime === 'online') {
                return 'bg-emerald-500';
            }
            if (this.realtime === 'connecting') {
                return 'bg-amber-500';
            }
            return 'bg-slate-400';
        },

        get realtimeStatusText() {
            if (this.realtime === 'online') {
                return this.online.length > 1
                    ? `Real-time aktif · ${this.online.length} pengguna`
                    : 'Real-time aktif';
            }
            if (this.realtime === 'connecting') {
                return 'Menghubungkan real-time…';
            }
            return 'Mode tanpa real-time';
        },

        get submitButtonText() {
            return this.sending ? 'Mengirim...' : 'Kirim';
        },

        init() {
            if (this.conversationId === null && this.$el?.dataset?.conversationId) {
                this.conversationId = Number(this.$el.dataset.conversationId);
            }
            if (this.currentUserId === null && this.$el?.dataset?.currentUserId) {
                this.currentUserId = Number(this.$el.dataset.currentUserId);
            }

            this.$refs.timeline?.querySelectorAll('[data-message-id]').forEach((element) => {
                this.rendered.add(String(element.dataset.messageId));
            });

            this.jumpToLatest();
            this.subscribe();
            this.joinPresence();
        },

        subscribe() {
            if (!window.Echo) {
                this.realtime = 'offline';

                return;
            }

            try {
                window.Echo.private(`conversation.${this.conversationId}`)
                    .listen('.message.sent', (event) => this.renderMessage(event.message))
                    .listen('.message.updated', (event) => this.patchMessage(event.message))
                    .listen('.message.read', () => this.markReadTicks());

                window.Echo.connector?.pusher?.connection?.bind('state_change', (states) => {
                    this.realtime = states.current === 'connected' ? 'online' : 'offline';
                });
            } catch (error) {
                this.realtime = 'offline';
            }
        },

        joinPresence() {
            if (!window.Echo) {
                return;
            }

            try {
                window.Echo.join(`online.${this.conversationId}`)
                    .here((users) => {
                        this.online = users;
                    })
                    .joining((user) => {
                        this.online = [...this.online.filter((item) => item.id !== user.id), user];
                    })
                    .leaving((user) => {
                        this.online = this.online.filter((item) => item.id !== user.id);
                    })
                    .error(() => {
                        this.realtime = 'offline';
                    });
            } catch (error) {
                this.realtime = 'offline';
            }
        },

        isNearBottom() {
            const element = this.$refs.scroll;

            if (!element) {
                return true;
            }

            return element.scrollHeight - element.scrollTop - element.clientHeight < 120;
        },

        jumpToLatest() {
            const element = this.$refs.scroll;

            if (element) {
                element.scrollTop = element.scrollHeight;
            }
        },

        scrollIfFollowing(stick) {
            if (stick) {
                requestAnimationFrame(() => this.jumpToLatest());
            }
        },

        renderMessage(payload) {
            if (!payload || this.rendered.has(String(payload.id))) {
                return;
            }

            this.rendered.add(String(payload.id));

            const stick = this.isNearBottom();
            const mine = Number(payload.sender?.id) === Number(this.currentUserId);

            const wrapper = document.createElement('div');
            wrapper.className = `flex items-end gap-2 ${mine ? 'justify-end' : 'justify-start'}`;
            wrapper.dataset.entry = 'message';
            wrapper.dataset.messageId = payload.id;

            if (!mine) {
                const avatar = document.createElement('div');
                avatar.className =
                    'mb-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-tr from-[#7C3AED] to-[#A855F7] text-[11px] font-bold text-white';
                avatar.setAttribute('aria-hidden', 'true');
                avatar.textContent = (payload.sender?.name ?? 'P').substring(0, 1).toUpperCase();
                wrapper.appendChild(avatar);
            }

            const bubble = document.createElement('div');
            bubble.className = `max-w-[85%] rounded-2xl px-4 py-2.5 shadow-xs sm:max-w-[75%] ${
                mine
                    ? 'rounded-br-md bg-[#7C3AED] text-white'
                    : 'rounded-bl-md border border-slate-200 bg-white text-slate-800 dark:border-[#2D2D3F] dark:bg-[#11111B] dark:text-slate-100'
            }`;

            if (!mine) {
                const name = document.createElement('p');
                name.className = 'text-[11px] font-semibold text-[#7C3AED] dark:text-purple-300';
                name.textContent = payload.sender?.name ?? 'Pengguna';
                bubble.appendChild(name);
            }

            const content = document.createElement('p');
            content.className = 'whitespace-pre-line break-words text-sm leading-relaxed';
            content.dataset.messageContent = '';
            content.textContent = payload.content;
            bubble.appendChild(content);

            (payload.attachments ?? []).forEach((attachment) => {
                if (attachment.available && attachment.download_url) {
                    const link = document.createElement('a');
                    link.href = attachment.download_url;
                    link.className = `mt-2 inline-flex max-w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs underline decoration-dotted underline-offset-2 ${
                        mine
                            ? 'bg-white/15 text-white hover:bg-white/25'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-[#1C1C2A] dark:text-slate-200'
                    }`;
                    link.textContent = `\u{1F4CE} ${attachment.name}`;
                    bubble.appendChild(link);
                } else {
                    const badge = document.createElement('span');
                    badge.className = `mt-2 inline-flex max-w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs ${
                        mine
                            ? 'bg-white/10 text-purple-100'
                            : 'bg-slate-100 text-slate-500 dark:bg-[#1C1C2A] dark:text-slate-400'
                    }`;
                    badge.textContent =
                        attachment.scan_status === 'pending'
                            ? '\u{1F512} Lampiran sedang diperiksa...'
                            : '\u{1F512} Lampiran tidak tersedia';
                    bubble.appendChild(badge);
                }
            });

            const meta = document.createElement('div');
            meta.className = `mt-1 flex flex-wrap items-center gap-2 text-[10px] ${
                mine ? 'text-purple-100' : 'text-slate-400'
            }`;
            meta.dataset.messageMeta = '';

            const time = document.createElement('span');
            time.textContent = payload.created_at_label ?? '';
            meta.appendChild(time);

            if (mine) {
                const tick = document.createElement('span');
                tick.dataset.readTick = '';
                tick.textContent = 'Terkirim';
                meta.appendChild(tick);
            }

            if (payload.is_urgent) {
                const urgent = document.createElement('span');
                urgent.textContent = '\u00B7 Prioritas';
                meta.appendChild(urgent);
            }

            bubble.appendChild(meta);
            wrapper.appendChild(bubble);
            this.$refs.timeline?.appendChild(wrapper);
            this.scrollIfFollowing(stick);
        },

        patchMessage(payload) {
            const node = this.$refs.timeline?.querySelector(`[data-message-id="${payload.id}"]`);

            if (!node) {
                return;
            }

            const content = node.querySelector('[data-message-content]');
            if (content) {
                content.textContent = payload.content;
            }

            const meta = node.querySelector('[data-message-meta]');
            if (meta && payload.edited_at && !meta.querySelector('[data-edited]')) {
                const edited = document.createElement('span');
                edited.dataset.edited = '';
                edited.textContent = '\u00B7 Diedit';
                meta.appendChild(edited);
            }
        },

        markReadTicks() {
            const mine = this.$refs.timeline?.querySelectorAll('[data-read-tick]') ?? [];

            mine.forEach((node) => {
                node.textContent = 'Dibaca';
            });
        },

        async submit(event) {
            event.preventDefault();

            const form = event.target;

            this.sending = true;
            this.error = null;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                        Accept: 'application/json',
                    },
                    body: new FormData(form),
                });

                if (!response.ok) {
                    const data = await response.json().catch(() => null);
                    this.error =
                        data?.errors?.content?.[0] ??
                        data?.errors?.attachments?.[0] ??
                        data?.message ??
                        'Pesan gagal dikirim. Periksa isian atau lampiran.';
                    return;
                }

                const data = await response.json();
                this.renderMessage(data.message);
                this.scrollIfFollowing(true);
                form.reset();
                this.content = '';
            } catch (error) {
                this.error = 'Koneksi bermasalah. Pesan belum terkirim, coba lagi.';
            } finally {
                this.sending = false;
            }
        },
    };
}
