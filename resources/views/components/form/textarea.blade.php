@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'rows' => 4,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'placeholder' => null,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $hasError = $errors->getBag($bag)->has($dotName);
    $resolvedValue = old($dotName, $value);

    $textareaClasses = implode(' ', array_filter([
        'ui-control',
        $hasError ? 'ui-control-error' : null,
    ]));
@endphp

<x-form.group :name="$name" :id="$inputId" :label="$label" :required="$required" :help="$help" :bag="$bag">
    <textarea
        name="{{ $name }}"
        id="{{ $inputId }}"
        rows="{{ $rows }}"
        @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        @if ($readonly) readonly @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => $textareaClasses]) }}
    >{{ $resolvedValue }}</textarea>
</x-form.group>
