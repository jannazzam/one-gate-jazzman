@props([
    'title',
    'subtitle' => null,
])

<section {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-gutter-md sm:gap-gutter-lg']) }}>
    <div class="flex flex-col gap-gutter-xs min-w-0">
        <h1 class="font-headline text-headline-md sm:text-headline-lg text-on-surface break-words">
            {{ $title }}
        </h1>
        @isset($subtitleSlot)
            {{ $subtitleSlot }}
        @elseif ($subtitle)
            <p class="font-body text-body-sm sm:text-body-md text-on-surface-muted">
                {{ $subtitle }}
            </p>
        @endisset
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 sm:gap-gutter-md w-full sm:w-auto sm:shrink-0">
            {{ $actions }}
        </div>
    @endisset
</section>
