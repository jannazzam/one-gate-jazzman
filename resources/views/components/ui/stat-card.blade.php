@props([
    'label',
    'value' => 0,
    'badge' => null,
    'badgeVariant' => 'emerald',
    'subtext' => null,
    'icon' => 'heroicon-o-cube',
    'iconVariant' => 'emerald',
    'href' => null,
    'linkText' => 'Lihat Semua →',
    'createHref' => null,
    'createText' => null,
    'compact' => false,
])

@php
    $iconStyles = [
        'emerald' => 'bg-emerald-container text-emerald',
        'deep-pine' => 'bg-deep-pine-container text-on-deep-pine-container',
        'info' => 'bg-info-container text-info',
        'amber' => 'bg-amber-container text-amber',
        'crimson' => 'bg-crimson-container text-crimson',
    ];

    $badgeStyles = [
        'emerald' => 'bg-emerald-container text-on-emerald-container',
        'deep-pine' => 'bg-deep-pine-container text-on-deep-pine-container',
        'info' => 'bg-info-container text-on-info-container',
        'amber' => 'bg-amber-container text-on-amber-container',
        'crimson' => 'bg-crimson-container text-on-crimson-container',
    ];
@endphp

@if ($compact)
    <article {{ $attributes->merge(['class' => 'bg-surface-card border border-outline rounded-ui-lg px-gutter-xl py-gutter-lg shadow-sm flex items-center justify-between gap-gutter-md']) }}>
        <div class="flex flex-col gap-1 min-w-0">
            <span class="font-label text-label-md text-on-surface-muted truncate">{{ $label }}</span>
            <span class="font-headline text-headline-lg text-on-surface-card tabular-nums leading-none">{{ $value }}</span>
        </div>

        <div class="w-11 h-11 rounded-ui flex items-center justify-center shrink-0 {{ $iconStyles[$iconVariant] ?? $iconStyles['emerald'] }}">
            <x-dynamic-component :component="$icon" class="w-5 h-5" />
        </div>
    </article>
@else
    <article {{ $attributes->merge(['class' => 'h-full bg-surface-card border border-outline rounded-ui-lg shadow-sm flex flex-col justify-between overflow-hidden']) }}>
        <div class="p-gutter-xl flex items-start justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-sm min-w-0">
                <span class="font-label text-label-md text-on-surface-muted truncate">{{ $label }}</span>
                <span class="font-display text-display-md text-on-surface-card tabular-nums leading-none">{{ $value }}</span>

                @if ($badge)
                    <span class="inline-flex items-center w-fit px-gutter-sm py-0.5 rounded-full font-label text-label-md tabular-nums {{ $badgeStyles[$badgeVariant] ?? $badgeStyles['emerald'] }}">
                        {{ $badge }}
                    </span>
                @elseif ($subtext)
                    <span class="font-body text-body-sm text-on-surface-muted tabular-nums">{{ $subtext }}</span>
                @endif
            </div>

            <div class="w-11 h-11 rounded-ui flex items-center justify-center shrink-0 {{ $iconStyles[$iconVariant] ?? $iconStyles['emerald'] }}">
                <x-dynamic-component :component="$icon" class="w-5 h-5" />
            </div>
        </div>

        @if ($href || $createHref)
            <div class="px-gutter-xl py-gutter-md bg-surface-subtle border-t border-outline flex items-center justify-between gap-gutter-sm">
                @if ($href)
                    <a href="{{ $href }}" class="font-label text-label-md text-primary hover:text-primary-hover transition-colors">
                        {{ $linkText }}
                    </a>
                @else
                    <span></span>
                @endif

                @if ($createHref && $createText)
                    <a href="{{ $createHref }}" class="font-body text-body-sm text-on-surface-muted hover:text-on-surface transition-colors">
                        {{ $createText }}
                    </a>
                @endif
            </div>
        @endif
    </article>
@endif
