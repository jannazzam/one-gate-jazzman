@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'required' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $inputId = $id ?? ($name ? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-') : null);
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if ($label || isset($labelAction))
        <div class="flex items-center justify-between gap-gutter-sm">
            @if ($label)
                <x-form.label :for="$inputId" :required="$required">
                    {{ $label }}
                </x-form.label>
            @endif

            @isset($labelAction)
                {{ $labelAction }}
            @endisset
        </div>
    @endif

    {{ $slot }}

    @if ($help)
        <x-form.hint>{{ $help }}</x-form.hint>
    @endif

    @if ($name)
        <x-form.error :name="$name" :bag="$bag" />
    @endif
</div>
