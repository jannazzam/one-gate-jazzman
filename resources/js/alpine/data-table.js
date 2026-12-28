export default function dataTable({
    columns = {},
    defaultVisible = [],
    storageKey = null,
    allIds = [],
} = {}) {
    return {
        columns,
        defaultVisible,
        storageKey,
        allIds,
        visibleColumns: [...defaultVisible],
        selected: [],
        pickerOpen: false,
        searching: false,
        _abortController: null,

        init() {
            if (! this.storageKey) {
                return;
            }

            try {
                const saved = localStorage.getItem(this.storageKey);
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (Array.isArray(parsed)) {
                        const validKeys = Object.keys(this.columns);
                        const filtered = parsed.filter((key) => validKeys.includes(key));
                        if (filtered.length > 0) {
                            this.visibleColumns = filtered;
                        }
                    }
                }
            } catch (e) {
                // Ignore storage access errors
            }
        },

        get allSelected() {
            return this.allIds.length > 0 && this.selected.length === this.allIds.length;
        },

        toggleAll() {
            this.selected = this.allSelected ? [] : [...this.allIds];
        },

        isColumnVisible(key) {
            if (Object.keys(this.columns).length === 0) {
                return true;
            }

            return this.visibleColumns.includes(key);
        },

        toggleColumn(key) {
            if (this.isColumnVisible(key)) {
                if (this.visibleColumns.length <= 1) {
                    return;
                }
                this.visibleColumns = this.visibleColumns.filter((k) => k !== key);
            } else {
                this.visibleColumns = [...this.visibleColumns, key];
            }

            this.persistColumns();
        },

        resetColumns() {
            this.visibleColumns = [...this.defaultVisible];
            this.persistColumns();
        },

        persistColumns() {
            if (! this.storageKey) {
                return;
            }

            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.visibleColumns));
            } catch (e) {
                // Ignore storage access errors
            }
        },

        submitFilter(form) {
            if (! form) {
                return;
            }

            const targetUrl = new URL(form.action || window.location.href, window.location.origin);
            targetUrl.search = '';

            const formData = new FormData(form);
            for (const [key, value] of formData.entries()) {
                const str = String(value).trim();
                if (str !== '' && key !== 'page') {
                    targetUrl.searchParams.append(key, String(value));
                }
            }

            this.fetchResults(targetUrl.toString());
        },

        async fetchResults(targetUrl) {
            if (this._abortController) {
                this._abortController.abort();
            }

            const controller = new AbortController();
            this._abortController = controller;
            this.searching = true;

            try {
                const response = await fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Table-Partial': '1',
                        Accept: 'application/json, text/html',
                    },
                    signal: controller.signal,
                });

                if (! response.ok) {
                    window.location.assign(targetUrl);
                    return;
                }

                const contentType = response.headers.get('content-type') || '';
                const currentResults = this.$refs.results;
                const currentChips = this.$refs.chips;

                if (! currentResults) {
                    window.location.assign(targetUrl);
                    return;
                }

                if (contentType.includes('application/json')) {
                    const payload = await response.json();
                    currentResults.innerHTML = payload.resultsHtml ?? '';
                    this.selected = [];
                    this.allIds = Array.isArray(payload.rowIds) ? payload.rowIds : [];

                    if (currentChips) {
                        const chipsHtml = String(payload.chipsHtml ?? '');
                        currentChips.innerHTML = chipsHtml;
                        currentChips.classList.toggle('hidden', chipsHtml.trim() === '');
                    }

                    const exportLink = document.querySelector('[data-export-link]');
                    if (exportLink && payload.exportUrl) {
                        exportLink.href = payload.exportUrl;
                    }
                } else {
                    const html = await response.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextResults = doc.querySelector('[data-table-results]');

                    if (! nextResults) {
                        window.location.assign(targetUrl);
                        return;
                    }

                    currentResults.innerHTML = nextResults.innerHTML;
                    this.selected = [];

                    try {
                        this.allIds = JSON.parse(nextResults.dataset.rowIds || '[]');
                    } catch (e) {
                        this.allIds = [];
                    }

                    const nextChips = doc.querySelector('[data-table-chips]');
                    if (currentChips && nextChips) {
                        currentChips.innerHTML = nextChips.innerHTML;
                        currentChips.classList.toggle('hidden', nextChips.innerHTML.trim() === '');
                    }
                }

                window.history.replaceState({}, '', targetUrl);
            } catch (error) {
                if (error?.name !== 'AbortError') {
                    window.location.assign(targetUrl);
                }
            } finally {
                if (this._abortController === controller) {
                    this._abortController = null;
                    this.searching = false;
                }
            }
        },
    };
}

export function perPageSelect() {
    return {
        change(event) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', event.target.value);
            url.searchParams.set('page', '1');
            window.dispatchEvent(new CustomEvent('page-loader:start', {
                detail: { message: 'Memuat data...', mode: 'navigate' },
            }));
            window.location.assign(url.toString());
        },
    };
}
