@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
])

@php
    $variants = [
        'primary' => 'bg-primary text-on-primary hover:bg-primary-hover focus-visible:ring-primary border-transparent shadow-sm',
        'secondary' => 'bg-sidebar-bg text-on-sidebar hover:bg-sidebar-active focus-visible:ring-sidebar-border border-transparent shadow-xs',
        'danger' => 'bg-crimson text-on-crimson hover:bg-danger-700 focus-visible:ring-crimson border-transparent shadow-xs',
        'danger-outline' => 'bg-surface-card text-crimson border-crimson hover:bg-crimson-container/40 focus-visible:ring-crimson shadow-xs',
        'outline' => 'bg-surface-card text-on-surface-subtle border-outline-strong hover:bg-surface-muted focus-visible:ring-primary shadow-xs',
        'ghost' => 'bg-transparent text-on-surface-subtle border-transparent hover:bg-surface-muted hover:text-on-surface focus-visible:ring-outline-strong',
    ];

    $sizes = [
        'sm' => 'px-2.5 py-1.5 text-xs gap-1.5',
        'md' => 'px-4 py-2 text-sm gap-2',
        'lg' => 'px-5 py-2.5 text-base gap-2',
    ];

    $iconSizes = [
        'sm' => 'w-3.5 h-3.5',
        'md' => 'w-4 h-4',
        'lg' => 'w-5 h-5',
    ];

    $classes = implode(' ', [
        'inline-flex items-center justify-center font-medium rounded-ui border transition-colors cursor-pointer',
        'focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2',
        'disabled:opacity-50 disabled:cursor-not-allowed',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-dynamic-component :component="$icon" class="{{ $iconSizes[$size] ?? 'w-4 h-4' }} shrink-0" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-dynamic-component :component="$icon" class="{{ $iconSizes[$size] ?? 'w-4 h-4' }} shrink-0" />
        @endif
        {{ $slot }}
    </button>
@endif
