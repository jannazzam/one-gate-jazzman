@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'accept' => null,
    'required' => false,
    'disabled' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $hasError = $errors->getBag($bag)->has($dotName);
    $existingUrl = $value ? \App\Support\Crud\FileUploadHelper::url((string) $value) : null;
@endphp

<x-form.group :name="$name" :id="$inputId" :label="$label" :required="$required" :help="$help" :bag="$bag">
    <div class="space-y-gutter-sm">
        <input
            type="file"
            name="{{ $name }}"
            id="{{ $inputId }}"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($required && ! $value) required @endif
            @if ($disabled) disabled @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->merge([
                'class' => 'block w-full text-body-sm text-on-surface-subtle rounded-ui border border-outline-strong bg-surface-card p-1.5 file:mr-3 file:py-1.5 file:px-3 file:rounded-ui-sm file:border file:border-outline file:font-label file:text-label-md file:bg-surface-subtle file:text-on-surface-card hover:file:bg-emerald-container/40 cursor-pointer disabled:opacity-50',
            ]) }}
        >

        @if ($existingUrl)
            <p class="font-body text-body-sm text-on-surface-muted flex items-center gap-1.5">
                <x-heroicon-o-paper-clip class="w-4 h-4 shrink-0" />
                <span>File saat ini:</span>
                <a href="{{ $existingUrl }}" target="_blank" rel="noopener noreferrer" class="font-label text-label-md text-primary hover:text-primary-hover hover:underline truncate max-w-xs">
                    {{ basename((string) $value) }}
                </a>
            </p>
        @endif
    </div>
</x-form.group>
