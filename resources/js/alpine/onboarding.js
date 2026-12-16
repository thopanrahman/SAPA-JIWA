/**
 * Komponen Alpine.js CSP untuk Video Animasi Panduan Pengguna SAPA JIWA V2.
 *
 * Berjalan otomatis lintas 9 scene seperti video demonstrasi tanpa audio/MP4:
 * - Kursor virtual bergerak halus dengan efek klik ripple (CSSOM, 100% CSP-safe).
 * - Animasi mengetik formulir login, cerita, dan pesan percakapan menggunakan data dummy.
 * - Kontrol Play/Pause, Replay, Prev/Skip Scene, lompat chapter, progress bar kontinu,
 *   penghitung waktu, dukungan keyboard, dan penghormatan `prefers-reduced-motion`.
 * - Tetap menjaga persistensi `onboarding_completed_at` & localStorage.
 */

const SCENES = [
    {
        id: 1,
        shortLabel: 'Beranda',
        badge: 'Scene 1 · Pengenalan',
        title: 'Mengenal SAPA JIWA',
        description: 'SAPA JIWA adalah ruang aman untuk belajar kesehatan mental dan menyampaikan cerita atau keluhan secara pribadi.',
        durationMs: 5500,
    },
    {
        id: 2,
        shortLabel: 'Masuk',
        badge: 'Scene 2 · Masuk Akun',
        title: 'Masuk ke Akun SAPA JIWA',
        description: 'Klik tombol Masuk di beranda, lalu masukkan email dan kata sandi akunmu untuk membuka dashboard pribadi.',
        durationMs: 6000,
    },
    {
        id: 3,
        shortLabel: 'Dashboard',
        badge: 'Scene 3 · Dashboard',
        title: 'Mengenal Dashboard',
        description: 'Dashboard menampilkan sapaan harian, ringkasan akun, serta menu samping untuk mengakses seluruh fitur utama.',
        durationMs: 6000,
    },
    {
        id: 4,
        shortLabel: 'Edukasi',
        badge: 'Scene 4 · Edukasi',
        title: 'Jelajahi Informasi Edukasi',
        description: 'Buka menu edukasi untuk membaca panduan kesehatan mental, kata penguat, dan tips komunikasi sehat kapan saja.',
        durationMs: 6500,
    },
    {
        id: 5,
        shortLabel: 'Perasaan',
        badge: 'Scene 5 · Kategori Perasaan',
        title: 'Kenali Kategori Perasaan',
        description: 'Pilih perasaan dan kategori topik yang paling menggambarkan kondisimu sebelum mulai menuliskan cerita.',
        durationMs: 6000,
    },
    {
        id: 6,
        shortLabel: 'Ruang Cerita',
        badge: 'Scene 6 · Ruang Cerita',
        title: 'Tulis dan Simpan Ceritamu',
        description: 'Tuliskan ceritamu dengan bahasamu sendiri lalu simpan. Cerita tersimpan rapi di ruang pribadimu.',
        durationMs: 7000,
    },
    {
        id: 7,
        shortLabel: 'Percakapan',
        badge: 'Scene 7 · Percakapan',
        title: 'Lanjutkan lewat Percakapan',
        description: 'Gunakan ruang percakapan pribadimu untuk menulis pesan lanjutan, menyertakan lampiran, dan memantau status pesan.',
        durationMs: 7500,
    },
    {
        id: 8,
        shortLabel: 'Profil & Info',
        badge: 'Scene 8 · Profil & Fitur Lain',
        title: 'Profil, Notifikasi & Pengumuman',
        description: 'Kelola identitas akun di Profil, pantau Notifikasi dan Pengumuman sekolah, serta gunakan Laporkan Kendala bila ada masalah teknis.',
        durationMs: 6500,
    },
    {
        id: 9,
        shortLabel: 'Penutup',
        badge: 'Scene 9 · Siap Mulai',
        title: 'Siap Menjelajahi SAPA JIWA',
        description: 'Kamu bisa membuka ulang panduan animasi ini kapan saja melalui Beranda, Butuh Bantuan, atau menu Panduan Pengguna.',
        durationMs: 5500,
    },
];

