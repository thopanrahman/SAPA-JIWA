/**
 * Komponen Alpine.js CSP untuk layout utama (Pengelola Sistem, Guru BK, Siswa, dan Publik).
 * Seluruh akses localStorage, window, dan document dipindahkan ke modul eksternal agar
 * kompatibel penuh dengan @alpinejs/csp tanpa 'unsafe-eval'.
 */

function readThemePreference() {
    try {
        const saved = window.localStorage.getItem('theme');
        if (saved === 'dark') {
            return true;
        }
        if (saved === 'light') {
            return false;
        }
        return Boolean(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    } catch {
        return false;
    }
}

function persistThemePreference(isDark) {
    try {
        window.localStorage.setItem('theme', isDark ? 'dark' : 'light');
    } catch {
        // Abaikan jika storage dibatasi kebijakan privasi browser.
    }
    document.documentElement.classList.toggle('dark', isDark);
}

function readSidebarPreference(storageKey) {
    try {
        return window.localStorage.getItem(storageKey) !== 'false';
    } catch {
        return true;
    }
}

function persistSidebarPreference(storageKey, isOpen) {
    try {
        window.localStorage.setItem(storageKey, isOpen ? 'true' : 'false');
    } catch {
        // Abaikan jika storage dibatasi.
    }
}

export function appShell() {
    return {
        darkMode: false,
        sidebarOpen: false,
        adminSidebarOpen: true,
        adminMobileSidebarOpen: false,
        adminProfileOpen: false,

        init() {
            this.darkMode = readThemePreference();
            this.adminSidebarOpen = readSidebarPreference('admin_sidebar_open');
            document.documentElement.classList.toggle('dark', this.darkMode);
        },

        toggleTheme() {
            this.darkMode = !this.darkMode;
            persistThemePreference(this.darkMode);
        },

        toggleAdminSidebar() {
            if (window.innerWidth >= 1024) {
                this.adminSidebarOpen = !this.adminSidebarOpen;
                persistSidebarPreference('admin_sidebar_open', this.adminSidebarOpen);
            } else {
                this.adminMobileSidebarOpen = !this.adminMobileSidebarOpen;
            }
        },

        closeAdminSidebar() {
            if (window.innerWidth >= 1024) {
                this.adminSidebarOpen = false;
                persistSidebarPreference('admin_sidebar_open', false);
            } else {
                this.adminMobileSidebarOpen = false;
            }
        },

        closeAdminMobileSidebar() {
            this.adminMobileSidebarOpen = false;
        },

        toggleAdminProfile() {
            this.adminProfileOpen = !this.adminProfileOpen;
        },

        closeAdminProfile() {
            this.adminProfileOpen = false;
        },

        openMobileNav() {
            this.sidebarOpen = true;
        },

        closeMobileNav() {
            this.sidebarOpen = false;
        },

        handleEscape() {
            this.adminMobileSidebarOpen = false;
            this.adminProfileOpen = false;
            this.sidebarOpen = false;
        },

        get adminSidebarToggleTitle() {
            return this.adminSidebarOpen ? 'Tutup navigasi samping' : 'Buka navigasi samping';
        },

        get themeToggleLabel() {
            return this.darkMode ? 'Beralih ke mode terang' : 'Beralih ke mode gelap';
        },

        get adminProfileExpanded() {
            return this.adminProfileOpen ? 'true' : 'false';
        },

        get adminProfileArrowClass() {
            return this.adminProfileOpen ? 'rotate-180' : '';
        },

        get adminAsideClass() {
            return {
                'translate-x-0 w-[272px]': this.adminMobileSidebarOpen,
                '-translate-x-full lg:translate-x-0': !this.adminMobileSidebarOpen,
                'lg:w-[272px] lg:opacity-100': this.adminSidebarOpen,
                'lg:w-0 lg:border-r-0 lg:opacity-0 lg:-translate-x-full': !this.adminSidebarOpen,
                'w-[272px]': this.adminMobileSidebarOpen || this.adminSidebarOpen,
            };
        },
    };
}

export function adminAlertNavBadge() {
    return {
        count: 0,

        init() {
            const raw = Number(this.$el.dataset.initialCount ?? 0);
            this.count = Number.isFinite(raw) ? raw : 0;
        },

        handleUpdate(event) {
            const next = Number(event?.detail?.unreadCount ?? 0);
            if (Number.isFinite(next)) {
                this.count = next;
            }
        },

        get hasUnread() {
            return this.count > 0;
        },

        get badgeText() {
            return this.count > 99 ? '99+' : String(this.count);
        },
    };
}

export function bkShell() {
    return {
        darkMode: false,
        sidebarOpen: true,
        mobileSidebarOpen: false,
        profileDropdownOpen: false,
        notifOpen: false,
        openPasswordModal: false,
        openPhotoModal: false,

        init() {
            this.darkMode = readThemePreference();
            this.sidebarOpen = readSidebarPreference('bk_sidebar_open');
            document.documentElement.classList.toggle('dark', this.darkMode);
        },

        toggleTheme() {
            this.darkMode = !this.darkMode;
            persistThemePreference(this.darkMode);
        },

        toggleSidebar() {
            if (window.innerWidth >= 1024) {
                this.sidebarOpen = !this.sidebarOpen;
                persistSidebarPreference('bk_sidebar_open', this.sidebarOpen);
            } else {
                this.mobileSidebarOpen = !this.mobileSidebarOpen;
            }
        },

        closeSidebar() {
            if (window.innerWidth >= 1024) {
                this.sidebarOpen = false;
                persistSidebarPreference('bk_sidebar_open', false);
            } else {
                this.mobileSidebarOpen = false;
            }
        },

        closeMobileSidebar() {
            this.mobileSidebarOpen = false;
        },

        toggleProfileDropdown() {
            this.profileDropdownOpen = !this.profileDropdownOpen;
            this.notifOpen = false;
        },

        closeProfileDropdown() {
            this.profileDropdownOpen = false;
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

        get rootClass() {
            return { dark: this.darkMode };
        },

        get sidebarTitle() {
            return this.sidebarOpen ? 'Tutup sidebar' : 'Buka sidebar';
        },

        get asideClass() {
            return {
                'translate-x-0 w-[272px] p-5': this.mobileSidebarOpen,
                '-translate-x-full lg:translate-x-0': !this.mobileSidebarOpen,
                'lg:w-[272px] lg:p-5 lg:opacity-100': this.sidebarOpen,
                'lg:w-0 lg:p-0 lg:opacity-0 lg:overflow-hidden lg:-translate-x-full': !this.sidebarOpen,
                'w-[272px] p-5': this.mobileSidebarOpen || this.sidebarOpen,
            };
        },
    };
}

export function studentShell() {
    return {
        darkMode: false,
        sidebarOpen: true,
        mobileSidebarOpen: false,
        profileDropdownOpen: false,

        init() {
            this.darkMode = readThemePreference();
            this.sidebarOpen = readSidebarPreference('sidebarOpen');
            document.documentElement.classList.toggle('dark', this.darkMode);
        },

        toggleTheme() {
            this.darkMode = !this.darkMode;
            persistThemePreference(this.darkMode);
        },

        toggleSidebar() {
            if (window.innerWidth >= 1024) {
                this.sidebarOpen = !this.sidebarOpen;
                persistSidebarPreference('sidebarOpen', this.sidebarOpen);
            } else {
                this.mobileSidebarOpen = !this.mobileSidebarOpen;
            }
        },

        closeSidebar() {
            if (window.innerWidth >= 1024) {
                this.sidebarOpen = false;
                persistSidebarPreference('sidebarOpen', false);
            } else {
                this.mobileSidebarOpen = false;
            }
        },

        closeMobileSidebar() {
            this.mobileSidebarOpen = false;
        },

        toggleProfileDropdown() {
            this.profileDropdownOpen = !this.profileDropdownOpen;
        },

        closeProfileDropdown() {
            this.profileDropdownOpen = false;
        },

        get rootClass() {
            return { dark: this.darkMode };
        },

        get sidebarTitle() {
            return this.sidebarOpen ? 'Tutup sidebar' : 'Buka sidebar';
        },

        get profileExpanded() {
            return this.profileDropdownOpen ? 'true' : 'false';
        },

        get profileArrowClass() {
            return this.profileDropdownOpen ? 'rotate-180' : '';
        },

        get asideClass() {
            return {
                'translate-x-0 w-72 p-6': this.mobileSidebarOpen,
                '-translate-x-full lg:translate-x-0': !this.mobileSidebarOpen,
                'lg:w-72 lg:p-6 lg:opacity-100': this.sidebarOpen,
                'lg:w-0 lg:p-0 lg:opacity-0 lg:overflow-hidden lg:-translate-x-full': !this.sidebarOpen,
                'w-72 p-6': this.mobileSidebarOpen || this.sidebarOpen,
            };
        },
    };
}

export function publicShell() {
    return {
        darkMode: false,

        init() {
            this.darkMode = readThemePreference();
            document.documentElement.classList.toggle('dark', this.darkMode);
        },

        toggleTheme() {
            this.darkMode = !this.darkMode;
            persistThemePreference(this.darkMode);
        },

        get themeTitle() {
            return this.darkMode ? 'Beralih ke mode terang' : 'Beralih ke mode gelap';
        },
    };
}
