@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden']) }}>
    @if ($title || isset($header))
        <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline flex flex-wrap items-center justify-between gap-gutter-sm sm:gap-4">
            @isset($header)
                {{ $header }}
            @else
                <div class="min-w-0">
                    <h2 class="font-title text-title-lg text-on-surface-card">{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="mt-0.5 font-body text-body-sm text-on-surface-muted">{{ $subtitle }}</p>
                    @endif
                </div>
            @endisset
        </div>
    @endif

    <div @class(['p-4 sm:p-gutter-xl' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-4 sm:px-gutter-xl py-gutter-md bg-surface-subtle border-t border-outline">
            {{ $footer }}
        </div>
    @endisset
</div>
