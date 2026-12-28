@props([
    'action' => '',
    'method' => 'POST',
    'hasFiles' => false,
])

@php
    $upperMethod = strtoupper((string) $method);
    $httpMethod = in_array($upperMethod, ['GET', 'POST'], true) ? $upperMethod : 'POST';
@endphp

<form
    action="{{ $action }}"
    method="{{ $httpMethod }}"
    @if ($hasFiles) enctype="multipart/form-data" @endif
    {{ $attributes->merge(['class' => 'space-y-gutter-xl']) }}
>
    @if ($httpMethod !== 'GET')
        @csrf
    @endif

    @if (! in_array($upperMethod, ['GET', 'POST'], true))
        @method($upperMethod)
    @endif

    {{ $slot }}
</form>
