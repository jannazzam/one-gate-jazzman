@props([
    'name' => null,
    'fallback' => 'heroicon-o-globe-alt',
])

@php
    $iconName = is_string($name) && str_starts_with(trim($name), 'heroicon-')
        ? trim($name)
        : $fallback;

    $class = (string) ($attributes->get('class') ?? 'w-5 h-5');

    try {
        $renderedSvg = svg($iconName, $class)->toHtml();
    } catch (\Throwable) {
        $renderedSvg = svg($fallback, $class)->toHtml();
    }
@endphp

{!! $renderedSvg !!}