const TOTAL_SCENES = SCENES.length;
const TOTAL_DURATION_MS = SCENES.reduce((sum, scene) => sum + scene.durationMs, 0);

const DEMO_EMAIL = 'siswa.contoh@sapajiwa.id';
const DEMO_PASSWORD = '•••••••••••••••';
const DEMO_STORY_TEXT = 'Hari ini aku merasa cemas karena beda pendapat di rumah dan ingin belajar menyampaikannya dengan tenang.';
const DEMO_CHAT_TEXT = 'Aku juga mau melampirkan catatan kecil agar lebih mudah mengingat hal yang ingin kubicarakan.';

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
        // Abaikan jika localStorage dibatasi browser.
    }
}

function prefersReducedMotion() {
    try {
        return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    } catch {
        return false;
    }
}

function formatSeconds(ms) {
    const clamped = Math.max(0, Math.floor(ms / 1000));
    const minutes = Math.floor(clamped / 60);
    const seconds = clamped % 60;
    return `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
}

function typedSlice(fullText, progress, startRatio, endRatio, reducedMotion) {
    if (reducedMotion || progress >= endRatio) {
        return fullText;
    }
    if (progress <= startRatio) {
        return '';
    }
    const ratio = (progress - startRatio) / (endRatio - startRatio);
    const count = Math.max(1, Math.min(fullText.length, Math.round(fullText.length * ratio)));
    return fullText.slice(0, count);
}

function sceneStartMs(sceneNumber) {
    let acc = 0;
    for (let i = 0; i < sceneNumber - 1 && i < SCENES.length; i += 1) {
        acc += SCENES[i].durationMs;
    }
    return acc;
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
        mode: 'modal',          // 'modal' | 'inline'
        open: false,
        skippedInline: false,
        step: 1,
        playing: false,
        ended: false,
        reducedMotion: false,
        sceneElapsedMs: 0,
        tickTimer: null,
        lastTickAt: 0,
        lastClickPhase: '',
        clickTimeout: null,

        // State visual simulasi per scene (100% dummy & terisolasi)
        loginPhase: 'home',         // 'home' | 'form' | 'entering'
        typedEmail: '',
        typedPassword: '',
        dashHighlight: 'hero',      // 'hero' | 'nav-keluhan' | 'nav-chat' | 'cards'
        eduArticleOpen: false,
        selectedFeeling: 'cemas',
        selectedCategory: 'keluarga',
        feelingPicked: false,
        categoryPicked: false,
        typedStory: '',
        storySaved: false,
        chatOpened: false,
        typedChat: '',
        chatAttachReady: false,
        chatSent: false,
        extraTab: 'profil',         // 'profil' | 'notifikasi' | 'pengumuman' | 'kendala'

        // Persistensi onboarding lama
        persisted: false,
        completeUrl: '',
        storageKey: 'sapa_jiwa_onboarding_v2_guest',
        isAuthenticated: false,
        lastFocused: null,

        init() {
            this.mode = this.$el.dataset.mode === 'inline' ? 'inline' : 'modal';
            this.completeUrl = this.$el.dataset.completeUrl || '';
            this.storageKey = this.$el.dataset.storageKey || 'sapa_jiwa_onboarding_v2_guest';
            this.isAuthenticated = this.$el.dataset.authenticated === '1';
            this.reducedMotion = prefersReducedMotion();

            const autoOpen = this.$el.dataset.autoOpen === '1';
            const autoPlayFirstVisit = this.$el.dataset.autoPlay === '1';
            const serverCompleted = this.$el.dataset.completed === '1';
            const localCompleted = readLocalCompletion(this.storageKey);

            this.persisted = serverCompleted || localCompleted;

            if (this.mode === 'inline') {
                this.open = true;
                this.step = 1;
                this.sceneElapsedMs = 0;
                this.syncSceneSimulation();
                this.updateProgressBarDom();

                // Kunjungan pertama di beranda: putar otomatis tanpa suara sekali saja,
                // lalu tandai agar reload berikutnya tidak terus mengulang otomatis.
                if (autoPlayFirstVisit && !localCompleted && !this.reducedMotion) {
                    writeLocalCompletion(this.storageKey);
                    this.persisted = true;
                    this.play();
                } else {
                    this.playing = false;
                }
                return;
            }

            if (autoOpen && !this.persisted) {
                this.startFromBeginning();
            }
        },

        openGuide() {
            this.lastFocused = document.activeElement;
            this.startFromBeginning();
        },

        startFromBeginning() {
            this.open = true;
            this.step = 1;
            this.sceneElapsedMs = 0;
            this.ended = false;
            this.lastClickPhase = '';
            this.syncSceneSimulation();
            this.updateProgressBarDom();
            this.focusDialog();

            if (this.reducedMotion) {
                this.playing = false;
                this.stopTicker();
            } else {
                this.play();
            }
        },

        play() {
            if (!this.open) {
                return;
            }
            if (this.ended) {
                this.step = 1;
                this.sceneElapsedMs = 0;
                this.ended = false;
                this.lastClickPhase = '';
                this.animateStage();
            }
            this.playing = true;
            this.lastTickAt = Date.now();
            this.startTicker();
        },

        pause() {
            this.playing = false;
            this.stopTicker();
        },

        togglePlay() {
            if (this.playing) {
                this.pause();
            } else {
                this.play();
            }
        },

        replay() {
            this.skippedInline = false;
            this.step = 1;
            this.sceneElapsedMs = 0;
            this.ended = false;
            this.lastClickPhase = '';
            this.animateStage();
            this.syncSceneSimulation();
            this.updateProgressBarDom();
            this.play();
        },

        startTicker() {
            this.stopTicker();
            this.tickTimer = window.setInterval(() => {
                if (!this.open || !this.playing) {
                    this.stopTicker();
                    return;
                }

                const now = Date.now();
                const delta = Math.min(250, Math.max(0, now - this.lastTickAt));
                this.lastTickAt = now;

                const currentScene = SCENES[this.step - 1];
                this.sceneElapsedMs += delta;

                if (this.sceneElapsedMs >= currentScene.durationMs) {
                    if (this.step < TOTAL_SCENES) {
                        this.step += 1;
                        this.sceneElapsedMs = 0;
                        this.lastClickPhase = '';
                        this.animateStage();
                    } else {
                        this.sceneElapsedMs = currentScene.durationMs;
                        this.ended = true;
                        this.playing = false;
                        this.stopTicker();
                    }
                }

                this.syncSceneSimulation();
                this.updateProgressBarDom();
            }, 80);
        },

        stopTicker() {
            if (this.tickTimer !== null) {
                window.clearInterval(this.tickTimer);
                this.tickTimer = null;
            }
            if (this.clickTimeout !== null) {
                window.clearTimeout(this.clickTimeout);
                this.clickTimeout = null;
            }
        },

        next() {
            if (this.step < TOTAL_SCENES) {
                this.goToStep(this.step + 1);
            } else {
                this.finish();
            }
        },

        prev() {
            if (this.step > 1) {
                this.goToStep(this.step - 1);
            }
        },

        goToStep(targetStep) {
            const num = Number(targetStep);
            if (!Number.isInteger(num) || num < 1 || num > TOTAL_SCENES) {
                return;
            }
            this.step = num;
            this.sceneElapsedMs = 0;
            this.ended = false;
            this.lastClickPhase = '';
            this.animateStage();
            this.syncSceneSimulation();
            this.updateProgressBarDom();
            if (this.playing) {
                this.lastTickAt = Date.now();
            }
        },

        goToStep1() { this.goToStep(1); },
        goToStep2() { this.goToStep(2); },
        goToStep3() { this.goToStep(3); },
        goToStep4() { this.goToStep(4); },
        goToStep5() { this.goToStep(5); },
        goToStep6() { this.goToStep(6); },
        goToStep7() { this.goToStep(7); },
        goToStep8() { this.goToStep(8); },
        goToStep9() { this.goToStep(9); },

        syncSceneSimulation() {
            const scene = SCENES[this.step - 1];
            const progress = this.reducedMotion
                ? 1
                : Math.min(1, Math.max(0, this.sceneElapsedMs / scene.durationMs));

            let cursorX = 50;
            let cursorY = 50;
            let clickCue = '';

            if (this.step === 1) {
                // Scene 1: Pengenalan Beranda SAPA JIWA
                if (progress < 0.35) {
                    cursorX = 24; cursorY = 26;
                } else if (progress < 0.7) {
                    cursorX = 32; cursorY = 58;
                } else {
                    cursorX = 68; cursorY = 82;
                }
            } else if (this.step === 2) {
                // Scene 2: Klik Masuk -> isi email & password -> masuk dashboard
                if (progress < 0.24) {
                    this.loginPhase = 'home';
                    this.typedEmail = '';
                    this.typedPassword = '';
                    cursorX = 85; cursorY = 14;
                    if (progress >= 0.16) {
                        clickCue = 's2-open-login';
                    }
                } else if (progress < 0.84) {
                    this.loginPhase = 'form';
                    this.typedEmail = typedSlice(DEMO_EMAIL, progress, 0.28, 0.52, this.reducedMotion);
                    this.typedPassword = typedSlice(DEMO_PASSWORD, progress, 0.54, 0.72, this.reducedMotion);
                    if (progress < 0.52) {
                        cursorX = 56; cursorY = 44;
                    } else if (progress < 0.74) {
                        cursorX = 56; cursorY = 62;
                    } else {
                        cursorX = 50; cursorY = 82;
                        clickCue = 's2-submit-login';
                    }
                } else {
                    this.loginPhase = 'entering';
                    this.typedEmail = DEMO_EMAIL;
                    this.typedPassword = DEMO_PASSWORD;
                    cursorX = 50; cursorY = 52;
                }
            } else if (this.step === 3) {
                // Scene 3: Mengenal Dashboard & Sidebar
                if (progress < 0.32) {
                    this.dashHighlight = 'hero';
                    cursorX = 52; cursorY = 38;
                } else if (progress < 0.58) {
                    this.dashHighlight = 'nav-keluhan';
                    cursorX = 14; cursorY = 42;
                } else if (progress < 0.8) {
                    this.dashHighlight = 'nav-chat';
                    cursorX = 14; cursorY = 53;
                } else {
                    this.dashHighlight = 'cards';
                    cursorX = 62; cursorY = 76;
                }
            } else if (this.step === 4) {
                // Scene 4: Informasi Edukasi -> pilih materi -> tampil isi materi
                if (progress < 0.42) {
                    this.eduArticleOpen = false;
                    cursorX = 50; cursorY = 42;
                    if (progress >= 0.30) {
                        clickCue = 's4-open-edu';
                    }
                } else {
                    this.eduArticleOpen = true;
                    cursorX = 58; cursorY = 64;
                }
            } else if (this.step === 5) {
                // Scene 5: Kategori Perasaan -> pilih Cemas -> pilih Keluarga
                this.feelingPicked = this.reducedMotion || progress >= 0.34;
                this.categoryPicked = this.reducedMotion || progress >= 0.70;
                if (progress < 0.45) {
                    cursorX = 63; cursorY = 34;
                    if (progress >= 0.28) {
                        clickCue = 's5-pick-feeling';
                    }
                } else {
                    cursorX = 56; cursorY = 72;
                    if (progress >= 0.64) {
                        clickCue = 's5-pick-category';
                    }
                }
            } else if (this.step === 6) {
                // Scene 6: Ruang Cerita -> mengetik cerita -> klik Simpan -> simulasi berhasil
                this.typedStory = typedSlice(DEMO_STORY_TEXT, progress, 0.14, 0.68, this.reducedMotion);
                this.storySaved = this.reducedMotion || progress >= 0.82;
                if (progress < 0.68) {
                    cursorX = 48; cursorY = 54;
                } else if (progress < 0.84) {
                    cursorX = 78; cursorY = 82;
                    clickCue = 's6-save-story';
                } else {
                    cursorX = 52; cursorY = 32;
                }
            } else if (this.step === 7) {
                // Scene 7: Percakapan -> buka ruang -> ketik pesan -> lampiran -> kirim -> tampil terkirim
                this.chatOpened = this.reducedMotion || progress >= 0.22;
                this.typedChat = typedSlice(DEMO_CHAT_TEXT, progress, 0.26, 0.60, this.reducedMotion);
                this.chatAttachReady = this.reducedMotion || progress >= 0.66;
                this.chatSent = this.reducedMotion || progress >= 0.82;

                if (progress < 0.22) {
                    cursorX = 16; cursorY = 50;
                    if (progress >= 0.14) {
                        clickCue = 's7-open-chat';
                    }
                } else if (progress < 0.60) {
                    cursorX = 46; cursorY = 80;
                } else if (progress < 0.74) {
                    cursorX = 32; cursorY = 88;
                    if (progress >= 0.62) {
                        clickCue = 's7-attach';
                    }
                } else if (progress < 0.84) {
                    cursorX = 84; cursorY = 88;
                    clickCue = 's7-send';
                } else {
                    cursorX = 68; cursorY = 54;
                }
            } else if (this.step === 8) {
                // Scene 8: Profil, Notifikasi, Pengumuman, Laporkan Kendala
                if (progress < 0.28) {
                    this.extraTab = 'profil';
                    cursorX = 24; cursorY = 22;
                } else if (progress < 0.54) {
                    this.extraTab = 'notifikasi';
                    cursorX = 48; cursorY = 22;
                    if (progress >= 0.30 && progress < 0.38) {
                        clickCue = 's8-notif';
                    }
                } else if (progress < 0.78) {
                    this.extraTab = 'pengumuman';
                    cursorX = 70; cursorY = 22;
                    if (progress >= 0.56 && progress < 0.64) {
                        clickCue = 's8-announce';
                    }
                } else {
                    this.extraTab = 'kendala';
                    cursorX = 86; cursorY = 22;
                    if (progress >= 0.80 && progress < 0.88) {
                        clickCue = 's8-issue';
                    }
                }
            } else {
                // Scene 9: Penutup
                cursorX = 50; cursorY = 72;
            }

            this.positionCursor(cursorX, cursorY, clickCue);
        },

        positionCursor(xPercent, yPercent, clickCue) {
            const cursor = this.$refs.demoCursor;
            if (!cursor) {
                return;
            }
            cursor.style.left = `${xPercent}%`;
            cursor.style.top = `${yPercent}%`;

            if (clickCue && clickCue !== this.lastClickPhase && !this.reducedMotion) {
                this.lastClickPhase = clickCue;
                cursor.classList.remove('is-clicking');
                void cursor.offsetWidth;
                cursor.classList.add('is-clicking');
                if (this.clickTimeout !== null) {
                    window.clearTimeout(this.clickTimeout);
                }
                this.clickTimeout = window.setTimeout(() => {
                    cursor.classList.remove('is-clicking');
                }, 420);
            }
        },

        updateProgressBarDom() {
            const fill = this.$refs.progressFill;
            if (!fill) {
                return;
            }
            const totalElapsed = sceneStartMs(this.step) + this.sceneElapsedMs;
            const pct = Math.min(100, Math.max(0, (totalElapsed / TOTAL_DURATION_MS) * 100));
            fill.style.width = `${pct.toFixed(1)}%`;
        },

        animateStage() {
            const stage = this.$refs.stepPanel;
            if (!stage || this.reducedMotion) {
                return;
            }
            stage.classList.remove('sapa-step-enter');
            void stage.offsetWidth;
            stage.classList.add('sapa-step-enter');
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
                    'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])',
                ),
            ).filter((el) => el.offsetParent !== null || el === document.activeElement);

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

        skip() {
            if (this.mode === 'inline') {
                this.pause();
                this.skippedInline = true;
                writeLocalCompletion(this.storageKey);
                this.persisted = true;
                return;
            }
            this.closeGuide();
            this.markCompleted();
        },

        finish() {
            if (this.mode === 'inline') {
                this.pause();
                this.ended = true;
                writeLocalCompletion(this.storageKey);
                this.persisted = true;
                return;
            }
            this.closeGuide();
            this.markCompleted();
        },

        restoreInline() {
            this.skippedInline = false;
            this.replay();
        },

        closeGuide() {
            this.pause();
            this.open = false;

            if (this.lastFocused instanceof HTMLElement && this.lastFocused.isConnected) {
                this.lastFocused.focus({ preventScroll: true });
            } else {
                this.lastFocused = null;
            }
        },

        handleEscape() {
            if (this.mode === 'modal' && this.open) {
                this.skip();
            }
        },

        handleSpaceKey(event) {
            if (this.mode !== 'modal' || !this.open) {
                return;
            }
            const tag = event.target instanceof HTMLElement ? event.target.tagName : '';
            if (tag === 'BUTTON' || tag === 'A' || tag === 'INPUT' || tag === 'TEXTAREA') {
                return;
            }
            event.preventDefault();
            this.togglePlay();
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

        // Scene getters (CSP-safe)
        get isStep1() { return this.step === 1; },
        get isStep2() { return this.step === 2; },
        get isStep3() { return this.step === 3; },
        get isStep4() { return this.step === 4; },
        get isStep5() { return this.step === 5; },
        get isStep6() { return this.step === 6; },
        get isStep7() { return this.step === 7; },
        get isStep8() { return this.step === 8; },
        get isStep9() { return this.step === 9; },

        get hasPrev() { return this.step > 1; },
        get hasNext() { return this.step < TOTAL_SCENES; },
        get isLastStep() { return this.step === TOTAL_SCENES; },
        get isPaused() { return !this.playing; },
        get isInlineActive() { return !this.skippedInline; },
        get showInlinePlayBadge() { return this.mode === 'inline' && !this.playing && !this.skippedInline; },

        get currentSceneBadge() {
            return SCENES[this.step - 1]?.badge || '';
        },

        get currentSceneTitle() {
            return SCENES[this.step - 1]?.title || '';
        },

        get currentSceneDescription() {
            return SCENES[this.step - 1]?.description || '';
        },

        get stepCounterText() {
            return `Scene ${this.step} dari ${TOTAL_SCENES}`;
        },

        get timeLabel() {
            const elapsed = sceneStartMs(this.step) + this.sceneElapsedMs;
            return `${formatSeconds(elapsed)} / ${formatSeconds(TOTAL_DURATION_MS)}`;
        },

        get playPauseLabel() {
            if (this.ended) {
                return 'Putar Ulang';
            }
            return this.playing ? 'Jeda' : 'Putar';
        },

        get storyCounterText() {
            return `${this.typedStory.length}/5000`;
        },

        // Sub-phase getters (CSP-safe)
        get isLoginHome() { return this.loginPhase === 'home'; },
        get isLoginForm() { return this.loginPhase === 'form'; },
        get isLoginEntering() { return this.loginPhase === 'entering'; },
        get isDashHero() { return this.dashHighlight === 'hero'; },
        get isDashKeluhan() { return this.dashHighlight === 'nav-keluhan'; },
        get isDashChat() { return this.dashHighlight === 'nav-chat'; },
        get isDashCards() { return this.dashHighlight === 'cards'; },
        get isEduList() { return !this.eduArticleOpen; },
        get isStoryTyping() { return !this.storySaved; },
        get isChatSidebar() { return !this.chatOpened; },
        get isChatDraftVisible() { return this.chatOpened && !this.chatSent; },
        get isExtraProfil() { return this.extraTab === 'profil'; },
        get isExtraNotifikasi() { return this.extraTab === 'notifikasi'; },
        get isExtraPengumuman() { return this.extraTab === 'pengumuman'; },
        get isExtraKendala() { return this.extraTab === 'kendala'; },
        get showCursor() { return !this.reducedMotion; },

        // CSP-safe class getters (tanpa ternary di template Blade)
        get dashKeluhanClass() {
            return this.dashHighlight === 'nav-keluhan'
                ? 'bg-purple-500/40 text-white ring-1 ring-purple-300'
                : 'text-slate-300';
        },
        get dashChatClass() {
            return this.dashHighlight === 'nav-chat'
                ? 'bg-purple-500/40 text-white ring-1 ring-purple-300'
                : 'text-slate-300';
        },
        get dashHeroClass() {
            return this.dashHighlight === 'hero'
                ? 'border-[#7138d3] ring-2 ring-purple-400/50'
                : 'border-purple-100 dark:border-purple-900/40';
        },
        get dashCardsClass() {
            return this.dashHighlight === 'cards'
                ? 'border-[#7138d3] ring-2 ring-purple-300/60'
                : 'border-purple-100 dark:border-purple-900/50';
        },
        get feelingCemasClass() {
            return this.feelingPicked
                ? 'border-[#7138d3] bg-[#ede5fa] text-[#5B21B6] ring-2 ring-purple-400/60 dark:bg-purple-900/60 dark:text-white'
                : 'border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300';
        },
        get categoryKeluargaClass() {
            return this.categoryPicked
                ? 'bg-amber-200 text-amber-950 ring-2 ring-amber-400 dark:bg-amber-700 dark:text-white'
                : 'bg-amber-50 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300';
        },
        get extraProfilClass() {
            return this.extraTab === 'profil'
                ? 'bg-[#7138d3] text-white'
                : 'bg-white text-slate-600 dark:bg-[#1A1429] dark:text-slate-300';
        },
        get extraNotifClass() {
            return this.extraTab === 'notifikasi'
                ? 'bg-[#7138d3] text-white'
                : 'bg-white text-slate-600 dark:bg-[#1A1429] dark:text-slate-300';
        },
        get extraPengumumanClass() {
            return this.extraTab === 'pengumuman'
                ? 'bg-[#7138d3] text-white'
                : 'bg-white text-slate-600 dark:bg-[#1A1429] dark:text-slate-300';
        },
        get extraKendalaClass() {
            return this.extraTab === 'kendala'
                ? 'bg-[#7138d3] text-white'
                : 'bg-white text-slate-600 dark:bg-[#1A1429] dark:text-slate-300';
        },

        chapterClassFor(target) {
            if (this.step === target) {
                return 'bg-[#7138d3] text-white shadow-xs dark:bg-purple-500';
            }
            if (this.step > target) {
                return 'bg-purple-100 text-[#5B21B6] dark:bg-purple-950/70 dark:text-purple-200';
            }
            return 'bg-slate-100 text-slate-500 hover:bg-purple-50 dark:bg-slate-800/80 dark:text-slate-400 dark:hover:bg-purple-950/40';
        },

        get ch1Class() { return this.chapterClassFor(1); },
        get ch2Class() { return this.chapterClassFor(2); },
        get ch3Class() { return this.chapterClassFor(3); },
        get ch4Class() { return this.chapterClassFor(4); },
        get ch5Class() { return this.chapterClassFor(5); },
        get ch6Class() { return this.chapterClassFor(6); },
        get ch7Class() { return this.chapterClassFor(7); },
        get ch8Class() { return this.chapterClassFor(8); },
        get ch9Class() { return this.chapterClassFor(9); },
    };
}
