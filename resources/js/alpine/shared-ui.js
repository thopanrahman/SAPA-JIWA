/**
 * Komponen Alpine.js CSP bersama untuk formulir, modal profil, keluhan siswa, dan halaman pesan positif.
 */

export function submitState() {
    return {
        submitting: false,
        idleLabel: 'Simpan',
        busyLabel: 'Memproses...',

        init() {
            if (this.$el.dataset.idleLabel) {
                this.idleLabel = this.$el.dataset.idleLabel;
            }
            if (this.$el.dataset.busyLabel) {
                this.busyLabel = this.$el.dataset.busyLabel;
            }
        },

        startSubmit(event) {
            if (this.submitting) {
                event?.preventDefault?.();
                return;
            }

            this.submitting = true;
        },

        get isIdle() {
            return !this.submitting;
        },

        get buttonLabel() {
            return this.submitting ? this.busyLabel : this.idleLabel;
        },
    };
}

export function passwordToggle() {
    return {
        showPassword: false,

        toggle() {
            this.showPassword = !this.showPassword;
        },

        get isHidden() {
            return !this.showPassword;
        },

        get inputType() {
            return this.showPassword ? 'text' : 'password';
        },

        get ariaLabel() {
            return this.showPassword ? 'Sembunyikan password' : 'Tampilkan password';
        },
    };
}

export function dismissible() {
    return {
        open: true,

        dismiss() {
            this.open = false;
        },
    };
}

export function togglePanel() {
    return {
        open: false,
        openLabel: 'Sembunyikan',
        closedLabel: 'Lihat',

        init() {
            if (this.$el.dataset.openLabel) {
                this.openLabel = this.$el.dataset.openLabel;
            }
            if (this.$el.dataset.closedLabel) {
                this.closedLabel = this.$el.dataset.closedLabel;
            }
        },

        toggle() {
            this.open = !this.open;
        },

        close() {
            this.open = false;
        },

        get expanded() {
            return this.open ? 'true' : 'false';
        },

        get arrowClass() {
            return this.open ? 'rotate-180' : '';
        },

        get toggleLabel() {
            return this.open ? this.openLabel : this.closedLabel;
        },
    };
}

export function profileModals() {
    return {
        editModalOpen: false,
        passwordModalOpen: false,
        openPasswordModal: false,
        openPhotoModal: false,

        init() {
            this.editModalOpen = this.$el.dataset.editOpen === '1';
            this.passwordModalOpen = this.$el.dataset.passwordOpen === '1';
            this.openPasswordModal = this.$el.dataset.openPassword === '1';
            this.openPhotoModal = this.$el.dataset.openPhoto === '1';
        },

        openEdit() {
            this.editModalOpen = true;
        },

        closeEdit() {
            this.editModalOpen = false;
        },

        openBkPassword() {
            this.passwordModalOpen = true;
        },

        closeBkPassword() {
            this.passwordModalOpen = false;
        },

        openStudentPassword() {
            this.openPasswordModal = true;
        },

        closeStudentPassword() {
            this.openPasswordModal = false;
        },

        openPhoto() {
            this.openPhotoModal = true;
        },

        closePhoto() {
            this.openPhotoModal = false;
        },
    };
}

export function photoPreview() {
    return {
        previewUrl: null,

        handleFileChange(event) {
            const file = event?.target?.files?.[0];
            if (!file) {
                return;
            }
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.previewUrl = URL.createObjectURL(file);
        },

        destroy() {
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = null;
            }
        },
    };
}

export function studentComplaintForm() {
    return {
        selectedFeeling: '',
        selectedCategory: '',
        contentLength: 0,

        init() {
            this.selectedFeeling = this.$el.dataset.initialFeeling ?? '';
            this.selectedCategory = this.$el.dataset.initialCategory ?? '';
            const initialLen = Number(this.$el.dataset.initialLength ?? 0);
            this.contentLength = Number.isFinite(initialLen) ? initialLen : 0;
        },

        isFeeling(slug) {
            return this.selectedFeeling === slug;
        },

        feelingCardClass(slug) {
            return this.selectedFeeling === slug
                ? 'border-purple-600 bg-purple-50/90 shadow-md ring-2 ring-purple-500/80 dark:border-purple-400 dark:bg-purple-950/50'
                : 'border-slate-200 bg-white hover:border-purple-300 dark:border-slate-800 dark:bg-[#161622] dark:hover:border-purple-700';
        },

        isCategory(slug) {
            return this.selectedCategory === slug;
        },

        categoryCardClass(slug, activeClass) {
            return this.selectedCategory === slug ? activeClass : '';
        },

        categoryPillClass(slug, pillClass) {
            return this.selectedCategory === slug ? `${pillClass} border-transparent` : 'opacity-30';
        },

        updateContentLength(event) {
            this.contentLength = String(event?.target?.value ?? '').length;
        },

        get counterClass() {
            return this.contentLength > 4500 ? 'text-amber-600 font-bold' : '';
        },
    };
}

export function complaintPrivacyNotice() {
    return {
        storageKey: '',

        init() {
            const userId = this.$el.dataset.userId ?? 'unknown';
            const noticeVersion = this.$el.dataset.noticeVersion ?? '1';
            this.storageKey = `sapa.complaint-privacy.${noticeVersion}.${userId}`;

            // Hanya cerita pertama yang membuka penjelasan secara otomatis.
            // Pengguna yang sudah pernah menutupnya tidak dipaksa melihatnya lagi.
            if (this.$el.dataset.firstStory !== '1') {
                return;
            }

            try {
                if (window.localStorage.getItem(this.storageKey) === '1') {
                    this.$el.open = false;
                }
            } catch {
                // Penyimpanan browser tidak tersedia; biarkan penjelasan tetap terbuka.
            }
        },

        acknowledge() {
            try {
                window.localStorage.setItem(this.storageKey, '1');
            } catch {
                // Abaikan; pengguna tetap bisa melanjutkan tanpa penyimpanan ini.
            }

            this.$el.open = false;
        },
    };
}

export function pesanUntukJiwaPage() {
    return {
        activeModal: false,
        modalTitle: '',
        modalCategory: '',
        modalContent: '',
        modalTip: '',
        quotesList: [],
        currentQuoteIndex: 0,

        init() {
            try {
                const parsed = JSON.parse(this.$el.dataset.quotes || '[]');
                if (Array.isArray(parsed)) {
                    this.quotesList = parsed;
                }
            } catch {
                this.quotesList = [];
            }
        },

        get currentQuoteText() {
            return this.quotesList[this.currentQuoteIndex]?.quote ?? '';
        },

        get currentQuoteSub() {
            return this.quotesList[this.currentQuoteIndex]?.sub ?? '';
        },

        nextQuote() {
            if (this.quotesList.length === 0) {
                return;
            }
            this.currentQuoteIndex = (this.currentQuoteIndex + 1) % this.quotesList.length;
        },

        openFromCard(event) {
            const card = event?.currentTarget instanceof HTMLElement ? event.currentTarget : null;
            if (!card) {
                return;
            }
            this.modalTitle = card.dataset.msgTitle ?? '';
            this.modalCategory = card.dataset.msgCategory ?? '';
            this.modalContent = card.dataset.msgContent ?? '';
            this.modalTip = card.dataset.msgTip ?? '';
            this.activeModal = true;
        },

        closeModal() {
            this.activeModal = false;
        },
    };
}
