/**
 * Komponen Alpine.js CSP untuk lonceng notifikasi kendala realtime Pengelola Sistem.
 *
 * Berlangganan ke channel privat Laravel Reverb `admin.alerts` (khusus role system_admin).
 * Apabila Reverb sedang tidak aktif, komponen tetap bekerja normal dengan data awal
 * dari database tanpa error JavaScript.
 */
export function adminAlertsBell(initialAlerts = null, initialUnread = null) {
    return {
        open: false,
        alerts: Array.isArray(initialAlerts) ? initialAlerts : [],
        unreadCount: initialUnread !== null && Number.isFinite(Number(initialUnread)) ? Number(initialUnread) : 0,
        realtimeConnected: false,
        toast: null,
        toastTimer: null,

        init() {
            if (initialAlerts === null && this.$el?.dataset?.initialAlerts) {
                try {
                    const parsed = JSON.parse(this.$el.dataset.initialAlerts);
                    if (Array.isArray(parsed)) {
                        this.alerts = parsed;
                    }
                } catch {
                    this.alerts = [];
                }
            }

            if (initialUnread === null && this.$el?.dataset?.initialUnread !== undefined) {
                const parsedUnread = Number(this.$el.dataset.initialUnread);
                this.unreadCount = Number.isFinite(parsedUnread) ? parsedUnread : 0;
            }

            if (!window.Echo || typeof window.Echo.private !== 'function') {
                return;
            }

            try {
                const pusherConnection = window.Echo.connector?.pusher?.connection;
                if (pusherConnection && typeof pusherConnection.bind === 'function') {
                    this.realtimeConnected = pusherConnection.state === 'connected';
                    pusherConnection.bind('state_change', (states) => {
                        this.realtimeConnected = states?.current === 'connected';
                    });
                }

                window.Echo.private('admin.alerts').listen('.system.alert', (payload) => {
                    this.handleIncoming(payload);
                });
            } catch {
                // Abaikan secara aman jika koneksi WebSocket/Reverb tidak tersedia.
                this.realtimeConnected = false;
            }
        },

        toggleOpen() {
            this.open = !this.open;
            window.dispatchEvent(new CustomEvent('close-admin-profile'));
        },

        close() {
            this.open = false;
        },

        handleIncoming(payload) {
            if (!payload || !payload.alert) {
                return;
            }

            const incoming = payload.alert;

            if (Number.isInteger(payload.unread_count)) {
                this.unreadCount = payload.unread_count;
            } else {
                this.unreadCount += 1;
            }

            const filtered = this.alerts.filter((item) => item.id !== incoming.id);
            this.alerts = [incoming, ...filtered].slice(0, 8);

            window.dispatchEvent(new CustomEvent('admin-alerts-updated', {
                detail: { unreadCount: this.unreadCount, alert: incoming },
            }));

            this.showToast(incoming);
        },

        showToast(alert) {
            this.toast = alert;
            if (this.toastTimer) {
                clearTimeout(this.toastTimer);
            }
            this.toastTimer = setTimeout(() => {
                this.toast = null;
            }, 9000);
        },

        dismissToast() {
            this.toast = null;
            if (this.toastTimer) {
                clearTimeout(this.toastTimer);
                this.toastTimer = null;
            }
        },

        get openExpanded() {
            return this.open ? 'true' : 'false';
        },

        get hasUnread() {
            return this.unreadCount > 0;
        },

        get badgeText() {
            return this.unreadCount > 99 ? '99+' : String(this.unreadCount);
        },

        get statusPillClass() {
            return this.realtimeConnected
                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                : 'bg-slate-100 text-slate-600 dark:bg-[#27273A] dark:text-slate-300';
        },

        get statusDotClass() {
            return this.realtimeConnected ? 'bg-emerald-500' : 'bg-slate-400';
        },

        get statusText() {
            return this.realtimeConnected ? 'Realtime aktif' : 'Mode database';
        },

        get isEmpty() {
            return this.alerts.length === 0;
        },

        get hasToast() {
            return this.toast !== null;
        },

        get toastDotClass() {
            return this.severityDotClass(this.toast?.severity);
        },

        get toastBadgeClass() {
            return this.severityBadgeClass(this.toast?.severity);
        },

        get toastSubtitle() {
            if (!this.toast) {
                return '';
            }
            return `${this.toast.feature_name ?? ''} · ${this.toast.affected_role ?? ''}`;
        },

        itemRowClass(item) {
            return !item?.is_read ? 'bg-purple-50/40 dark:bg-purple-950/20' : '';
        },

        itemSubtitle(item) {
            return `${item?.feature_name ?? ''} · ${item?.affected_role ?? ''}`;
        },

        hasMultipleOccurrences(item) {
            return Number(item?.occurrence_count ?? 0) > 1;
        },

        itemOccurrenceText(item) {
            return `${item?.occurrence_count ?? 1}x`;
        },

        severityBadgeClass(severity) {
            switch (severity) {
                case 'critical':
                    return 'bg-rose-100 text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/70 dark:text-rose-200 dark:ring-rose-800/60';
                case 'high':
                    return 'bg-orange-100 text-orange-800 ring-1 ring-orange-200 dark:bg-orange-950/70 dark:text-orange-200 dark:ring-orange-800/60';
                case 'medium':
                    return 'bg-amber-100 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/70 dark:text-amber-200 dark:ring-amber-800/60';
                default:
                    return 'bg-slate-100 text-slate-700 ring-1 ring-slate-200 dark:bg-[#27273A] dark:text-slate-200 dark:ring-slate-700';
            }
        },

        severityDotClass(severity) {
            switch (severity) {
                case 'critical':
                    return 'bg-rose-600';
                case 'high':
                    return 'bg-orange-500';
                case 'medium':
                    return 'bg-amber-500';
                default:
                    return 'bg-slate-400';
            }
        },
    };
}
