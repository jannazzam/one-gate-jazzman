export default function sidebarLayout({ storageKey = 'workspace_sidebar_open' } = {}) {
    return {
        mobileOpen: false,
        desktopOpen: true,
        storageKey,

        init() {
            try {
                const saved = localStorage.getItem(this.storageKey);
                if (saved !== null) {
                    this.desktopOpen = saved === 'true';
                }
            } catch (e) {
                // Ignore storage access errors
            }
        },

        isDesktop() {
            return window.innerWidth >= 1024;
        },

        get isOpen() {
            return this.isDesktop() ? this.desktopOpen : this.mobileOpen;
        },

        toggle() {
            if (this.isDesktop()) {
                this.desktopOpen = ! this.desktopOpen;
                this.persist();
            } else {
                this.mobileOpen = ! this.mobileOpen;
            }
        },

        close() {
            if (this.isDesktop()) {
                this.desktopOpen = false;
                this.persist();
            } else {
                this.mobileOpen = false;
            }
        },

        closeMobile() {
            this.mobileOpen = false;
        },

        persist() {
            try {
                localStorage.setItem(this.storageKey, String(this.desktopOpen));
            } catch (e) {
                // Ignore storage access errors
            }
        },
    };
}
