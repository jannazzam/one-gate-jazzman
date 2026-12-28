@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'accept' => 'image/*',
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
    $existingName = $value ? basename((string) $value) : null;
@endphp

<x-form.group :name="$name" :id="$inputId" :label="$label" :required="$required" :help="$help" :bag="$bag">
    <div
        x-data="imageUpload({
            initialUrl: @js($existingUrl),
            initialName: @js($existingName),
        })"
        class="space-y-gutter-md"
    >
        <label
            for="{{ $inputId }}"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="handleDrop($event)"
            :class="dragging ? 'border-primary bg-emerald-container/30' : 'border-outline-strong bg-surface-subtle/60 hover:border-primary/60 hover:bg-emerald-container/20'"
            class="rounded-ui-lg border-2 border-dashed px-gutter-lg py-gutter-xl flex flex-col items-center text-center gap-gutter-sm cursor-pointer transition-colors"
        >
            <div class="w-10 h-10 rounded-full bg-emerald-container text-primary flex items-center justify-center shrink-0">
                <x-heroicon-o-arrow-up-tray class="w-5 h-5" />
            </div>
            <div class="flex flex-col gap-gutter-xs">
                <span class="font-label text-label-lg text-on-surface-card">Unggah gambar</span>
                <span class="font-body text-body-sm text-on-surface-muted">Seret berkas ke sini atau klik untuk memilih (JPG, PNG, WEBP)</span>
            </div>

            <input
                x-ref="input"
                type="file"
                name="{{ $name }}"
                id="{{ $inputId }}"
                accept="{{ $accept }}"
                @change="handleFile($event)"
                @if ($required && ! $value) required @endif
                @if ($disabled) disabled @endif
                @if ($hasError) aria-invalid="true" @endif
                class="sr-only"
            >
        </label>

        <template x-if="previewUrl">
            <div class="flex items-center gap-gutter-md p-gutter-md rounded-ui border border-outline bg-surface-subtle">
                <img
                    :src="previewUrl"
                    alt="Pratinjau gambar"
                    class="h-20 w-20 object-cover rounded-ui border border-outline bg-surface-card shrink-0"
                >
                <div class="flex flex-col gap-gutter-xs min-w-0 flex-1">
                    <span x-text="fileName || 'Gambar tersimpan'" class="font-title text-title-sm text-on-surface-card truncate"></span>
                    <span x-show="fileSize" x-text="fileSize" class="font-mono text-mono-sm text-on-surface-muted tabular-nums"></span>
                    <button
                        type="button"
                        @click="clear()"
                        class="w-fit inline-flex items-center gap-gutter-xs text-crimson hover:underline mt-gutter-xs cursor-pointer"
                    >
                        <span class="font-label text-label-md">Hapus gambar</span>
                    </button>
                </div>
            </div>
        </template>
    </div>
</x-form.group>
