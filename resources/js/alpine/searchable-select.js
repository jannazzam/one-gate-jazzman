export default function searchableSelect({
    selected = '',
    options = {},
    placeholder = '-- Pilih --',
    lookupUrl = null,
} = {}) {
    return {
        open: false,
        search: '',
        selected: selected ?? '',
        options: { ...options },
        remoteItems: null,
        loading: false,
        placeholder,
        lookupUrl,
        _abortController: null,

        get selectedLabel() {
            if (this.selected !== '' && Object.prototype.hasOwnProperty.call(this.options, this.selected)) {
                return this.options[this.selected];
            }

            return this.placeholder;
        },

        get filtered() {
            if (this.lookupUrl && this.remoteItems !== null) {
                return this.remoteItems.map((item) => [String(item.value), String(item.label)]);
            }

            const q = this.search.trim().toLowerCase();

            return Object.entries(this.options).filter(([, label]) =>
                String(label).toLowerCase().includes(q)
            );
        },

        async onSearch() {
            if (! this.lookupUrl) {
                return;
            }

            if (this._abortController) {
                this._abortController.abort();
            }

            const controller = new AbortController();
            this._abortController = controller;
            this.loading = true;

            try {
                const url = new URL(this.lookupUrl, window.location.origin);
                url.searchParams.set('q', this.search.trim());

                const response = await fetch(url.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                    signal: controller.signal,
                });

                if (! response.ok) {
                    return;
                }

                const payload = await response.json();
                const items = Array.isArray(payload.data) ? payload.data : [];
                this.remoteItems = items;

                for (const item of items) {
                    this.options[String(item.value)] = String(item.label);
                }
            } catch (error) {
                if (error?.name !== 'AbortError') {
                    this.remoteItems = null;
                }
            } finally {
                if (this._abortController === controller) {
                    this._abortController = null;
                    this.loading = false;
                }
            }
        },

        choose(value, label = null) {
            this.selected = value;
            if (value !== '' && label !== null) {
                this.options[String(value)] = String(label);
            }
            this.open = false;
            this.search = '';
        },
    };
}
