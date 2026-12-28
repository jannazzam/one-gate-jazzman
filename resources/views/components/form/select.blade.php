@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'options' => [],
    'placeholder' => '-- Pilih --',
    'searchable' => false,
    'lookupUrl' => null,
    'multiple' => false,
    'required' => false,
    'disabled' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $hasError = $errors->getBag($bag)->has($dotName);

    $normalizedOptions = [];
    foreach ($options as $optKey => $optValue) {
        if ($optValue instanceof \BackedEnum) {
            $normalizedOptions[(string) $optValue->value] = method_exists($optValue, 'label')
                ? $optValue->label()
                : \Illuminate\Support\Str::headline($optValue->name);
        } elseif (is_array($optValue) && array_key_exists('value', $optValue) && array_key_exists('label', $optValue)) {
            $normalizedOptions[(string) $optValue['value']] = (string) $optValue['label'];
        } else {
            $normalizedOptions[(string) $optKey] = (string) $optValue;
        }
    }

    $rawOld = old($dotName, $value);
    if ($rawOld instanceof \BackedEnum) {
        $rawOld = $rawOld->value;
    }

    $selectedValues = $multiple
        ? collect(is_iterable($rawOld) ? $rawOld : ($rawOld !== null ? [$rawOld] : []))->map(fn ($v) => (string) $v)->all()
        : ($rawOld !== null ? (string) $rawOld : '');

    $selectClasses = implode(' ', array_filter([
        'ui-control',
        $hasError ? 'ui-control-error' : null,
    ]));
@endphp

<x-form.group :name="$name" :id="$inputId" :label="$label" :required="$required" :help="$help" :bag="$bag">
    @if ($searchable && ! $multiple)
        <div
            x-data="searchableSelect({
                selected: @js($selectedValues),
                options: @js($normalizedOptions),
                placeholder: @js($placeholder ?? '-- Pilih --'),
                lookupUrl: @js($lookupUrl),
            })"
            @click.outside="open = false"
            class="relative"
        >
            <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" :value="selected">

            <button
                type="button"
                @click="if (! {{ $disabled ? 'true' : 'false' }}) open = ! open"
                class="{{ $selectClasses }} pl-9 flex items-center justify-between text-left cursor-pointer"
                @if ($disabled) disabled @endif
            >
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-on-surface-muted">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4" />
                </span>
                <span x-text="selectedLabel" :class="selected === '' ? 'text-on-surface-muted' : 'text-on-surface-card'" class="truncate"></span>
                <x-heroicon-o-chevron-up-down class="w-4 h-4 text-on-surface-muted shrink-0" />
            </button>

            <div
                x-cloak
                x-show="open"
                x-transition
                class="absolute z-30 mt-1.5 w-full bg-surface-card border border-outline rounded-ui-lg shadow-lg overflow-hidden"
            >
                <div class="p-2 border-b border-outline bg-surface-subtle relative">
                    <input
                        type="search"
                        x-model="search"
                        @input.debounce.300ms="onSearch()"
                        placeholder="Cari..."
                        class="w-full px-2.5 py-1.5 pr-8 text-body-sm bg-surface-card border border-outline-strong rounded-ui-sm text-on-surface-card placeholder:text-on-surface-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                    >
                    <x-heroicon-o-arrow-path x-cloak x-show="loading" class="w-4 h-4 animate-spin text-primary absolute right-4 top-1/2 -translate-y-1/2" />
                </div>

                <ul class="max-h-56 overflow-y-auto py-1 text-body-sm">
                    @if ($placeholder !== null && ! $required)
                        <li>
                            <button
                                type="button"
                                @click="choose('')"
                                class="w-full px-3 py-1.5 text-left text-on-surface-muted hover:bg-surface-subtle cursor-pointer"
                            >
                                {{ $placeholder }}
                            </button>
                        </li>
                    @endif
                    <template x-for="[val, text] in filtered" :key="val">
                        <li>
                            <button
                                type="button"
                                @click="choose(val, text)"
                                class="w-full px-3 py-1.5 text-left hover:bg-surface-subtle flex items-center justify-between cursor-pointer transition-colors"
                                :class="selected === val ? 'bg-primary-container text-on-primary-container font-medium' : 'text-on-surface-card'"
                            >
                                <span x-text="text" class="truncate"></span>
                                <x-heroicon-o-check x-show="selected === val" class="w-4 h-4 text-primary shrink-0" />
                            </button>
                        </li>
                    </template>
                    <li x-show="! loading && filtered.length === 0" class="px-3 py-2 text-body-sm text-on-surface-muted text-center">
                        Tidak ditemukan
                    </li>
                </ul>
            </div>
        </div>
    @else
        <select
            name="{{ $multiple && ! str_ends_with($name, '[]') ? $name . '[]' : $name }}"
            id="{{ $inputId }}"
            @if ($multiple) multiple @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->merge(['class' => $selectClasses]) }}
        >
            @if (! $multiple && $placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif

            @foreach ($normalizedOptions as $optKey => $optLabel)
                @php
                    $isSelected = $multiple
                        ? in_array((string) $optKey, $selectedValues, true)
                        : ((string) $optKey === $selectedValues);
                @endphp
                <option value="{{ $optKey }}" @selected($isSelected)>
                    {{ $optLabel }}
                </option>
            @endforeach
        </select>
    @endif
</x-form.group>
