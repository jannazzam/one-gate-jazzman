<div
    x-data="pageLoader"
    x-cloak
    x-show="loading"
    @page-loader:start.window="start($event.detail?.message, $event.detail?.mode)"
    @page-loader:stop.window="stop()"
    class="fixed inset-0 z-[70]"
    role="status"
    aria-live="assertive"
    aria-label="Memproses permintaan"
>
    {{-- Top Slim Indeterminate Progress Bar --}}
    <div
        class="fixed top-0 inset-x-0 h-[3px] z-[71] overflow-hidden"
        :class="mode === 'delete' ? 'bg-crimson-container' : 'bg-primary-container'"
    >
        <div
            class="h-full w-full loader-bar-indeterminate origin-left"
            :class="mode === 'delete' ? 'bg-crimson' : 'bg-primary'"
        ></div>
    </div>

    {{-- Fullscreen Backdrop + Centered Status Card --}}
    <div
        x-show="loading"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/40 flex items-center justify-center p-4"
    >
        <div
            x-show="loading"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            class="bg-surface-card border border-outline rounded-ui-lg shadow-2xl px-gutter-xl py-gutter-lg flex items-center gap-gutter-md min-w-[240px] max-w-xs"
        >
            <div
                class="w-10 h-10 rounded-ui flex items-center justify-center shrink-0"
                :class="mode === 'delete' ? 'bg-crimson-container text-crimson' : 'bg-emerald-container text-emerald'"
            >
                <svg class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                </svg>
            </div>

            <div class="flex flex-col min-w-0">
                <span class="font-title text-title-sm text-on-surface-card truncate" x-text="message"></span>
                <span class="font-body text-body-sm text-on-surface-muted">Mohon tunggu sebentar...</span>
            </div>
        </div>
    </div>
</div>
