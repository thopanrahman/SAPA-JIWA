/**
 * Komponen Alpine.js CSP untuk halaman Guru BK (dashboard live stats, laporan, daftar siswa, filter, motivasi).
 */

function parseJsonDataset(raw, fallback) {
    if (!raw) {
        return fallback;
    }
    try {
        return JSON.parse(raw);
    } catch {
        return fallback;
    }
}

function sumValues(record) {
    return Object.values(record || {}).reduce((acc, value) => acc + Number(value || 0), 0);
}

function calcPercent(count, total) {
    const clamped = Math.round((Number(count || 0) / Math.max(1, total)) * 100);
    return Math.max(0, Math.min(100, clamped));
}

export function counselorDashboardStats() {
    return {
        stats: {
            totalStudents: 0,
            activeAssignments: 0,
            unreadMessages: 0,
            urgentTotal: 0,
            categoryCounts: {},
            feelingCounts: {},
        },
        pollUrl: '',
        timerId: null,

        init() {
            this.stats = parseJsonDataset(this.$el.dataset.initialStats, this.stats);
            this.pollUrl = this.$el.dataset.pollUrl || window.location.href;
            this.timerId = window.setInterval(() => this.refreshStats(), 10000);
        },

        destroy() {
            if (this.timerId) {
                window.clearInterval(this.timerId);
                this.timerId = null;
            }
        },

        async refreshStats() {
            if (document.visibilityState !== 'visible') {
                return;
            }
            try {
                const res = await fetch(this.pollUrl, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (res.ok) {
                    this.stats = await res.json();
                }
            } catch {
                // Abaikan gangguan polling sementara.
            }
        },

        get noCategoryData() {
            return sumValues(this.stats.categoryCounts) === 0;
        },

        get hasCategoryData() {
            return sumValues(this.stats.categoryCounts) > 0;
        },

        get noFeelingData() {
            return sumValues(this.stats.feelingCounts) === 0;
        },

        get hasFeelingData() {
            return sumValues(this.stats.feelingCounts) > 0;
        },

        categoryCount(key) {
            return Number(this.stats.categoryCounts?.[key] ?? 0);
        },

        feelingCount(key) {
            return Number(this.stats.feelingCounts?.[key] ?? 0);
        },

        // Mengembalikan objek gaya agar Alpine memanggil CSSOM `el.style.setProperty`
        // (100% kompatibel dengan CSP `style-src 'self'` tanpa 'unsafe-inline').
        categoryBarStyle(key) {
            const total = Math.max(1, sumValues(this.stats.categoryCounts));
            return { width: `${calcPercent(this.categoryCount(key), total)}%` };
        },

        feelingBarStyle(key) {
            const total = Math.max(1, sumValues(this.stats.feelingCounts));
            return { width: `${calcPercent(this.feelingCount(key), total)}%` };
        },
    };
}

export function counselorReportStats() {
    return {
        stats: {
            total: 0,
            urgent: 0,
            classCount: 0,
            by_category: {},
            by_feeling: {},
        },
        timerId: null,

        init() {
            this.stats = parseJsonDataset(this.$el.dataset.initialStats, this.stats);
            this.timerId = window.setInterval(() => this.refreshStats(), 10000);
        },

        destroy() {
            if (this.timerId) {
                window.clearInterval(this.timerId);
                this.timerId = null;
            }
        },

        async refreshStats() {
            if (document.visibilityState !== 'visible') {
                return;
            }
            try {
                const res = await fetch(window.location.href, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (res.ok) {
                    this.stats = await res.json();
                }
            } catch {
                // Abaikan gangguan polling sementara.
            }
        },

        categoryCount(key) {
            return Number(this.stats.by_category?.[key] ?? 0);
        },

        feelingCount(key) {
            return Number(this.stats.by_feeling?.[key] ?? 0);
        },

        categoryBarStyle(key) {
            const total = Math.max(1, sumValues(this.stats.by_category));
            return { width: `${calcPercent(this.categoryCount(key), total)}%` };
        },

        feelingBarStyle(key) {
            const total = Math.max(1, sumValues(this.stats.by_feeling));
            return { width: `${calcPercent(this.feelingCount(key), total)}%` };
        },
    };
}

export function counselorStudentStats() {
    return {
        stats: {
            totalStudents: 0,
            activeStudents: 0,
            activatedAccounts: 0,
        },
        timerId: null,

        init() {
            this.stats = parseJsonDataset(this.$el.dataset.initialStats, this.stats);
            this.timerId = window.setInterval(() => this.refreshStats(), 10000);
        },

        destroy() {
            if (this.timerId) {
                window.clearInterval(this.timerId);
                this.timerId = null;
            }
        },

        async refreshStats() {
            if (document.visibilityState !== 'visible') {
                return;
            }
            try {
                const res = await fetch(window.location.href, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (res.ok) {
                    this.stats = await res.json();
                }
            } catch {
                // Abaikan gangguan polling sementara.
            }
        },
    };
}

export function searchableList() {
    return {
        q: '',
        kelas: '',

        matchesName(name) {
            const query = this.q.trim().toLowerCase();
            return query === '' || String(name ?? '').toLowerCase().includes(query);
        },

        matchesRow(name, kelasValue) {
            const nameMatch = this.matchesName(name);
            const kelasMatch = this.kelas === '' || String(kelasValue ?? '') === this.kelas;
            return nameMatch && kelasMatch;
        },

        matchesNameEl(el) {
            return this.matchesName(el?.dataset?.name ?? '');
        },

        matchesEl(el) {
            return this.matchesRow(el?.dataset?.name ?? '', el?.dataset?.kelas ?? '');
        },
    };
}

export function charCounter() {
    return {
        length: 0,

        init() {
            const initial = Number(this.$el.dataset.initialLength ?? 0);
            this.length = Number.isFinite(initial) ? initial : 0;
        },

        updateLength(event) {
            this.length = String(event?.target?.value ?? '').length;
        },
    };
}
