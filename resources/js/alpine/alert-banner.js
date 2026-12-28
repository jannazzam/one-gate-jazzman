export default function alertBanner({ autoDismiss = null } = {}) {
    return {
        open: true,
        timer: null,

        init() {
            if (autoDismiss && Number(autoDismiss) > 0) {
                this.startTimer(Number(autoDismiss));
            }
        },

        startTimer(duration) {
            this.clearTimer();
            this.timer = setTimeout(() => {
                this.dismiss();
            }, duration);
        },

        clearTimer() {
            if (this.timer) {
                clearTimeout(this.timer);
                this.timer = null;
            }
        },

        dismiss() {
            this.clearTimer();
            this.open = false;
        },
    };
}
