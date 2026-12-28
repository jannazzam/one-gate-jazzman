export default function notificationBell({
    itemIds = [],
    storageKey = null,
} = {}) {
    return {
        open: false,
        itemIds: Array.isArray(itemIds) ? itemIds : [],
        readIds: [],
        storageKey,

        init() {
            if (! this.storageKey) {
                return;
            }

            try {
                const saved = localStorage.getItem(this.storageKey);
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (Array.isArray(parsed)) {
                        this.readIds = parsed.slice(-50);
                    }
                }
            } catch (e) {
                // Ignore storage access errors
            }
        },

        get unreadCount() {
            return this.itemIds.filter((id) => ! this.readIds.includes(id)).length;
        },

        isUnread(id) {
            return ! this.readIds.includes(id);
        },

        toggle() {
            this.open = ! this.open;
        },

        close() {
            this.open = false;
        },

        markRead(id) {
            if (! id || this.readIds.includes(id)) {
                return;
            }

            this.readIds = [...this.readIds, id].slice(-50);
            this.persist();
        },

        markAllRead() {
            const merged = new Set([...this.readIds, ...this.itemIds]);
            this.readIds = Array.from(merged).slice(-50);
            this.persist();
        },

        persist() {
            if (! this.storageKey) {
                return;
            }

            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.readIds));
            } catch (e) {
                // Ignore storage access errors
            }
        },
    };
}
