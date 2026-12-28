export default function confirmDialog() {
    return {
        open: false,
        title: 'Konfirmasi Tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        confirmText: 'Ya, Lanjutkan',
        cancelText: 'Batal',
        variant: 'danger',
        action: '',
        method: 'DELETE',

        show(detail = {}) {
            this.title = detail.title || 'Konfirmasi Tindakan';
            this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            this.confirmText = detail.confirmText || 'Ya, Lanjutkan';
            this.cancelText = detail.cancelText || 'Batal';
            this.variant = detail.variant || 'danger';
            this.action = detail.action || '';
            this.method = (detail.method || 'DELETE').toUpperCase();
            this.open = true;
        },

        close() {
            this.open = false;
        },
    };
}
