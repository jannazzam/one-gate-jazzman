const DEFAULT_TITLES = {
    success: 'Berhasil',
    danger: 'Terjadi Kesalahan',
    warning: 'Perhatian',
    info: 'Informasi',
};

export default function toastManager({ initialToasts = [] } = {}) {
    return {
        toasts: [],
        timers: {},

        init() {
            initialToasts.forEach((toast, index) => {
                setTimeout(() => {
                    this.push(toast);
                }, 60 + index * 90);
            });
        },

        add(detail = {}) {
            this.push(detail);
        },

        push(detail = {}) {
            const rawType = detail.type === 'error' || detail.type === 'deleted' ? 'danger' : (detail.type || 'info');
            const type = DEFAULT_TITLES[rawType] ? rawType : 'info';
            const duration = Number(detail.duration ?? 4500);
            const id = detail.id || `${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;

            const item = {
                id,
                type,
                icon: detail.icon || null,
                title: detail.title || DEFAULT_TITLES[type],
                message: detail.message || '',
                duration,
                remaining: duration,
                startedAt: Date.now(),
                visible: false,
            };

            this.toasts.push(item);

            requestAnimationFrame(() => {
                const target = this.toasts.find((t) => t.id === id);
                if (target) {
                    target.visible = true;
                }
            });

            if (duration > 0) {
                this.scheduleRemoval(id, duration);
            }
        },

        scheduleRemoval(id, duration) {
            this.clearTimer(id);
            const toast = this.toasts.find((t) => t.id === id);
            if (toast) {
                toast.startedAt = Date.now();
                toast.remaining = duration;
            }
            this.timers[id] = setTimeout(() => {
                this.remove(id);
            }, duration);
        },

        clearTimer(id) {
            if (this.timers[id]) {
                clearTimeout(this.timers[id]);
                delete this.timers[id];
            }
        },

        pause(id) {
            const toast = this.toasts.find((t) => t.id === id);
            if (toast && toast.duration > 0 && this.timers[id]) {
                const elapsed = Date.now() - toast.startedAt;
                toast.remaining = Math.max(400, toast.remaining - elapsed);
            }
            this.clearTimer(id);
        },

        resume(id) {
            const toast = this.toasts.find((t) => t.id === id);
            if (toast && toast.visible && toast.duration > 0) {
                this.scheduleRemoval(id, toast.remaining);
            }
        },

        remove(id) {
            this.clearTimer(id);
            const toast = this.toasts.find((t) => t.id === id);
            if (! toast) {
                return;
            }

            toast.visible = false;
            setTimeout(() => {
                this.toasts = this.toasts.filter((t) => t.id !== id);
            }, 220);
        },
    };
}
