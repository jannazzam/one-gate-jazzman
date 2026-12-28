@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => [],
    'options' => [],
    'columns' => 2,
    'required' => false,
    'disabled' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $baseId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $fieldName = str_ends_with($name, '[]') ? $name : $name . '[]';

    $rawSelected = old($dotName, $value);
    $selectedValues = collect(is_iterable($rawSelected) ? $rawSelected : [])
        ->map(fn ($v) => (string) ($v instanceof \BackedEnum ? $v->value : $v))
        ->all();

    $gridClass = match ((int) $columns) {
        1 => 'grid-cols-1',
        3 => 'grid-cols-1 sm:grid-cols-3',
        default => 'grid-cols-1 sm:grid-cols-2',
    };
@endphp

<x-form.group :name="$name" :id="$baseId" :label="$label" :required="$required" :help="$help" :bag="$bag">
    <div class="grid {{ $gridClass }} gap-gutter-sm pt-1">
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
                    type="checkbox"
                    name="{{ $fieldName }}"
                    id="{{ $optId }}"
                    value="{{ $optVal }}"
                    @checked(in_array($optVal, $selectedValues, true))
                    @if ($disabled) disabled @endif
                    class="w-4 h-4 rounded-ui-sm border-outline-strong text-primary focus:ring-primary disabled:opacity-50"
                >
                <span>{{ $optText }}</span>
            </label>
        @endforeach
    </div>
</x-form.group>
