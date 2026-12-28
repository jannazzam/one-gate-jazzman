@props([
    'column' => null,
    'align' => 'left',
])

@php
    $alignClass = match ($align) {
        'right' => 'text-right',
        'center' => 'text-center',
        default => 'text-left',
    };
@endphp

<td
    @if ($column !== null) x-show="isColumnVisible('{{ $column }}')" @endif
    {{ $attributes->merge(['class' => "px-gutter-md py-3.5 text-body-md text-on-surface-card align-middle {$alignClass}"]) }}
>
    {{ $slot }}
</td>
