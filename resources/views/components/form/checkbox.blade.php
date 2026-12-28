@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => '1',
    'checked' => false,
    'includeHidden' => true,
    'disabled' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $isChecked = filter_var(old($dotName, $checked), FILTER_VALIDATE_BOOLEAN);
@endphp

<div class="space-y-1">
    <label for="{{ $inputId }}" class="inline-flex items-start gap-2.5 cursor-pointer select-none">
        @if ($includeHidden)
            <input type="hidden" name="{{ $name }}" value="0">
        @endif

        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $inputId }}"
            value="{{ $value }}"
            @checked($isChecked)
            @if ($disabled) disabled @endif
            {{ $attributes->merge(['class' => 'mt-0.5 h-4 w-4 rounded-ui-sm border-outline-strong text-primary focus:ring-primary disabled:opacity-50']) }}
        >

        @if ($label)
            <span class="font-body text-body-sm text-on-surface-subtle">{{ $label }}</span>
        @endif
    </label>

    @if ($help)
        <x-form.hint>{{ $help }}</x-form.hint>
    @endif

    <x-form.error :name="$name" :bag="$bag" />
</div>
