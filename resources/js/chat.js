/**
 * Komponen chat real-time dengan pratinjau lampiran & progres unggah.
 *
 * Pesan tetap disimpan lewat HTTP; WebSocket hanya untuk pengiriman cepat.
 * Semua konten dimasukkan dengan textContent agar aman dari XSS dan mematuhi
 * CSP ketat (tanpa innerHTML maupun inline style).
 */
export function chatRoom(conversationId = null, currentUserId = null) {
    return {
        conversationId,
        currentUserId,
        content: '',
        online: [],
        realtime: 'connecting',
        rendered: new Set(),
        selectedFiles: [],
        previewUrls: [],
        sending: false,
        uploading: false,
        uploadProgress: 0,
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
            if (this.uploading) {
                return `Mengunggah ${this.uploadProgress}%`;
            }
            return this.sending ? 'Mengirim...' : 'Kirim';
        },

        get uploadStatusText() {
            return this.uploadProgress > 0
                ? `Mengunggah lampiran (${this.uploadProgress}%)...`
                : 'Memeriksa dan mengunggah lampiran...';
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

        destroy() {
            this.revokePreviews();
        },

        revokePreviews() {
            this.previewUrls.forEach((url) => URL.revokeObjectURL(url));
            this.previewUrls = [];
        },

        formatFileSize(bytes) {
            if (bytes >= 1024 * 1024) {
                return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
            }
            if (bytes >= 1024) {
                return `${Math.round(bytes / 1024)} KB`;
            }
            return `${bytes} B`;
        },

        fileTypeBadge(file) {
            const parts = (file?.name ?? '').split('.');
            const ext = parts.length > 1 ? parts.pop().toUpperCase() : '';
            return ext || (file?.type ? file.type.split('/').pop().toUpperCase() : 'FILE');
        },

        handleFilesSelected(event) {
            this.error = null;
            const incoming = Array.from(event?.target?.files ?? []);
            if (incoming.length === 0) {
                return;
            }

            const combined = [...this.selectedFiles, ...incoming];
            if (combined.length > 5) {
                this.error = 'Maksimal 5 lampiran per pesan.';
                this.selectedFiles = combined.slice(0, 5);
            } else {
                this.selectedFiles = combined;
            }

            const oversized = this.selectedFiles.find((file) => file.size > 10 * 1024 * 1024);
            if (oversized) {
                this.error = `Berkas "${oversized.name}" melebihi batas maksimal 10 MB.`;
            }

            this.syncFileInput();
            this.renderAttachmentPreviews();
        },

        removeSelectedFile(index) {
            this.selectedFiles = this.selectedFiles.filter((_, idx) => idx !== index);
            this.syncFileInput();
            this.renderAttachmentPreviews();
        },

        clearSelectedFiles() {
            this.selectedFiles = [];
            this.syncFileInput();
            this.renderAttachmentPreviews();
        },

        syncFileInput() {
            const input = this.$refs.fileInput;
            if (!input || typeof DataTransfer === 'undefined') {
                return;
            }
            const dt = new DataTransfer();
            this.selectedFiles.forEach((file) => dt.items.add(file));
            input.files = dt.files;
        },

        renderAttachmentPreviews() {
            const container = this.$refs.attachmentPreview;
            if (!container) {
                return;
            }

            this.revokePreviews();
            container.replaceChildren();

            if (this.selectedFiles.length === 0) {
                container.classList.add('hidden');
                container.classList.remove('flex');
                return;
            }

            container.classList.remove('hidden');
            container.classList.add('flex');

            this.selectedFiles.forEach((file, index) => {
                const card = document.createElement('div');
                card.className =
                    'flex max-w-[240px] items-center gap-2.5 rounded-xl border border-purple-200/80 bg-white px-2.5 py-2 text-xs shadow-2xs dark:border-[#2D2D3F] dark:bg-[#1C1C2A]';

                if (file.type && file.type.startsWith('image/')) {
                    const url = URL.createObjectURL(file);
                    this.previewUrls.push(url);
                    const img = document.createElement('img');
                    img.src = url;
                    img.alt = `Pratinjau ${file.name}`;
                    img.className = 'h-11 w-11 shrink-0 rounded-lg object-cover border border-purple-100 dark:border-slate-700';
                    card.appendChild(img);
                } else {
                    const badge = document.createElement('span');
                    badge.className =
                        'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-purple-100 text-[10px] font-extrabold text-purple-700 dark:bg-purple-950/60 dark:text-purple-300';
                    badge.textContent = this.fileTypeBadge(file);
                    card.appendChild(badge);
                }

                const info = document.createElement('div');
                info.className = 'min-w-0 flex-1';

                const nameEl = document.createElement('p');
                nameEl.className = 'truncate font-semibold text-slate-800 dark:text-slate-100';
                nameEl.textContent = file.name;
                info.appendChild(nameEl);

                const metaEl = document.createElement('p');
                metaEl.className = 'text-[10px] text-slate-500 dark:text-slate-400';
                metaEl.textContent = `${this.fileTypeBadge(file)} · ${this.formatFileSize(file.size)}`;
                info.appendChild(metaEl);

                card.appendChild(info);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className =
                    'ml-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-300';
                removeBtn.setAttribute('aria-label', `Hapus ${file.name}`);
                removeBtn.textContent = '×';
                removeBtn.addEventListener('click', () => this.removeSelectedFile(index));
                card.appendChild(removeBtn);

                container.appendChild(card);
            });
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

        buildAvatarNode(sender) {
            const box = document.createElement('div');
            box.className =
                'mb-1 h-8 w-8 shrink-0 overflow-hidden rounded-full border-2 border-white bg-[#EDE5FA] shadow-sm dark:border-[#11111B] dark:bg-purple-950/60';
            box.setAttribute('aria-hidden', 'true');

            if (sender?.avatar_url) {
                const img = document.createElement('img');
                img.src = sender.avatar_url;
                img.alt = '';
                img.className = 'h-full w-full object-cover object-top';
                box.appendChild(img);
            } else {
                const fallback = document.createElement('div');
                fallback.className =
                    'flex h-full w-full items-center justify-center bg-gradient-to-tr from-[#7C3AED] to-[#A855F7] text-[11px] font-bold text-white';
                fallback.textContent = (sender?.name ?? 'P').substring(0, 1).toUpperCase();
                box.appendChild(fallback);
            }

            return box;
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
                wrapper.appendChild(this.buildAvatarNode(payload.sender));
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

            if (payload.content) {
                const content = document.createElement('p');
                content.className = 'whitespace-pre-line break-words text-sm leading-relaxed';
                content.dataset.messageContent = '';
                content.textContent = payload.content;
                bubble.appendChild(content);
            }

            (payload.attachments ?? []).forEach((attachment) => {
                const container = document.createElement('div');
                container.className = 'mt-2 space-y-1.5';

                if (attachment.available && attachment.download_url) {
                    if (attachment.is_image && attachment.preview_url) {
                        const previewLink = document.createElement('a');
                        previewLink.href = attachment.preview_url;
                        previewLink.target = '_blank';
                        previewLink.rel = 'noopener noreferrer';
                        previewLink.className = `block overflow-hidden rounded-xl border ${
                            mine ? 'border-white/20 bg-white/10' : 'border-slate-200 bg-slate-50 dark:border-[#2D2D3F] dark:bg-[#1C1C2A]'
                        }`;

                        const img = document.createElement('img');
                        img.src = attachment.preview_url;
                        img.alt = `Lampiran gambar ${attachment.name}`;
                        img.loading = 'lazy';
                        img.className = 'max-h-56 w-full object-cover';
                        previewLink.appendChild(img);
                        container.appendChild(previewLink);
                    }

                    const link = document.createElement('a');
                    link.href = attachment.download_url;
                    link.className = `inline-flex max-w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs underline decoration-dotted underline-offset-2 ${
                        mine
                            ? 'bg-white/15 text-white hover:bg-white/25'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-[#1C1C2A] dark:text-slate-200'
                    }`;

                    const typeTag = document.createElement('span');
                    typeTag.className = 'rounded bg-black/15 px-1.5 py-0.5 text-[10px] font-bold uppercase';
                    typeTag.textContent = attachment.type_label ?? 'FILE';
                    link.appendChild(typeTag);

                    const nameSpan = document.createElement('span');
                    nameSpan.className = 'truncate';
                    nameSpan.textContent = attachment.name;
                    link.appendChild(nameSpan);

                    if (attachment.size_label) {
                        const sizeSpan = document.createElement('span');
                        sizeSpan.className = 'shrink-0 opacity-75';
                        sizeSpan.textContent = attachment.size_label;
                        link.appendChild(sizeSpan);
                    }

                    container.appendChild(link);
                } else {
                    const badge = document.createElement('span');
                    badge.className = `inline-flex max-w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs ${
                        mine
                            ? 'bg-white/10 text-purple-100'
                            : 'bg-slate-100 text-slate-500 dark:bg-[#1C1C2A] dark:text-slate-400'
                    }`;
                    badge.textContent =
                        attachment.scan_status === 'pending'
                            ? '\u{1F512} Lampiran sedang diperiksa...'
                            : '\u{1F512} Lampiran tidak tersedia';
                    container.appendChild(badge);
                }

                bubble.appendChild(container);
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

            if (mine) {
                wrapper.appendChild(this.buildAvatarNode(payload.sender));
            }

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

        uploadWithProgress(url, csrfToken, formData) {
            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', url, true);
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.addEventListener('progress', (event) => {
                    if (event.lengthComputable) {
                        this.uploadProgress = Math.min(99, Math.round((event.loaded / event.total) * 100));
                    }
                });

                xhr.addEventListener('load', () => {
                    let data = null;
                    try {
                        data = JSON.parse(xhr.responseText);
                    } catch (e) {
                        data = null;
                    }
                    resolve({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, data });
                });

                xhr.addEventListener('error', () => reject(new Error('Network error')));
                xhr.addEventListener('abort', () => reject(new Error('Upload aborted')));
                xhr.send(formData);
            });
        },

        async submit(event) {
            event.preventDefault();

            const form = event.target;
            const trimmed = this.content.trim();
            const hasFiles = this.selectedFiles.length > 0;

            if (trimmed === '' && !hasFiles) {
                this.error = 'Tulis pesan atau pilih minimal satu foto/file.';
                return;
            }

            this.sending = true;
            this.uploading = hasFiles;
            this.uploadProgress = 0;
            this.error = null;

            try {
                const csrfToken = form.querySelector('[name="_token"]').value;
                const formData = new FormData(form);
                formData.delete('attachments[]');
                this.selectedFiles.forEach((file) => formData.append('attachments[]', file));

                const result = await this.uploadWithProgress(form.action, csrfToken, formData);

                if (!result.ok) {
                    const data = result.data;
                    this.error =
                        data?.errors?.attachments?.[0] ??
                        data?.errors?.content?.[0] ??
                        data?.message ??
                        'Pesan atau lampiran gagal dikirim. Periksa format dan ukuran berkas.';
                    return;
                }

                this.uploadProgress = 100;
                this.renderMessage(result.data.message);
                this.scrollIfFollowing(true);
                form.reset();
                this.content = '';
                this.clearSelectedFiles();
            } catch (error) {
                this.error = 'Koneksi bermasalah. Pesan atau lampiran belum terkirim, coba lagi.';
            } finally {
                this.sending = false;
                this.uploading = false;
                this.uploadProgress = 0;
            }
        },
    };
}
