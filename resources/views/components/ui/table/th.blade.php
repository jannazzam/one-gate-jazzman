@props([
    'column' => null,
    'sortable' => false,
    'sortKey' => null,
    'currentSort' => null,
    'currentDirection' => 'asc',
    'align' => 'left',
])

@php
    $isSorted = $sortable && $sortKey && $currentSort === $sortKey;
    $nextDirection = ($isSorted && strtolower((string) $currentDirection) === 'asc') ? 'desc' : 'asc';
    $sortUrl = $sortable && $sortKey
        ? request()->fullUrlWithQuery(['sort' => $sortKey, 'direction' => $nextDirection, 'page' => 1])
        : null;

    $alignClass = match ($align) {
        'right' => 'text-right justify-end',
        'center' => 'text-center justify-center',
        default => 'text-left justify-start',
    };

    $thColor = $isSorted ? 'text-primary' : 'text-on-surface-muted';
@endphp

<th
    @if ($column !== null) x-show="isColumnVisible('{{ $column }}')" @endif
    {{ $attributes->merge(['class' => "px-gutter-md py-gutter-md font-label text-label-md uppercase tracking-wider whitespace-nowrap {$thColor} " . ($align === 'right' ? 'text-right' : ($align === 'center' ? 'text-center' : 'text-left'))]) }}
>
    @if ($sortUrl)
        <a href="{{ $sortUrl }}" class="inline-flex items-center gap-1 hover:text-on-surface transition-colors {{ $alignClass }}">
            <span>{{ $slot }}</span>
            @if ($isSorted)
                @if (strtolower((string) $currentDirection) === 'asc')
                    <x-heroicon-o-arrow-up class="w-3.5 h-3.5 text-primary" />
                @else
                    <x-heroicon-o-arrow-down class="w-3.5 h-3.5 text-primary" />
                @endif
            @else
                <x-heroicon-o-chevron-up-down class="w-3.5 h-3.5 opacity-70" />
            @endif
        </a>
    @else
        {{ $slot }}
    @endif
</th>
