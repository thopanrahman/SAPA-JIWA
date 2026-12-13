/**
 * Komponen Alpine.js CSP untuk Interactive Onboarding SAPA JIWA V2.
 * Mendukung persistensi server (untuk pengguna login) dan localStorage,
 * tanpa ekspresi inline agar kompatibel penuh dengan @alpinejs/csp.
 */

const TOTAL_STEPS = 8;

function readLocalCompletion(storageKey) {
    if (!storageKey) {
        return false;
    }

    try {
        return window.localStorage.getItem(storageKey) === 'done';
    } catch {
        return false;
    }
}

function writeLocalCompletion(storageKey) {
    if (!storageKey) {
        return;
    }

    try {
        window.localStorage.setItem(storageKey, 'done');
    } catch {
        // Abaikan jika browser membatasi localStorage.
    }
}

export function initOnboardingTriggers() {
    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element
            ? event.target.closest('[data-open-onboarding]')
            : null;

        if (!target) {
            return;
        }

        event.preventDefault();
        window.dispatchEvent(new CustomEvent('sapa:open-onboarding'));
    });
}

export function onboardingGuide() {
    return {
        open: false,
        step: 1,
        persisted: false,
        completeUrl: '',
        storageKey: 'sapa_jiwa_onboarding_v2_guest',
        isAuthenticated: false,
        lastFocused: null,

        init() {
            this.completeUrl = this.$el.dataset.completeUrl || '';
            this.storageKey = this.$el.dataset.storageKey || 'sapa_jiwa_onboarding_v2_guest';
            this.isAuthenticated = this.$el.dataset.authenticated === '1';

            const autoOpen = this.$el.dataset.autoOpen === '1';
            const serverCompleted = this.$el.dataset.completed === '1';
            const localCompleted = readLocalCompletion(this.storageKey);

            this.persisted = serverCompleted || localCompleted;

            if (autoOpen && !this.persisted) {
                this.open = true;
                this.step = 1;
                this.focusDialog();
            }
        },

        openGuide() {
            this.lastFocused = document.activeElement;
            this.step = 1;
            this.open = true;
            this.focusDialog();
        },

        focusDialog() {
            this.$nextTick(() => {
                if (!this.open || !this.$refs.dialog) {
                    return;
                }

                this.$refs.dialog.focus({ preventScroll: true });
            });
        },

        trapFocus(event) {
            const dialog = this.$refs.dialog;
            if (!dialog) {
                return;
            }

            const focusables = Array.from(
                dialog.querySelectorAll(
                    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
                ),
            ).filter((element) => element.offsetParent !== null || element === document.activeElement);

            if (focusables.length === 0) {
                event.preventDefault();
                dialog.focus({ preventScroll: true });
                return;
            }

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (document.activeElement === dialog) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
                return;
            }

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        next() {
            if (this.step < TOTAL_STEPS) {
                this.step += 1;
                this.syncFocusAfterStep();
            }
        },

        prev() {
            if (this.step > 1) {
                this.step -= 1;
                this.syncFocusAfterStep();
            }
        },

        goToStep(step) {
            const target = Number(step);
            if (Number.isInteger(target) && target >= 1 && target <= TOTAL_STEPS) {
                this.step = target;
                this.syncFocusAfterStep();
            }
        },

        syncFocusAfterStep() {
            this.animateStep();

            this.$nextTick(() => {
                if (!this.open) {
                    return;
                }

                const dialog = this.$refs.dialog;
                const active = document.activeElement;
                const isVisible = (element) => element instanceof HTMLElement && element.offsetParent !== null;

                // Jika tombol yang barusan diklik disembunyikan oleh x-show,
                // pindahkan fokus ke tombol utama yang sedang tampil.
                if (dialog && dialog.contains(active) && isVisible(active)) {
                    return;
                }

                const candidates = [this.$refs.primaryFinish, this.$refs.primaryNext];

                for (const candidate of candidates) {
                    if (isVisible(candidate)) {
                        candidate.focus({ preventScroll: true });
                        return;
                    }
                }

                dialog?.focus({ preventScroll: true });
            });
        },

        animateStep() {
            const panel = this.$refs.stepPanel;
            if (!panel) {
                return;
            }

            // Ulangi animasi halus tanpa mengubah tinggi layout.
            panel.classList.remove('sapa-step-enter');
            void panel.offsetWidth;
            panel.classList.add('sapa-step-enter');
        },

        goToStep1() {
            this.goToStep(1);
        },

        goToStep2() {
            this.goToStep(2);
        },

        goToStep3() {
            this.goToStep(3);
        },

        goToStep4() {
            this.goToStep(4);
        },

        goToStep5() {
            this.goToStep(5);
        },

        goToStep6() {
            this.goToStep(6);
        },

        goToStep7() {
            this.goToStep(7);
        },

        goToStep8() {
            this.goToStep(8);
        },

        skip() {
            this.closeGuide();
            this.markCompleted();
        },

        finish() {
            this.closeGuide();
            this.markCompleted();
        },

        closeGuide() {
            this.open = false;

            if (this.lastFocused instanceof HTMLElement && this.lastFocused.isConnected) {
                this.lastFocused.focus({ preventScroll: true });
            } else {
                this.lastFocused = null;
            }
        },

        handleEscape() {
            if (this.open) {
                this.skip();
            }
        },

        markCompleted() {
            writeLocalCompletion(this.storageKey);

            if (!this.isAuthenticated || !this.completeUrl || this.persisted) {
                this.persisted = true;
                return;
            }

            this.persisted = true;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            window.fetch(this.completeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ completed: true }),
            }).catch(() => {
                // Fail-safe: localStorage sudah menandai selesai agar tidak mengganggu pengguna.
            });
        },

        get isStep1() {
            return this.step === 1;
        },

        get isStep2() {
            return this.step === 2;
        },

        get isStep3() {
            return this.step === 3;
        },

        get isStep4() {
            return this.step === 4;
        },

        get isStep5() {
            return this.step === 5;
        },

        get isStep6() {
            return this.step === 6;
        },

        get isStep7() {
            return this.step === 7;
        },

        get isStep8() {
            return this.step === 8;
        },

        get hasPrev() {
            return this.step > 1;
        },

        get hasNext() {
            return this.step < TOTAL_STEPS;
        },

        get isLastStep() {
            return this.step === TOTAL_STEPS;
        },

        get stepCounterText() {
            return `Langkah ${this.step} dari ${TOTAL_STEPS}`;
        },

        get progressWidthClass() {
            switch (this.step) {
                case 1:
                    return 'w-[12.5%]';
                case 2:
                    return 'w-1/4';
                case 3:
                    return 'w-[37.5%]';
                case 4:
                    return 'w-1/2';
                case 5:
                    return 'w-[62.5%]';
                case 6:
                    return 'w-3/4';
                case 7:
                    return 'w-[87.5%]';
                default:
                    return 'w-full';
            }
        },

        dotClassFor(target) {
            if (this.step === target) {
                return 'w-7 bg-[#7138d3] dark:bg-purple-400';
            }
            if (this.step > target) {
                return 'w-2.5 bg-purple-400/80 dark:bg-purple-500/70';
            }
            return 'w-2.5 bg-purple-200 dark:bg-slate-700';
        },

        get dot1Class() {
            return this.dotClassFor(1);
        },

        get dot2Class() {
            return this.dotClassFor(2);
        },

        get dot3Class() {
            return this.dotClassFor(3);
        },

        get dot4Class() {
            return this.dotClassFor(4);
        },

        get dot5Class() {
            return this.dotClassFor(5);
        },

        get dot6Class() {
            return this.dotClassFor(6);
        },

        get dot7Class() {
            return this.dotClassFor(7);
        },

        get dot8Class() {
            return this.dotClassFor(8);
        },
    };
}
