/**
 * Komponen chat real-time.
 *
 * Pesan tetap disimpan lewat HTTP; WebSocket hanya untuk pengiriman cepat.
 * Semua konten dimasukkan dengan textContent agar aman dari XSS.
 */
export function chatRoom(conversationId, currentUserId) {
    return {
        conversationId,
        currentUserId,
        online: [],
        rendered: new Set(),
        sending: false,
        error: null,

        init() {
            this.$refs.timeline?.querySelectorAll('[data-message-id]').forEach((element) => {
                this.rendered.add(String(element.dataset.messageId));
            });

            this.scrollToBottom();
            this.subscribe();
            this.joinPresence();
        },

        subscribe() {
            if (!window.Echo) {
                return;
            }

            window.Echo.private(`conversation.${this.conversationId}`)
                .listen('.message.sent', (event) => this.renderMessage(event.message))
                .listen('.message.updated', (event) => this.patchMessage(event.message))
                .listen('.message.read', () => this.markReadTicks());
        },

        joinPresence() {
            if (!window.Echo) {
                return;
            }

            window.Echo.join(`online.${this.conversationId}`)
                .here((users) => {
                    this.online = users;
                })
                .joining((user) => {
                    this.online = [...this.online.filter((item) => item.id !== user.id), user];
                })
                .leaving((user) => {
                    this.online = this.online.filter((item) => item.id !== user.id);
                });
        },

        renderMessage(payload) {
            if (!payload || this.rendered.has(String(payload.id))) {
                return;
            }

            this.rendered.add(String(payload.id));

            const mine = Number(payload.sender?.id) === Number(this.currentUserId);

            const wrapper = document.createElement('div');
            wrapper.className = `flex ${mine ? 'justify-end' : 'justify-start'}`;
            wrapper.dataset.entry = 'message';
            wrapper.dataset.messageId = payload.id;

            const bubble = document.createElement('div');
            bubble.className = `max-w-[85%] rounded-2xl px-4 py-2.5 ${
                mine ? 'bg-teal-600 text-white' : 'border border-slate-200 bg-white text-slate-800'
            }`;

            if (!mine) {
                const name = document.createElement('p');
                name.className = 'text-xs font-semibold text-slate-500';
                name.textContent = payload.sender?.name ?? 'Pengguna';
                bubble.appendChild(name);
            }

            const content = document.createElement('p');
            content.className = 'whitespace-pre-line text-sm leading-relaxed';
            content.dataset.messageContent = '';
            content.textContent = payload.content;
            bubble.appendChild(content);

            (payload.attachments ?? []).forEach((attachment) => {
                const link = document.createElement('a');
                link.href = attachment.download_url;
                link.className = `mt-2 inline-flex items-center gap-2 rounded-lg px-2 py-1 text-xs underline ${
                    mine ? 'bg-teal-700/40 text-teal-50' : 'bg-slate-100 text-slate-700'
                }`;
                link.textContent = `📎 ${attachment.name}`;
                bubble.appendChild(link);
            });

            const meta = document.createElement('div');
            meta.className = `mt-1 flex flex-wrap items-center gap-2 text-[11px] ${
                mine ? 'text-teal-100' : 'text-slate-400'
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
                urgent.textContent = '· Prioritas';
                meta.appendChild(urgent);
            }

            bubble.appendChild(meta);
            wrapper.appendChild(bubble);
            this.$refs.timeline.appendChild(wrapper);
            this.scrollToBottom();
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
                edited.textContent = '· Diedit';
                meta.appendChild(edited);
            }
        },

        markReadTicks() {
            document.querySelectorAll('[data-read-tick]').forEach((node) => {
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
                    this.error = data?.message ?? 'Pesan gagal dikirim. Periksa isian atau lampiran.';
                    return;
                }

                const data = await response.json();
                this.renderMessage(data.message);
                form.reset();
            } catch (error) {
                this.error = 'Koneksi bermasalah. Coba lagi.';
            } finally {
                this.sending = false;
            }
        },

        scrollToBottom() {
            requestAnimationFrame(() => {
                window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
            });
        },
    };
}
