export default function imageUpload({
    initialUrl = null,
    initialName = null,
} = {}) {
    return {
        previewUrl: initialUrl,
        fileName: initialName,
        fileSize: null,
        dragging: false,

        handleFile(event) {
            const file = event.target.files?.[0];
            this.setFile(file);
        },

        handleDrop(event) {
            this.dragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (! file) {
                return;
            }

            if (this.$refs.input) {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                this.$refs.input.files = transfer.files;
            }

            this.setFile(file);
        },

        setFile(file) {
            if (! file) {
                return;
            }

            this.previewUrl = URL.createObjectURL(file);
            this.fileName = file.name;
            this.fileSize = this.formatBytes(file.size);
        },

        clear() {
            this.previewUrl = null;
            this.fileName = null;
            this.fileSize = null;
            if (this.$refs.input) {
                this.$refs.input.value = '';
            }
        },

        formatBytes(bytes) {
            if (! bytes) {
                return '';
            }
            if (bytes < 1024) {
                return `${bytes} B`;
            }
            if (bytes < 1024 * 1024) {
                return `${Math.round(bytes / 1024)} KB`;
            }

            return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
        },
    };
}
