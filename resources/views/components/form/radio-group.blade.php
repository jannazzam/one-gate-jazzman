@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'options' => [],
    'inline' => false,
    'required' => false,
    'disabled' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $baseId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $rawSelected = old($dotName, $value);
    $selectedValue = $rawSelected instanceof \BackedEnum ? (string) $rawSelected->value : (string) ($rawSelected ?? '');
@endphp

<x-form.group :name="$name" :id="$baseId" :label="$label" :required="$required" :help="$help" :bag="$bag">
    <div @class([
        'pt-1',
        'flex flex-wrap items-center gap-gutter-lg' => $inline,
        'space-y-gutter-sm' => ! $inline,
    ])>
        @foreach ($options as $optKey => $optLabel)
            @php
                $optVal = $optLabel instanceof \BackedEnum ? (string) $optLabel->value : (string) $optKey;
                $optText = $optLabel instanceof \BackedEnum
                    ? (method_exists($optLabel, 'label') ? $optLabel->label() : \Illuminate\Support\Str::headline($optLabel->name))
                    : (string) $optLabel;
                $optId = $baseId . '-' . \Illuminate\Support\Str::slug($optVal ?: (string) $loop->index);
            @endphp

            <label for="{{ $optId }}" class="inline-flex items-center gap-gutter-sm font-body text-body-md text-on-surface-card cursor-pointer">
                <input
                    type="radio"
                    name="{{ $name }}"
                    id="{{ $optId }}"
                    value="{{ $optVal }}"
                    @checked($optVal === $selectedValue)
                    @if ($required && $loop->first) required @endif
                    @if ($disabled) disabled @endif
                    class="w-4 h-4 border-outline-strong text-primary focus:ring-primary disabled:opacity-50"
                >
                <span>{{ $optText }}</span>
            </label>
        @endforeach
    </div>
</x-form.group>
