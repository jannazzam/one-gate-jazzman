@props([
    'items' => [],
])

@if (! empty($items))
    <nav class="flex items-center min-w-0 overflow-hidden" aria-label="Breadcrumb">
        <ol class="inline-flex items-center gap-1.5 sm:gap-gutter-sm min-w-0">
            @foreach ($items as $index => $item)
                @php
                    $isFirstOrLast = $loop->first || $loop->last;
                    $hideOnMobile = ! $isFirstOrLast && count($items) > 2;
                @endphp

                @if ($index > 0)
                    <li aria-hidden="true" @class([
                        'text-on-surface-muted shrink-0',
                        'hidden sm:inline' => $hideOnMobile,
                    ])>/</li>
                @endif

                <li @class([
                    'min-w-0',
                    'hidden sm:block' => $hideOnMobile,
                    'shrink-0' => $loop->first && ! $loop->last,
                ])>
                    @if (! empty($item['url']) && ! $loop->last)
                        <a href="{{ $item['url'] }}" class="font-body text-body-sm text-on-surface-muted hover:text-primary transition-colors whitespace-nowrap">
                            {{ $item['label'] }}
                        </a>
                    @else
                        <span class="font-title text-title-sm text-on-surface-card block truncate" aria-current="page">
                            {{ $item['label'] }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
