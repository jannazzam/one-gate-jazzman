export default function wysiwygEditor({
    initialValue = '',
    disabled = false,
} = {}) {
    return {
        content: initialValue ?? '',
        disabled: Boolean(disabled),
        sourceMode: false,
        linkOpen: false,
        linkUrl: '',
        savedRange: null,
        wordCount: 0,
        charCount: 0,
        active: {
            bold: false,
            italic: false,
            underline: false,
            strikeThrough: false,
            insertUnorderedList: false,
            insertOrderedList: false,
            block: 'p',
        },

        init() {
            if (this.$refs.editor) {
                this.$refs.editor.innerHTML = this.content;
            }
            this.updateStats();

            document.addEventListener('selectionchange', () => {
                if (this.sourceMode || ! this.$refs.editor) {
                    return;
                }
                const sel = window.getSelection();
                if (! sel || sel.rangeCount === 0) {
                    return;
                }
                if (this.$refs.editor.contains(sel.anchorNode)) {
                    this.updateActiveState();
                }
            });
        },

        exec(command, value = null) {
            if (this.disabled || this.sourceMode || ! this.$refs.editor) {
                return;
            }

            this.$refs.editor.focus();
            document.execCommand(command, false, value);
            this.syncFromEditor();
            this.updateActiveState();
        },

        toggleBlock(tag) {
            const target = this.active.block === tag ? 'p' : tag;
            this.exec('formatBlock', target);
        },

        clearFormatting() {
            this.exec('removeFormat');
            if (['h2', 'h3', 'h4', 'blockquote'].includes(this.active.block)) {
                this.exec('formatBlock', 'p');
            }
        },

        openLinkBar() {
            if (this.disabled || this.sourceMode || ! this.$refs.editor) {
                return;
            }

            const sel = window.getSelection();
            this.savedRange = sel && sel.rangeCount > 0 ? sel.getRangeAt(0).cloneRange() : null;

            let existingHref = '';
            if (sel && sel.anchorNode) {
                const anchorEl = sel.anchorNode instanceof Element
                    ? sel.anchorNode.closest('a')
                    : sel.anchorNode.parentElement?.closest('a');
                if (anchorEl) {
                    existingHref = anchorEl.getAttribute('href') || '';
                }
            }

            this.linkUrl = existingHref;
            this.linkOpen = true;
            this.$nextTick(() => {
                this.$refs.linkInput?.focus();
            });
        },

        applyLink() {
            if (! this.$refs.editor) {
                return;
            }

            let url = this.linkUrl.trim();
            this.$refs.editor.focus();

            if (this.savedRange) {
                const sel = window.getSelection();
                if (sel) {
                    sel.removeAllRanges();
                    sel.addRange(this.savedRange);
                }
            }

            if (url === '') {
                document.execCommand('unlink', false, null);
            } else {
                if (! /^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url)) {
                    url = `https://${url}`;
                }
                document.execCommand('createLink', false, url);
            }

            this.linkOpen = false;
            this.linkUrl = '';
            this.savedRange = null;
            this.syncFromEditor();
            this.updateActiveState();
        },

        removeLink() {
            if (! this.$refs.editor) {
                return;
            }

            this.$refs.editor.focus();
            if (this.savedRange) {
                const sel = window.getSelection();
                if (sel) {
                    sel.removeAllRanges();
                    sel.addRange(this.savedRange);
                }
            }
            document.execCommand('unlink', false, null);
            this.linkOpen = false;
            this.linkUrl = '';
            this.savedRange = null;
            this.syncFromEditor();
            this.updateActiveState();
        },

        toggleSource() {
            if (this.disabled) {
                return;
            }

            this.linkOpen = false;

            if (this.sourceMode) {
                this.sourceMode = false;
                this.$nextTick(() => {
                    if (this.$refs.editor) {
                        this.$refs.editor.innerHTML = this.content;
                        this.syncFromEditor();
                    }
                });
            } else {
                this.syncFromEditor();
                this.sourceMode = true;
            }
        },

        syncFromEditor() {
            if (! this.$refs.editor) {
                return;
            }

            let html = this.$refs.editor.innerHTML;
            const plainText = (this.$refs.editor.textContent || '').replace(/\u00a0/g, ' ').trim();
            const hasStructuredTags = /<(img|hr|ul|ol|blockquote|h[1-6]|pre|table)/i.test(html);

            if (plainText === '' && ! hasStructuredTags) {
                html = '';
                if (this.$refs.editor.innerHTML !== '') {
                    this.$refs.editor.innerHTML = '';
                }
            }

            this.content = html;
            this.updateStats();
        },

        syncFromSource() {
            this.updateStats();
        },

        updateStats() {
            const temp = document.createElement('div');
            temp.innerHTML = this.content || '';
            const text = (temp.textContent || '').replace(/\s+/g, ' ').trim();
            this.charCount = text.length;
            this.wordCount = text === '' ? 0 : text.split(' ').length;
        },

        updateActiveState() {
            try {
                this.active.bold = document.queryCommandState('bold');
                this.active.italic = document.queryCommandState('italic');
                this.active.underline = document.queryCommandState('underline');
                this.active.strikeThrough = document.queryCommandState('strikeThrough');
                this.active.insertUnorderedList = document.queryCommandState('insertUnorderedList');
                this.active.insertOrderedList = document.queryCommandState('insertOrderedList');

                const blockVal = String(document.queryCommandValue('formatBlock') || 'p')
                    .replace(/[<>]/g, '')
                    .toLowerCase();
                this.active.block = blockVal || 'p';
            } catch (e) {
                // Ignore unsupported selection state queries
            }
        },
    };
}

