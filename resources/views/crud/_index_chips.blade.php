@php
    use App\Enums\FieldType;

    $filterableFields = $definition->filterableFields();
    $activeChips = [];
    $searchTerm = request('search');

    if ($searchTerm !== null && $searchTerm !== '') {
        $queryWithoutSearch = request()->query();
        unset($queryWithoutSearch['search'], $queryWithoutSearch['page']);
        $activeChips[] = [
            'label' => 'Cari: "' . $searchTerm . '"',
            'clearUrl' => route($namePrefix . 'index', $queryWithoutSearch),
        ];
    }

    foreach ($filterableFields as $filterField) {
        $filterVal = request()->input("filter.{$filterField->name}");
        if ($filterVal === null || $filterVal === '') {
            continue;
        }

        if ($filterField->type === FieldType::Switch || $filterField->type === FieldType::Checkbox) {
            $displayFilterVal = $filterVal === '1' ? 'Aktif' : 'Nonaktif';
        } elseif ($filterField->type === FieldType::Select) {
            $opts = $filterField->relation !== null
                ? ($relationOptions[$filterField->name] ?? [])
                : $filterField->options;
            $displayFilterVal = $opts[$filterVal] ?? $filterVal;
        } else {
            $displayFilterVal = $filterVal;
        }

        $queryWithoutFilter = request()->query();
        if (isset($queryWithoutFilter['filter']) && is_array($queryWithoutFilter['filter'])) {
            unset($queryWithoutFilter['filter'][$filterField->name]);
            if ($queryWithoutFilter['filter'] === []) {
                unset($queryWithoutFilter['filter']);
            }
        }
        unset($queryWithoutFilter['page']);

        $activeChips[] = [
            'label' => $filterField->label . ': ' . $displayFilterVal,
            'clearUrl' => route($namePrefix . 'index', $queryWithoutFilter),
        ];
    }

    $resetUrl = route($namePrefix . 'index', $showingTrashed ? ['trashed' => 1] : []);
@endphp

@if ($activeChips !== [])
    <div class="flex flex-wrap items-center gap-2">
        <span class="font-label text-label-md text-on-surface-muted mr-1">Filter aktif:</span>
        @foreach ($activeChips as $chip)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-primary-container text-on-primary-container border border-primary/20 font-label text-label-md">
                <span>{{ $chip['label'] }}</span>
                <a
                    href="{{ $chip['clearUrl'] }}"
                    aria-label="Hapus {{ $chip['label'] }}"
                    class="hover:text-on-surface transition-colors"
                >
                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                </a>
            </span>
        @endforeach

        <a
            href="{{ $resetUrl }}"
            class="font-label text-label-md text-primary hover:text-primary-hover hover:underline ml-1"
        >
            Reset semua
        </a>
    </div>
@endif
