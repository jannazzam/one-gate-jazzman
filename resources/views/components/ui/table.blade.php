@props([
    'columns' => [],
    'defaultHidden' => [],
    'storageKey' => null,
    'rowIds' => [],
])

@php
    $hasColumnToggle = ! empty($columns);
    $defaultVisible = array_values(array_diff(array_keys($columns), $defaultHidden));
    $hasChips = isset($chips) && trim((string) $chips) !== '';
@endphp

<div
    x-data="dataTable({
        columns: @js($columns),
        defaultVisible: @js($defaultVisible),
        storageKey: @js($storageKey),
        allIds: @js($rowIds),
    })"
    {{ $attributes->merge(['class' => 'bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden flex flex-col']) }}
>
    @if ($hasColumnToggle || isset($toolbar))
        <div class="p-3.5 sm:p-gutter-lg border-b border-outline flex flex-col gap-gutter-md bg-surface-card">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-gutter-sm sm:gap-gutter-md">
                <div class="w-full sm:w-auto flex flex-wrap items-center gap-gutter-sm flex-1 min-w-0">
                    @isset($toolbar)
                        {{ $toolbar }}
                    @endisset
                </div>

                @if ($hasColumnToggle)
                    <div class="relative self-end sm:self-auto shrink-0" @click.outside="pickerOpen = false">
                        <button
                            type="button"
                            @click="pickerOpen = ! pickerOpen"
                            class="h-9 inline-flex items-center gap-2 px-3.5 text-body-sm font-medium rounded-ui border border-outline-strong bg-surface-card text-on-surface-card hover:bg-surface-subtle shadow-2xs transition-colors cursor-pointer"
                        >
                            <x-heroicon-o-view-columns class="w-4 h-4 text-on-surface-muted" />
                            <span>Kolom (<span x-text="visibleColumns.length"></span>/{{ count($columns) }})</span>
                        </button>

                        <div
                            x-cloak
                            x-show="pickerOpen"
                            x-transition
                            class="absolute right-0 z-30 mt-1.5 w-56 bg-surface-card border border-outline rounded-ui-lg shadow-lg p-2 space-y-1"
                        >
                            <div class="px-2 py-1 flex items-center justify-between border-b border-outline mb-1">
                                <span class="font-label text-label-md text-on-surface-card">Tampilkan Kolom</span>
                                <button
                                    type="button"
                                    @click="resetColumns()"
                                    class="font-label text-label-md text-primary hover:text-primary-hover hover:underline cursor-pointer"
                                >
                                    Reset
                                </button>
                            </div>

                            <div class="max-h-60 overflow-y-auto space-y-0.5">
                                @foreach ($columns as $colKey => $colLabel)
                                    <label class="flex items-center gap-2 px-2 py-1.5 rounded-ui-sm hover:bg-surface-subtle text-body-sm text-on-surface-card cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :checked="isColumnVisible('{{ $colKey }}')"
                                            @change="toggleColumn('{{ $colKey }}')"
                                            class="h-4 w-4 rounded border-outline-strong text-primary focus:ring-primary/30"
                                        >
                                        <span class="truncate">{{ $colLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div x-ref="chips" data-table-chips @class(['hidden' => ! $hasChips])>
                @isset($chips)
                    {{ $chips }}
                @endisset
            </div>
        </div>
    @endif

    <div
        x-ref="results"
        data-table-results
        data-row-ids='@json($rowIds)'
        :class="searching ? 'opacity-60 transition-opacity' : 'transition-opacity'"
    >
        @isset($results)
            {{ $results }}
        @else
            @isset($bulkBar)
                {{ $bulkBar }}
            @endisset

            @if (isset($empty))
                {{ $empty }}
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        @isset($head)
                            <thead class="bg-surface-subtle border-b border-outline">
                                {{ $head }}
                            </thead>
                        @endisset

                        <tbody class="divide-y divide-outline bg-surface-card text-body-md text-on-surface-card">
                            {{ $slot }}
                        </tbody>
                    </table>
                </div>
            @endif

            @isset($footer)
                {{ $footer }}
            @endisset
        @endisset
    </div>
</div>
