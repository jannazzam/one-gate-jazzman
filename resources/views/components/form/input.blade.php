@props([
    'name',
    'id' => null,
    'type' => 'text',
    'label' => null,
    'value' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'placeholder' => null,
    'help' => null,
    'bag' => 'default',
    'toggleable' => false,
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $hasError = $errors->getBag($bag)->has($dotName);
    $resolvedValue = $type === 'password' ? '' : old($dotName, $value);
    $isPasswordToggle = $type === 'password' && $toggleable;

    $inputClasses = implode(' ', array_filter([
        'ui-control',
        $hasError ? 'ui-control-error' : null,
        isset($prefix) ? 'pl-9' : null,
        (isset($suffix) || $isPasswordToggle) ? 'pr-10' : null,
    ]));
@endphp

@if ($type === 'hidden')
    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" value="{{ $resolvedValue }}" {{ $attributes }}>
@else
    <x-form.group :name="$name" :id="$inputId" :label="$label" :required="$required" :help="$help" :bag="$bag">
        @isset($labelAction)
            <x-slot:labelAction>{{ $labelAction }}</x-slot:labelAction>
        @endisset

        <div @if ($isPasswordToggle) x-data="passwordField" @endif class="relative">
            @isset($prefix)
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-on-surface-muted">
                    {{ $prefix }}
                </div>
            @endisset

            <input
                @if ($isPasswordToggle)
                    :type="visible ? 'text' : 'password'"
                @else
                    type="{{ $type }}"
                @endif
                name="{{ $name }}"
                id="{{ $inputId }}"
                value="{{ $resolvedValue }}"
                @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
                @if ($required) required @endif
                @if ($disabled) disabled @endif
                @if ($readonly) readonly @endif
                @if ($hasError) aria-invalid="true" @endif
                {{ $attributes->merge(['class' => $inputClasses]) }}
            >

            @if ($isPasswordToggle)
                <button
                    type="button"
                    @click="toggle()"
                    :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 rounded-ui flex items-center justify-center text-on-surface-muted hover:text-on-surface transition-colors cursor-pointer"
                >
                    <x-heroicon-o-eye x-show="! visible" class="w-4 h-4" />
                    <x-heroicon-o-eye-slash x-cloak x-show="visible" class="w-4 h-4" />
                </button>
            @elseif (isset($suffix))
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center text-on-surface-muted">
                    {{ $suffix }}
                </div>
            @endif
        </div>
    </x-form.group>
@endif
