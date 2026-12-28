@php
    use App\Enums\FieldType;
    use Illuminate\Support\Str;

    $breadcrumbs = array_values(array_filter([
        ['label' => 'Beranda', 'url' => url('/')],
        $definition->group ? ['label' => $definition->group] : null,
        ['label' => $definition->pluralLabel],
    ]));

    $indexFields = $definition->indexFields();
    $tableColumns = collect($indexFields)->mapWithKeys(static fn ($f): array => [$f->name => $f->label])->all();
    $filterableFields = $definition->filterableFields();
    $rowIds = $records->getCollection()->map(static fn ($item): string => (string) $item->getKey())->values()->all();
    $stats = $summary ?? [
        'total' => $records->total(),
        'secondLabel' => 'Ditampilkan',
        'secondValue' => $records->count(),
        'trashed' => 0,
    ];
@endphp

<x-layout.app :title="$definition->pluralLabel" :sidebar-items="$sidebarItems" :breadcrumbs="$breadcrumbs">
    <div class="space-y-gutter-xl">
        <x-ui.page-header
            :title="$definition->pluralLabel"
            :subtitle="$showingTrashed ? 'Menampilkan data yang berada di tempat sampah.' : 'Kelola daftar, pencarian, filter, dan ekspor data ' . Str::lower($definition->pluralLabel) . '.'"
        >
            <x-slot:actions>
                @if (! $showingTrashed && $definition->allowsAction('export'))
                    <x-ui.button
                        :href="route($namePrefix . 'export', request()->query())"
                        variant="outline"
                        icon="heroicon-o-arrow-down-tray"
                        data-export-link
                    >
                        Ekspor CSV
                    </x-ui.button>
                @endif

                @if ($definition->usesSoftDeletes)
                    @if ($showingTrashed)
                        <x-ui.button :href="route($namePrefix . 'index')" variant="outline" icon="heroicon-o-arrow-left">
                            Kembali ke Data Aktif
                        </x-ui.button>
                    @else
                        <x-ui.button :href="route($namePrefix . 'index', ['trashed' => 1])" variant="outline" icon="heroicon-o-trash">
                            Sampah ({{ $stats['trashed'] }})
                        </x-ui.button>
                    @endif
                @endif

                @if (! $showingTrashed && $definition->allowsAction('create'))
                    <x-ui.button :href="route($namePrefix . 'create')" variant="primary" icon="heroicon-o-plus">
                        Tambah {{ $definition->label }}
                    </x-ui.button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Compact 3-Card Mini Summary Strip --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg">
            <x-ui.stat-card
                :compact="true"
                :label="'Total ' . $definition->pluralLabel"
                :value="number_format((int) $stats['total'])"
                :icon="$definition->icon ?? 'heroicon-o-squares-2x2'"
                icon-variant="emerald"
            />
            <x-ui.stat-card
                :compact="true"
                :label="$stats['secondLabel']"
                :value="number_format((int) $stats['secondValue'])"
                icon="heroicon-o-check-circle"
                icon-variant="deep-pine"
            />
            <x-ui.stat-card
                :compact="true"
                :label="$definition->usesSoftDeletes ? 'Di Tempat Sampah' : 'Halaman Ini'"
                :value="number_format((int) ($definition->usesSoftDeletes ? $stats['trashed'] : $records->count()))"
                :icon="$definition->usesSoftDeletes ? 'heroicon-o-trash' : 'heroicon-o-document-text'"
                icon-variant="amber"
            />
        </section>

        {{-- Unified Rich Data Table Card --}}
        <x-ui.table
            :columns="$tableColumns"
            :storage-key="'crud_cols_' . $definition->slug"
            :row-ids="$rowIds"
        >
            @if ($definition->searchable || $filterableFields !== [])
                <x-slot:toolbar>
                    <x-ui.search-bar
                        :action="route($namePrefix . 'index')"
                        :placeholder="'Cari ' . Str::lower($definition->pluralLabel) . '...'"
                    >
                        <x-slot:filters>
                            @foreach ($filterableFields as $filterField)
                                @php($filterVal = request()->input("filter.{$filterField->name}"))
                                @if ($filterField->type === FieldType::Switch || $filterField->type === FieldType::Checkbox)
                                    <select
                                        name="filter[{{ $filterField->name }}]"
                                        aria-label="Filter {{ $filterField->label }}"
                                        class="w-full sm:w-auto h-9 rounded-ui border border-outline-strong bg-surface-card px-3 text-body-sm text-on-surface-card focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 cursor-pointer"
                                    >
                                        <option value="">{{ $filterField->label }}: Semua</option>
                                        <option value="1" @selected($filterVal === '1')>Aktif</option>
                                        <option value="0" @selected($filterVal === '0')>Nonaktif</option>
                                    </select>
                                @elseif ($filterField->type === FieldType::Select)
                                    @php($opts = $filterField->relation !== null ? ($relationOptions[$filterField->name] ?? []) : $filterField->options)
                                    <select
                                        name="filter[{{ $filterField->name }}]"
                                        aria-label="Filter {{ $filterField->label }}"
                                        class="w-full sm:w-auto h-9 rounded-ui border border-outline-strong bg-surface-card px-3 text-body-sm text-on-surface-card focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 cursor-pointer"
                                    >
                                        <option value="">{{ $filterField->label }}: Semua</option>
                                        @foreach ($opts as $optKey => $optLabel)
                                            <option value="{{ $optKey }}" @selected((string) $filterVal === (string) $optKey)>{{ $optLabel }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            @endforeach
                        </x-slot:filters>
                    </x-ui.search-bar>
                </x-slot:toolbar>
            @endif

            <x-slot:chips>
                @include('crud._index_chips')
            </x-slot:chips>

            <x-slot:results>
                @include('crud._index_results')
            </x-slot:results>
        </x-ui.table>
    </div>

    <x-ui.confirm-dialog />
</x-layout.app>
