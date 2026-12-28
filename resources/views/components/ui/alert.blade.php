@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
    'autoDismiss' => null,
    'icon' => null,
])

@php
    $styles = [
        'info' => [
            'box' => 'bg-info-container/45 border-info/20 border-l-info text-on-surface-card',
            'iconTile' => 'bg-info-container text-info ring-1 ring-info/15',
            'title' => 'text-on-info-container',
            'icon' => 'heroicon-o-information-circle',
        ],
        'success' => [
            'box' => 'bg-emerald-container/50 border-primary/20 border-l-emerald text-on-surface-card',
            'iconTile' => 'bg-emerald-container text-emerald ring-1 ring-primary/15',
            'title' => 'text-on-deep-pine-container',
            'icon' => 'heroicon-o-check-circle',
        ],
        'emerald' => [
            'box' => 'bg-emerald-container/50 border-primary/20 border-l-emerald text-on-surface-card',
            'iconTile' => 'bg-emerald-container text-emerald ring-1 ring-primary/15',
            'title' => 'text-on-deep-pine-container',
            'icon' => 'heroicon-o-check-circle',
        ],
        'warning' => [
            'box' => 'bg-amber-container/45 border-amber/20 border-l-amber text-on-surface-card',
            'iconTile' => 'bg-amber-container text-amber ring-1 ring-amber/15',
            'title' => 'text-on-amber-container',
            'icon' => 'heroicon-o-exclamation-triangle',
        ],
        'danger' => [
            'box' => 'bg-crimson-container/45 border-crimson/20 border-l-crimson text-on-surface-card',
            'iconTile' => 'bg-crimson-container text-crimson ring-1 ring-crimson/15',
            'title' => 'text-on-crimson-container',
            'icon' => 'heroicon-o-exclamation-circle',
        ],
    ];

    $current = $styles[$variant] ?? $styles['info'];
    $resolvedIcon = $icon ?? $current['icon'];
    $interactive = $dismissible || ($autoDismiss !== null && (int) $autoDismiss > 0);
@endphp

<div
    @if ($interactive)
        x-data="alertBanner({ autoDismiss: @js($autoDismiss) })"
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.99]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]"
    @endif
    {{ $attributes->merge(['class' => 'rounded-ui-lg border border-l-[3px] p-gutter-lg shadow-xs flex items-start gap-gutter-md ' . $current['box']]) }}
    role="alert"
>
    <div class="w-9 h-9 rounded-ui flex items-center justify-center shrink-0 {{ $current['iconTile'] }}">
        <x-dynamic-component :component="$resolvedIcon" class="w-5 h-5" />
    </div>

    <div class="flex-1 min-w-0">
        @if ($title)
            <p class="font-title text-title-sm leading-snug {{ $current['title'] }}">{{ $title }}</p>
        @endif

        <div @class([
            'font-body text-body-sm text-on-surface-subtle leading-relaxed',
            'mt-0.5' => (bool) $title,
        ])>
            {{ $slot }}
        </div>

        @isset($actions)
            <div class="mt-gutter-sm flex flex-wrap items-center gap-gutter-sm">
                {{ $actions }}
            </div>
        @endisset
    </div>

    @if ($dismissible)
        <button
            type="button"
            @click="dismiss()"
            class="w-7 h-7 rounded-ui flex items-center justify-center shrink-0 -mr-1 -mt-0.5 text-on-surface-muted hover:text-on-surface-card hover:bg-surface-card/80 transition-colors cursor-pointer"
            aria-label="Tutup notifikasi"
        >
            <x-heroicon-o-x-mark class="w-4 h-4" />
        </button>
    @endif
</div>
