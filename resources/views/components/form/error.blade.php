@props([
    'name' => null,
    'bag' => 'default',
    'message' => null,
])

@php
    $dotName = $name ? trim(str_replace(['[', ']'], ['.', ''], $name), '.') : null;
    $resolvedError = $message ?? ($dotName ? $errors->getBag($bag)->first($dotName) : null);
@endphp

@if ($resolvedError)
    <p {{ $attributes->merge(['class' => 'mt-1.5 font-label text-label-md text-crimson']) }} role="alert">
        {{ $resolvedError }}
    </p>
@endif
