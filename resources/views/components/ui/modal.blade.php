@props([
    'name',
    'title' => null,
    'maxWidth' => 'md',
])

@php
    $widths = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ];
@endphp

<div
    x-data="{ open: false }"
    x-cloak
    x-show="open"
    @open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = true"
    @close-modal.window="if (! $event.detail || $event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = false"
    @keydown.escape.window="open = false"
    class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition.opacity
        @click="open = false"
        class="fixed inset-0 bg-black/50"
    ></div>

    <div
        x-show="open"
        x-transition
        class="relative w-full {{ $widths[$maxWidth] ?? $widths['md'] }} bg-surface border border-border rounded-ui-lg shadow-xl overflow-hidden"
    >
        @if ($title)
            <div class="px-5 py-4 border-b border-border flex items-center justify-between gap-4">
                <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                <button
                    type="button"
                    @click="open = false"
                    class="text-slate-400 hover:text-slate-600 cursor-pointer"
                    aria-label="Tutup dialog"
                >
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>
            </div>
        @endif

        <div class="p-5">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="px-5 py-3.5 bg-surface-muted border-t border-border flex items-center justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
