<div
    x-data="confirmDialog"
    x-cloak
    x-show="open"
    @open-confirm.window="show($event.detail || {})"
    @keydown.escape.window="close()"
    class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 flex items-center justify-center"
    role="alertdialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="close()"
        class="fixed inset-0 bg-black/50"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        class="relative w-full max-w-md bg-surface-card border border-outline rounded-ui-lg shadow-xl overflow-hidden"
    >
        <div class="p-gutter-xl flex items-start gap-gutter-lg">
            <div
                class="w-11 h-11 rounded-ui shrink-0 inline-flex items-center justify-center"
                :class="{
                    'bg-crimson-container text-crimson': variant === 'danger',
                    'bg-amber-container text-amber': variant === 'warning',
                    'bg-emerald-container text-emerald': variant !== 'danger' && variant !== 'warning',
                }"
            >
                <x-heroicon-o-exclamation-triangle x-show="variant === 'danger' || variant === 'warning'" class="w-5 h-5" />
                <x-heroicon-o-information-circle x-show="variant !== 'danger' && variant !== 'warning'" class="w-5 h-5" />
            </div>

            <div class="flex-1 min-w-0">
                <h3 class="font-title text-title-lg text-on-surface-card" x-text="title"></h3>
                <p class="mt-1 font-body text-body-md text-on-surface-muted leading-relaxed" x-text="message"></p>
            </div>

            <button
                type="button"
                @click="close()"
                aria-label="Tutup dialog"
                class="w-7 h-7 rounded-ui flex items-center justify-center shrink-0 -mr-1 -mt-1 text-on-surface-muted hover:text-on-surface-card hover:bg-surface-subtle transition-colors cursor-pointer"
            >
                <x-heroicon-o-x-mark class="w-4 h-4" />
            </button>
        </div>

        <form :action="action" method="POST" class="px-gutter-xl py-gutter-md bg-surface-subtle border-t border-outline flex items-center justify-end gap-gutter-sm">
            @csrf
            <template x-if="method !== 'POST'">
                <input type="hidden" name="_method" :value="method">
            </template>

            <x-ui.button type="button" variant="outline" @click="close()">
                <span x-text="cancelText"></span>
            </x-ui.button>

            <button
                type="submit"
                class="px-4 py-2 font-label text-label-lg rounded-ui text-on-primary transition-colors cursor-pointer shadow-xs"
                :class="variant === 'danger' ? 'bg-crimson hover:bg-danger-700' : 'bg-primary hover:bg-primary-hover'"
                x-text="confirmText"
            ></button>
        </form>
    </div>
</div>
