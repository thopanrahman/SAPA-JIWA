/**
 * Komponen Alpine.js CSP untuk Interactive Onboarding SAPA JIWA V2.
 * Mendukung persistensi server (untuk pengguna login) dan localStorage,
 * tanpa ekspresi inline agar kompatibel penuh dengan @alpinejs/csp.
 */

const TOTAL_STEPS = 5;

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
            }
        },

        openGuide() {
            this.step = 1;
            this.open = true;
        },

        next() {
            if (this.step < TOTAL_STEPS) {
                this.step += 1;
            }
        },

        prev() {
            if (this.step > 1) {
                this.step -= 1;
            }
        },

        goToStep1() {
            this.step = 1;
        },

        goToStep2() {
            this.step = 2;
        },

        goToStep3() {
            this.step = 3;
        },

        goToStep4() {
            this.step = 4;
        },

        goToStep5() {
            this.step = 5;
        },

        skip() {
            this.open = false;
            this.markCompleted();
        },

        finish() {
            this.open = false;
            this.markCompleted();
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
                    return 'w-1/5';
                case 2:
                    return 'w-2/5';
                case 3:
                    return 'w-3/5';
                case 4:
                    return 'w-4/5';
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
    };
}
