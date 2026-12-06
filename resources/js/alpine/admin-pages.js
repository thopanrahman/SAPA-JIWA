/**
 * Komponen Alpine.js CSP untuk seluruh halaman panel Pengelola Sistem.
 */

export function auditLogPage() {
    return {
        selectedLog: null,
        loading: false,

        startFilter() {
            this.loading = true;
        },

        openFromButton(event) {
            const btn = event?.currentTarget instanceof HTMLElement ? event.currentTarget : null;
            if (!btn || !btn.dataset.auditPayload) {
                return;
            }
            try {
                this.selectedLog = JSON.parse(btn.dataset.auditPayload);
            } catch {
                this.selectedLog = null;
            }
        },

        closeDrawer() {
            this.selectedLog = null;
        },

        get hasSelected() {
            return this.selectedLog !== null;
        },

        get filterButtonText() {
            return this.loading ? 'Menyaring...' : 'Saring Audit';
        },

        get logIdLabel() {
            return 'Audit Log #' + (this.selectedLog?.id ?? '');
        },

        get actionLabel() {
            return this.selectedLog?.action_label ?? 'Detail Aktivitas';
        },

        get occurredAt() {
            return this.selectedLog?.occurred_at ?? '';
        },

        get occurredRelative() {
            return this.selectedLog?.occurred_relative ?? '';
        },

        get resultLabel() {
            return this.selectedLog?.result ?? '';
        },

        get resultBadgeClass() {
            return this.selectedLog?.is_failure
                ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
        },

        get actorName() {
            return this.selectedLog?.actor_name ?? '';
        },

        get actorRole() {
            return this.selectedLog?.actor_role ?? '';
        },

        get actorEmail() {
            return this.selectedLog?.actor_email ?? '';
        },

        get hasActorEmail() {
            return Boolean(this.selectedLog?.actor_email);
        },

        get actorUrl() {
            return this.selectedLog?.actor_url ?? '#';
        },

        get hasActorUrl() {
            return Boolean(this.selectedLog?.actor_url);
        },

        get actionCode() {
            return this.selectedLog?.action ?? '';
        },

        get category() {
            return this.selectedLog?.category ?? '';
        },

        get targetTypeLabel() {
            return this.selectedLog?.target_type_label ?? '';
        },

        get hasTargetId() {
            return Boolean(this.selectedLog?.target_id);
        },

        get targetIdLabel() {
            return this.selectedLog?.target_id ? '#' + this.selectedLog.target_id : '';
        },

        get targetUrl() {
            return this.selectedLog?.target_url ?? '#';
        },

        get hasTargetUrl() {
            return Boolean(this.selectedLog?.target_url);
        },

        get ipAddressLabel() {
            return this.selectedLog?.ip_address || 'Tidak tersedia (CLI / internal)';
        },

        get userAgentLabel() {
            return this.selectedLog?.user_agent || 'Tidak tercatat';
        },

        get diffs() {
            return Array.isArray(this.selectedLog?.diffs) ? this.selectedLog.diffs : [];
        },

        get hasDiffs() {
            return this.diffs.length > 0;
        },

        get hasMetadata() {
            return Boolean(this.selectedLog?.metadata);
        },

        get noMetadata() {
            return !this.selectedLog?.metadata;
        },

        get formattedMetadata() {
            if (!this.selectedLog?.metadata) {
                return '';
            }
            try {
                return JSON.stringify(this.selectedLog.metadata, null, 2);
            } catch {
                return '';
            }
        },
    };
}

export function adminBackupPage() {
    return {
        runningBackup: false,
        runningRestore: false,
        isLocked: false,
        hasNoBackups: false,

        init() {
            this.isLocked = this.$el.dataset.isLocked === '1';
            this.hasNoBackups = this.$el.dataset.noBackups === '1';
        },

        startBackup() {
            this.runningBackup = true;
        },

        startRestore() {
            this.runningRestore = true;
        },

        get backupDisabled() {
            return this.runningBackup || this.isLocked;
        },

        get backupButtonText() {
            return this.runningBackup ? 'Menjalankan Backup...' : 'Mulai Backup Sekarang';
        },

        get restoreDisabled() {
            return this.runningRestore || this.hasNoBackups;
        },

        get restoreButtonText() {
            return this.runningRestore ? 'Memverifikasi & Memproses...' : 'Verifikasi & Ajukan Restore';
        },
    };
}

