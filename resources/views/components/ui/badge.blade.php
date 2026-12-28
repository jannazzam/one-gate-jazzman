@props([
    'variant' => 'neutral',
    'size' => 'md',
    'dot' => false,
])

@php
    $variants = [
        'neutral' => 'bg-slate-100 text-on-surface-subtle border-outline',
        'primary' => 'bg-primary-container text-on-primary-container border-primary-200',
        'success' => 'bg-emerald-container text-on-emerald-container border-primary-200',
        'warning' => 'bg-amber-container text-on-amber-container border-warning-200',
        'danger' => 'bg-crimson-container text-on-crimson-container border-danger-200',
        'info' => 'bg-info-container text-on-info-container border-info-200',
    ];

    $dotColors = [
        'neutral' => 'bg-on-surface-muted',
        'primary' => 'bg-primary',
        'success' => 'bg-emerald',
        'warning' => 'bg-amber',
        'danger' => 'bg-crimson',
        'info' => 'bg-info',
    ];

    $sizes = [
        'sm' => 'px-gutter-sm py-0.5 font-label text-label-md',
        'md' => 'px-2.5 py-0.5 font-label text-label-md',
    ];

    $classes = implode(' ', [
        'inline-flex items-center gap-1.5 rounded-full border whitespace-nowrap',
        $variants[$variant] ?? $variants['neutral'],
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotColors[$variant] ?? $dotColors['neutral'] }}"></span>
    @endif
    {{ $slot }}
</span>
