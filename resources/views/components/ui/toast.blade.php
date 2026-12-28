@php
    use Illuminate\Support\Str;

    $initialToasts = [];
    foreach (['deleted', 'success', 'error', 'warning', 'info'] as $type) {
        if (! session()->has($type)) {
            continue;
        }

        $message = (string) session($type);
        $isDeleteMessage = $type === 'deleted'
            || ($type === 'success' && Str::contains(Str::lower($message), ['dihapus', 'hapus permanen']));

        if ($isDeleteMessage) {
            $initialToasts[] = [
                'id' => uniqid('toast_', true),
                'type' => 'danger',
                'icon' => 'trash',
                'title' => 'Data Dihapus',
                'message' => $message,
            ];
        } else {
            $initialToasts[] = [
                'id' => uniqid('toast_', true),
                'type' => $type === 'error' ? 'danger' : $type,
                'message' => $message,
            ];
        }
    }
@endphp

<div
    x-data="toastManager({ initialToasts: @js($initialToasts) })"
    @toast.window="add($event.detail)"
    class="fixed bottom-4 inset-x-3 sm:inset-x-auto sm:bottom-5 sm:right-5 z-50 flex flex-col gap-gutter-sm sm:max-w-sm sm:w-full pointer-events-none"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="toast.visible"
            x-transition:enter="transition duration-300 ease-[cubic-bezier(0.16,1,0.3,1)]"
            x-transition:enter-start="opacity-0 translate-y-2 translate-x-3 scale-[0.97]"
            x-transition:enter-end="opacity-100 translate-y-0 translate-x-0 scale-100"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="opacity-100 translate-x-0 scale-100"
            x-transition:leave-end="opacity-0 translate-x-4 scale-[0.97]"
            @mouseenter="pause(toast.id)"
            @mouseleave="resume(toast.id)"
            class="toast-card pointer-events-auto relative rounded-ui-lg border border-l-4 shadow-lg p-gutter-md pb-3.5 flex items-start gap-gutter-md overflow-hidden"
            :class="{
                'bg-emerald-container border-primary/30 border-l-emerald': toast.type === 'success',
                'bg-crimson-container border-crimson/30 border-l-crimson': toast.type === 'danger',
                'bg-amber-container border-amber/30 border-l-amber': toast.type === 'warning',
                'bg-info-container border-info/30 border-l-info': toast.type === 'info',
            }"
            role="status"
        >
            <div
                class="w-9 h-9 rounded-ui flex items-center justify-center shrink-0 shadow-2xs"
                :class="{
                    'bg-primary text-on-primary': toast.type === 'success',
                    'bg-crimson text-on-crimson': toast.type === 'danger',
                    'bg-amber text-white': toast.type === 'warning',
                    'bg-info text-white': toast.type === 'info',
                }"
            >
                <x-heroicon-o-check-circle x-show="toast.type === 'success'" class="w-5 h-5" />
                <x-heroicon-o-trash x-show="toast.type === 'danger' && toast.icon === 'trash'" class="w-5 h-5" />
                <x-heroicon-o-exclamation-circle x-show="toast.type === 'danger' && toast.icon !== 'trash'" class="w-5 h-5" />
                <x-heroicon-o-exclamation-triangle x-show="toast.type === 'warning'" class="w-5 h-5" />
                <x-heroicon-o-information-circle x-show="toast.type === 'info'" class="w-5 h-5" />
            </div>

            <div class="flex-1 min-w-0 pt-0.5">
                <p
                    class="font-title text-title-sm leading-tight"
                    :class="{
                        'text-on-deep-pine-container': toast.type === 'success',
                        'text-on-crimson-container': toast.type === 'danger',
                        'text-on-amber-container': toast.type === 'warning',
                        'text-on-info-container': toast.type === 'info',
                    }"
                    x-text="toast.title"
                ></p>
                <p class="mt-0.5 font-body text-body-sm text-on-surface-card/90 leading-snug" x-text="toast.message"></p>
            </div>

            <button
                type="button"
                @click="remove(toast.id)"
                class="w-7 h-7 rounded-ui flex items-center justify-center shrink-0 text-on-surface-muted hover:text-on-surface-card hover:bg-surface-card/60 transition-colors cursor-pointer"
                aria-label="Tutup notifikasi"
            >
                <x-heroicon-o-x-mark class="w-4 h-4" />
            </button>

            <template x-if="toast.duration > 0">
                <span
                    aria-hidden="true"
                    class="toast-progress-bar h-[2px] inset-x-0 bottom-0 absolute"
                    :style="`--toast-duration: ${toast.duration}ms`"
                    :class="{
                        'bg-emerald': toast.type === 'success',
                        'bg-crimson': toast.type === 'danger',
                        'bg-amber': toast.type === 'warning',
                        'bg-info': toast.type === 'info',
                    }"
                ></span>
            </template>
        </div>
    </template>
</div>