export function adminClassEditForm() {
    return {
        wasActive: false,
        isActive: false,
        submitting: false,

        init() {
            this.wasActive = this.$el.dataset.wasActive === '1';
            this.isActive = this.$el.dataset.initialActive === '1';
        },

        startSubmit() {
            this.submitting = true;
        },

        get showDeactivateWarning() {
            return this.wasActive && !this.isActive;
        },

        get buttonLabel() {
            return this.submitting ? 'Menyimpan...' : 'Simpan Perubahan';
        },
    };
}

export function adminRosterEditForm() {
    return {
        initialStatus: 'active',
        selectedStatus: 'active',
        hasLinkedUser: false,
        submitting: false,

        init() {
            this.initialStatus = this.$el.dataset.initialStatus ?? 'active';
            this.selectedStatus = this.$el.dataset.selectedStatus ?? this.initialStatus;
            this.hasLinkedUser = this.$el.dataset.hasLinkedUser === '1';
        },

        startSubmit() {
            this.submitting = true;
        },

        get showAccountImpactWarning() {
            return this.hasLinkedUser && this.selectedStatus !== 'active' && this.selectedStatus !== this.initialStatus;
        },

        get buttonLabel() {
            return this.submitting ? 'Menyimpan...' : 'Simpan Perubahan';
        },
    };
}

export function adminRosterImportForm() {
    return {
        fileName: '',
        submitting: false,

        handleFileChange(event) {
            const files = event?.target?.files;
            this.fileName = files && files[0] ? files[0].name : '';
        },

        startSubmit() {
            this.submitting = true;
        },

        get hasFile() {
            return this.fileName !== '';
        },

        get fileLabel() {
            return 'Berkas dipilih: ' + this.fileName;
        },

        get buttonLabel() {
            return this.submitting ? 'Memeriksa Berkas...' : 'Periksa & Pratinjau';
        },
    };
}

export function adminRosterPreviewPage() {
    return {
        confirmApply: false,
        submitting: false,

        openConfirm() {
            this.confirmApply = true;
        },

        closeConfirm() {
            this.confirmApply = false;
        },

        startSubmit() {
            this.submitting = true;
        },

        get buttonLabel() {
            return this.submitting ? 'Memproses...' : 'Ya, Terapkan Impor';
        },
    };
}

export function adminUserCreateForm() {
    return {
        showPwd: false,
        pwd: '',
        submitting: false,
        minLength: 15,

        init() {
            const min = Number(this.$el.dataset.minLength ?? 15);
            if (Number.isFinite(min) && min > 0) {
                this.minLength = min;
            }
        },

        togglePwd() {
            this.showPwd = !this.showPwd;
        },

        startSubmit() {
            this.submitting = true;
        },

        get pwdInputType() {
            return this.showPwd ? 'text' : 'password';
        },

        get togglePwdLabel() {
            return this.showPwd ? 'Sembunyikan' : 'Tampilkan';
        },

        get hasPwd() {
            return this.pwd.length > 0;
        },

        get pwdCountLabel() {
            return '(' + this.pwd.length + ' karakter)';
        },

        get pwdHintClass() {
            return this.pwd.length >= this.minLength
                ? 'text-emerald-700 dark:text-emerald-400'
                : 'text-slate-500 dark:text-slate-400';
        },

        get buttonLabel() {
            return this.submitting ? 'Menyimpan...' : 'Simpan Akun Guru BK';
        },
    };
}

export function adminUserDetailPage() {
    return {
        confirmToggle: false,
        activeTab: 'target',

        openConfirm() {
            this.confirmToggle = true;
        },

        closeConfirm() {
            this.confirmToggle = false;
        },

        selectTargetTab() {
            this.activeTab = 'target';
        },

        selectActorTab() {
            this.activeTab = 'actor';
        },

        get isTargetTab() {
            return this.activeTab === 'target';
        },

        get isActorTab() {
            return this.activeTab === 'actor';
        },

        get targetTabSelected() {
            return this.activeTab === 'target' ? 'true' : 'false';
        },

        get actorTabSelected() {
            return this.activeTab === 'actor' ? 'true' : 'false';
        },

        get targetTabClass() {
            return this.activeTab === 'target'
                ? 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200'
                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-[#27273A]';
        },

        get actorTabClass() {
            return this.activeTab === 'actor'
                ? 'bg-[#EDE5FA] text-[#5B21B6] dark:bg-purple-950/60 dark:text-purple-200'
                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-[#27273A]';
        },
    };
}
