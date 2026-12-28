@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => 'Tulis konten di sini...',
    'minHeight' => '220px',
    'required' => false,
    'disabled' => false,
    'help' => null,
    'bag' => 'default',
])

@php
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $inputId = $id ?? trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $hasError = isset($errors) && $errors->getBag($bag)->has($dotName);
    $resolvedValue = (string) old($dotName, $value ?? '');

    $shellClasses = implode(' ', [
        'rounded-ui border bg-surface-card overflow-hidden transition-colors shadow-2xs',
        $hasError
            ? 'border-crimson focus-within:border-crimson focus-within:ring-2 focus-within:ring-crimson/20'
            : 'border-outline-strong focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20',
        $disabled ? 'opacity-65 bg-surface-subtle' : '',
    ]);
@endphp

<x-form.group :name="$name" :id="$inputId" :label="$label" :required="$required" :help="$help" :bag="$bag">
    <div
        x-data="wysiwygEditor({
            initialValue: @js($resolvedValue),
            disabled: @js((bool) $disabled),
        })"
        class="{{ $shellClasses }}"
    >
        <textarea
            x-ref="input"
            name="{{ $name }}"
            id="{{ $inputId }}"
            x-model="content"
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" @endif
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
        >{{ $resolvedValue }}</textarea>

        {{-- Toolbar --}}
        <div
            role="toolbar"
            aria-label="Pemformatan teks"
            class="bg-surface-subtle border-b border-outline px-2.5 py-2 flex flex-wrap items-center justify-between gap-1.5"
        >
            <div class="flex flex-wrap items-center gap-1">
                {{-- Block Headings --}}
                <button
                    type="button"
                    @click="toggleBlock('p')"
                    :disabled="sourceMode || disabled"
                    :class="active.block === 'p' ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn font-label text-xs"
                    title="Paragraf"
                    aria-label="Paragraf"
                >
                    P
                </button>
                <button
                    type="button"
                    @click="toggleBlock('h2')"
                    :disabled="sourceMode || disabled"
                    :class="active.block === 'h2' ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn font-label text-xs font-bold"
                    title="Judul 2"
                    aria-label="Judul 2"
                >
                    H2
                </button>
                <button
                    type="button"
                    @click="toggleBlock('h3')"
                    :disabled="sourceMode || disabled"
                    :class="active.block === 'h3' ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn font-label text-xs font-semibold"
                    title="Judul 3"
                    aria-label="Judul 3"
                >
                    H3
                </button>

                <span class="w-px h-5 bg-outline mx-1" aria-hidden="true"></span>

                {{-- Inline Formatting --}}
                <button
                    type="button"
                    @click="exec('bold')"
                    :disabled="sourceMode || disabled"
                    :class="active.bold ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn font-bold text-sm"
                    title="Tebal (Ctrl+B)"
                    aria-label="Tebal"
                >
                    B
                </button>
                <button
                    type="button"
                    @click="exec('italic')"
                    :disabled="sourceMode || disabled"
                    :class="active.italic ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn italic font-serif text-sm"
                    title="Miring (Ctrl+I)"
                    aria-label="Miring"
                >
                    I
                </button>
                <button
                    type="button"
                    @click="exec('underline')"
                    :disabled="sourceMode || disabled"
                    :class="active.underline ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn underline text-sm"
                    title="Garis Bawah (Ctrl+U)"
                    aria-label="Garis bawah"
                >
                    U
                </button>
                <button
                    type="button"
                    @click="exec('strikeThrough')"
                    :disabled="sourceMode || disabled"
                    :class="active.strikeThrough ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn line-through text-sm"
                    title="Coret"
                    aria-label="Coret"
                >
                    S
                </button>

                <span class="w-px h-5 bg-outline mx-1" aria-hidden="true"></span>

                {{-- Lists & Quote --}}
                <button
                    type="button"
                    @click="exec('insertUnorderedList')"
                    :disabled="sourceMode || disabled"
                    :class="active.insertUnorderedList ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn"
                    title="Daftar Poin"
                    aria-label="Daftar poin"
                >
                    <x-heroicon-o-list-bullet class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="exec('insertOrderedList')"
                    :disabled="sourceMode || disabled"
                    :class="active.insertOrderedList ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn"
                    title="Daftar Bernomor"
                    aria-label="Daftar bernomor"
                >
                    <x-heroicon-o-numbered-list class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="toggleBlock('blockquote')"
                    :disabled="sourceMode || disabled"
                    :class="active.block === 'blockquote' ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn font-serif text-base font-bold"
                    title="Kutipan"
                    aria-label="Kutipan"
                >
                    &ldquo;
                </button>

                <span class="w-px h-5 bg-outline mx-1" aria-hidden="true"></span>

                {{-- Link & Clean --}}
                <button
                    type="button"
                    @click="openLinkBar()"
                    :disabled="sourceMode || disabled"
                    :class="linkOpen ? 'wysiwyg-toolbar-btn-active' : ''"
                    class="wysiwyg-toolbar-btn"
                    title="Sisipkan Tautan"
                    aria-label="Sisipkan tautan"
                >
                    <x-heroicon-o-link class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="clearFormatting()"
                    :disabled="sourceMode || disabled"
                    class="wysiwyg-toolbar-btn font-label text-xs"
                    title="Hapus Format"
                    aria-label="Hapus format"
                >
                    T<sub class="text-[9px]">&times;</sub>
                </button>

                <span class="w-px h-5 bg-outline mx-1 hidden sm:inline-block" aria-hidden="true"></span>

                {{-- Undo / Redo --}}
                <button
                    type="button"
                    @click="exec('undo')"
                    :disabled="sourceMode || disabled"
                    class="wysiwyg-toolbar-btn hidden sm:inline-flex"
                    title="Urungkan"
                    aria-label="Urungkan"
                >
                    <x-heroicon-o-arrow-uturn-left class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="exec('redo')"
                    :disabled="sourceMode || disabled"
                    class="wysiwyg-toolbar-btn hidden sm:inline-flex"
                    title="Ulangi"
                    aria-label="Ulangi"
                >
                    <x-heroicon-o-arrow-uturn-right class="w-4 h-4" />
                </button>
            </div>

            {{-- Source HTML Mode Toggle --}}
            <button
                type="button"
                @click="toggleSource()"
                :disabled="disabled"
                :class="sourceMode ? 'wysiwyg-toolbar-btn-active' : ''"
                class="wysiwyg-toolbar-btn font-mono text-mono-sm gap-1 px-2.5"
                title="Mode HTML"
                aria-label="Toggle mode HTML"
            >
                <x-heroicon-o-code-bracket class="w-4 h-4" />
                <span class="hidden sm:inline">HTML</span>
            </button>
        </div>

        {{-- Inline Link Input Popover --}}
        <div
            x-cloak
            x-show="linkOpen"
            x-transition
            class="px-3 py-2 bg-primary-container/45 border-b border-outline flex flex-wrap items-center gap-2"
        >
            <input
                x-ref="linkInput"
                type="url"
                x-model="linkUrl"
                @keydown.enter.prevent="applyLink()"
                @keydown.escape.prevent="linkOpen = false"
                placeholder="https://contoh.com"
                class="flex-1 min-w-[180px] h-8 px-2.5 text-body-sm bg-surface-card border border-outline-strong rounded-ui-sm text-on-surface-card placeholder:text-on-surface-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
            >
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    @click="applyLink()"
                    class="h-8 px-3 rounded-ui-sm bg-primary hover:bg-primary-hover text-on-primary font-label text-label-md transition-colors cursor-pointer"
                >
                    Terapkan
                </button>
                <button
                    type="button"
                    @click="removeLink()"
                    class="h-8 px-2.5 rounded-ui-sm bg-surface-card hover:bg-crimson-container/50 text-crimson border border-outline font-label text-label-md transition-colors cursor-pointer"
                >
                    Hapus
                </button>
                <button
                    type="button"
                    @click="linkOpen = false"
                    class="h-8 px-2 rounded-ui-sm text-on-surface-muted hover:text-on-surface-card hover:bg-surface-card transition-colors cursor-pointer"
                    aria-label="Tutup panel tautan"
                >
                    <x-heroicon-o-x-mark class="w-4 h-4" />
                </button>
            </div>
        </div>

        {{-- Visual Rich-Text Canvas --}}
        <div
            x-show="! sourceMode"
            x-ref="editor"
            contenteditable="{{ $disabled ? 'false' : 'true' }}"
            data-placeholder="{{ $placeholder }}"
            @input="syncFromEditor()"
            @blur="syncFromEditor()"
            style="min-height: {{ $minHeight }};"
            class="p-gutter-lg wysiwyg-content focus:outline-none overflow-y-auto max-h-[480px]"
        ></div>

        {{-- Raw HTML Source Editor --}}
        <div x-cloak x-show="sourceMode" class="bg-surface-subtle/50">
            <textarea
                x-model="content"
                @input="syncFromSource()"
                @if ($disabled) disabled @endif
                style="min-height: {{ $minHeight }};"
                class="w-full p-gutter-lg font-mono text-mono-sm text-on-surface-card bg-transparent border-0 focus:ring-0 focus:outline-none resize-y"
                spellcheck="false"
            ></textarea>
        </div>

        {{-- Subtle Editor Status Footer --}}
        <div class="px-gutter-md py-1.5 bg-surface-subtle border-t border-outline flex items-center justify-between gap-2 text-on-surface-muted">
            <span class="font-mono text-mono-sm tabular-nums">
                <span x-text="wordCount"></span> kata &middot; <span x-text="charCount"></span> karakter
            </span>
            <span
                x-text="sourceMode ? 'Mode HTML' : 'Mode Visual'"
                class="font-label text-[11px] px-2 py-0.5 rounded-full bg-surface-card border border-outline text-on-surface-subtle"
            ></span>
        </div>
    </div>
</x-form.group>
