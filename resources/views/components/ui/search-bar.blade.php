@props([
    'action' => null,
    'name' => 'search',
    'value' => null,
    'placeholder' => 'Cari data...',
    'live' => true,
    'showButton' => null,
])

@php
    $resolvedValue = $value ?? request($name, '');
    $keepParams = collect(request()->only(['sort', 'direction', 'per_page', 'trashed']))
        ->filter(static fn ($val): bool => $val !== null && $val !== '');
    $renderButton = $showButton ?? ! $live;
@endphp

<form
    action="{{ $action ?? url()->current() }}"
    method="GET"
    @if ($live)
        @submit.prevent="if (typeof submitFilter === 'function') { submitFilter($el) } else { $el.submit() }"
        @change="if ($event.target.tagName === 'SELECT') { typeof submitFilter === 'function' ? submitFilter($el) : $el.submit() }"
    @endif
    {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-gutter-sm flex-1 min-w-0']) }}
>
    @foreach ($keepParams as $paramKey => $paramValue)
        <input type="hidden" name="{{ $paramKey }}" value="{{ $paramValue }}">
    @endforeach

    <div class="relative w-full sm:flex-1 sm:min-w-[220px] sm:max-w-sm">
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-on-surface-muted">
            @if ($live)
                <x-heroicon-o-magnifying-glass x-show="typeof searching === 'undefined' || ! searching" class="w-4 h-4" />
                <x-heroicon-o-arrow-path x-cloak x-show="typeof searching !== 'undefined' && searching" class="w-4 h-4 animate-spin text-primary" />
            @else
                <x-heroicon-o-magnifying-glass class="w-4 h-4" />
            @endif
        </span>

        <input
            type="search"
            name="{{ $name }}"
            value="{{ $resolvedValue }}"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            @if ($live)
                @input.debounce.350ms="if (typeof submitFilter === 'function') { submitFilter($el.form) } else { $el.form.submit() }"
            @endif
            class="w-full h-9 pl-9 pr-3 text-body-sm bg-surface-card border border-outline-strong rounded-ui text-on-surface-card placeholder:text-on-surface-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all"
        >
    </div>

    @isset($filters)
        <div class="flex flex-wrap items-center gap-gutter-sm w-full sm:w-auto">
            {{ $filters }}
        </div>
    @endisset

    @if ($renderButton)
        <x-ui.button type="submit" variant="primary" size="sm" class="h-9 px-4">
            Cari
        </x-ui.button>
    @endif
</form>
