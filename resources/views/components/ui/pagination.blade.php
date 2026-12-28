@props([
    'paginator' => null,
    'perPageOptions' => null,
])

@php
    $options = $perPageOptions ?? (array) config('crud.pagination.per_page_options', [10, 15, 25, 50, 100]);
    $currentPerPage = $paginator && method_exists($paginator, 'perPage') ? (int) $paginator->perPage() : 15;
    if (! in_array($currentPerPage, $options, true)) {
        $options[] = $currentPerPage;
        sort($options);
    }

    $currentPage = $paginator?->currentPage() ?? 1;
    $lastPage = $paginator?->lastPage() ?? 1;

    $pages = [];
    if ($lastPage <= 7) {
        $pages = range(1, max(1, $lastPage));
    } else {
        $pages = [1];
        $start = max(2, $currentPage - 1);
        $end = min($lastPage - 1, $currentPage + 1);
        if ($start > 2) {
            $pages[] = '...';
        }
        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }
        if ($end < $lastPage - 1) {
            $pages[] = '...';
        }
        $pages[] = $lastPage;
    }
@endphp

@if ($paginator && $paginator->total() > 0)
    <div {{ $attributes->merge(['class' => 'px-3.5 sm:px-gutter-md py-gutter-md border-t border-outline bg-surface-card flex flex-col sm:flex-row sm:items-center sm:justify-between gap-gutter-md']) }}>
        <p class="font-body text-body-sm text-on-surface-muted tabular-nums">
            Menampilkan
            <span class="font-medium text-on-surface-card">{{ $paginator->firstItem() ?? 0 }}</span>–<span class="font-medium text-on-surface-card">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-medium text-on-surface-card">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-gutter-sm sm:gap-gutter-md w-full sm:w-auto">
            <select
                x-data="perPageSelect"
                @change="change($event)"
                aria-label="Jumlah data per halaman"
                class="h-8 px-2.5 text-body-sm bg-surface-card border border-outline-strong rounded-ui text-on-surface-card focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 tabular-nums cursor-pointer"
            >
                @foreach ($options as $opt)
                    <option value="{{ $opt }}" @selected($currentPerPage === (int) $opt)>{{ $opt }} / halaman</option>
                @endforeach
            </select>

            @if ($paginator->hasPages())
                <nav aria-label="Navigasi halaman" class="flex items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span class="w-8 h-8 flex items-center justify-center rounded-ui border border-outline bg-surface-card text-on-surface-muted opacity-50 cursor-not-allowed">
                            <x-heroicon-o-chevron-left class="w-4 h-4" />
                        </span>
                    @else
                        <a
                            href="{{ $paginator->previousPageUrl() }}"
                            aria-label="Halaman sebelumnya"
                            class="w-8 h-8 flex items-center justify-center rounded-ui border border-outline bg-surface-card text-on-surface-subtle hover:bg-surface-subtle transition-colors"
                        >
                            <x-heroicon-o-chevron-left class="w-4 h-4" />
                        </a>
                    @endif

                    @foreach ($pages as $page)
                        @if ($page === '...')
                            <span class="px-1.5 text-body-sm text-on-surface-muted">...</span>
                        @elseif ((int) $page === $currentPage)
                            <span
                                aria-current="page"
                                class="w-8 h-8 flex items-center justify-center rounded-ui bg-primary text-on-primary font-label text-label-md tabular-nums"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ $paginator->url((int) $page) }}"
                                class="w-8 h-8 flex items-center justify-center rounded-ui border border-outline bg-surface-card text-on-surface-subtle hover:bg-surface-subtle font-body text-body-sm tabular-nums transition-colors"
                            >
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <a
                            href="{{ $paginator->nextPageUrl() }}"
                            aria-label="Halaman berikutnya"
                            class="w-8 h-8 flex items-center justify-center rounded-ui border border-outline bg-surface-card text-on-surface-subtle hover:bg-surface-subtle transition-colors"
                        >
                            <x-heroicon-o-chevron-right class="w-4 h-4" />
                        </a>
                    @else
                        <span class="w-8 h-8 flex items-center justify-center rounded-ui border border-outline bg-surface-card text-on-surface-muted opacity-50 cursor-not-allowed">
                            <x-heroicon-o-chevron-right class="w-4 h-4" />
                        </span>
                    @endif
                </nav>
            @endif
        </div>
    </div>
@endif
