export default function pageLoader() {
    return {
        loading: false,
        mode: 'navigate',
        message: 'Memuat halaman...',
        _safetyTimer: null,

        init() {
            window.addEventListener('click', (event) => this.handleLinkClick(event));
            window.addEventListener('submit', (event) => this.handleFormSubmit(event));
            window.addEventListener('pageshow', () => this.stop());
            window.addEventListener('popstate', () => this.stop());
        },

        start(message = 'Memuat halaman...', mode = 'navigate') {
            this.message = message;
            this.mode = mode;
            this.loading = true;

            if (this._safetyTimer) {
                clearTimeout(this._safetyTimer);
            }

            this._safetyTimer = setTimeout(() => {
                this.stop();
            }, 15000);
        },

        stop() {
            this.loading = false;
            if (this._safetyTimer) {
                clearTimeout(this._safetyTimer);
                this._safetyTimer = null;
            }
        },

        handleLinkClick(event) {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (! link) {
                return;
            }

            if (
                link.hasAttribute('download') ||
                link.hasAttribute('data-no-loader') ||
                link.hasAttribute('data-export-link') ||
                (link.target && link.target !== '_self')
            ) {
                return;
            }

            const rawHref = (link.getAttribute('href') || '').trim();
            if (
                rawHref === '' ||
                rawHref.startsWith('#') ||
                rawHref.startsWith('mailto:') ||
                rawHref.startsWith('tel:') ||
                rawHref.startsWith('javascript:')
            ) {
                return;
            }

            let targetUrl;
            try {
                targetUrl = new URL(link.href, window.location.origin);
            } catch (e) {
                return;
            }

            if (
                targetUrl.origin !== window.location.origin ||
                targetUrl.href === window.location.href ||
                targetUrl.pathname.endsWith('/export')
            ) {
                return;
            }

            this.start('Memuat halaman...', 'navigate');
        },

        handleFormSubmit(event) {
            if (event.defaultPrevented) {
                return;
            }

            const form = event.target;
            if (! (form instanceof HTMLFormElement)) {
                return;
            }

            if (
                form.hasAttribute('data-no-loader') ||
                (form.target && form.target !== '_self')
            ) {
                return;
            }

            const methodOverride = form.querySelector('input[name="_method"]')?.value?.toUpperCase() || '';
            const action = (form.getAttribute('action') || '').toLowerCase();

            if (methodOverride === 'DELETE' || action.includes('bulk-destroy') || action.includes('/force')) {
                this.start('Menghapus data...', 'delete');
                return;
            }

            if (methodOverride === 'PUT' || methodOverride === 'PATCH') {
                this.start('Memperbarui data...', 'edit');
                return;
            }

            if (action.includes('restore')) {
                this.start('Memulihkan data...', 'create');
                return;
            }

            if (action.includes('logout')) {
                this.start('Keluar dari sesi...', 'navigate');
                return;
            }

            if ((form.method || 'get').toLowerCase() === 'get') {
                this.start('Memuat data...', 'navigate');
                return;
            }

            this.start('Menyimpan data...', 'create');
        },
    };
}
