@props([
    'name',
    'id' => null,
    'label' => null,
    'checked' => false,
    'disabled' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $isChecked = filter_var(old($dotName, $checked), FILTER_VALIDATE_BOOLEAN);
@endphp

<div
    x-data="{ on: @js($isChecked) }"
    {{ $attributes->merge(['class' => 'space-y-1']) }}
>
    <div class="flex items-center justify-between gap-gutter-md">
        <div class="flex flex-col min-w-0">
            @if ($label)
                <label for="{{ $inputId }}" class="font-label text-label-lg text-on-surface-card cursor-pointer select-none">
                    {{ $label }}
                </label>
            @endif

            @if ($help)
                <span class="font-body text-body-sm text-on-surface-muted">{{ $help }}</span>
            @endif
        </div>

        <input type="hidden" name="{{ $name }}" value="0">
        <input
            type="checkbox"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="1"
            x-model="on"
            @if ($disabled) disabled @endif
            class="sr-only"
        >

        <button
            type="button"
            role="switch"
            :aria-checked="on.toString()"
            aria-label="{{ $label ?? $name }}"
            @click="if (! {{ $disabled ? 'true' : 'false' }}) on = ! on"
            :class="on ? 'bg-primary' : 'bg-outline-strong'"
            @if ($disabled) disabled @endif
            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full items-center transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
        >
            <span
                :class="on ? 'translate-x-5' : 'translate-x-0.5'"
                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-surface-card shadow-sm transition duration-state-change"
            ></span>
        </button>
    </div>

    <x-form.error :name="$name" :bag="$bag" />
</div>
