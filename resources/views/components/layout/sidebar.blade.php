@props([
    'appName' => null,
    'items' => [],
])

@php
    $resolvedAppName = $appName ?? config('crud.ui.app_name', config('app.name', 'Jazzman One Gate'));
    $groupedItems = collect($items)->groupBy(fn ($item) => $item['group'] ?? '');
    $dbDriver = strtoupper((string) config('database.default', 'mysql'));
    $laravelMajor = explode('.', app()->version())[0] ?? '13';
@endphp

{{-- Mobile backdrop --}}
<div
    x-cloak
    x-show="mobileOpen"
    x-transition.opacity
    @click="closeMobile()"
    class="fixed inset-0 z-40 bg-black/50 lg:hidden"
    aria-hidden="true"
></div>

{{-- Collapsible Left Sidebar (260px, Deep Forest Obsidian #0C1F1A) --}}
<aside
    :class="[
        mobileOpen ? 'translate-x-0' : '-translate-x-full',
        desktopOpen ? 'lg:translate-x-0' : 'lg:-translate-x-full',
    ]"
    class="fixed inset-y-0 left-0 z-50 w-[260px] bg-sidebar-bg border-r border-sidebar-border flex flex-col justify-between transition-transform duration-200 ease-out"
>
    <div class="flex flex-col min-h-0 flex-1">
        {{-- Brand Header --}}
        <div class="h-16 px-gutter-xl flex items-center justify-between border-b border-sidebar-border shrink-0">
            <a href="{{ url('/') }}" class="flex items-center gap-gutter-sm min-w-0">
                <span class="w-12 h-10 flex items-center justify-center shrink-0">
                    <img src="{{ asset('assets/images/jazzman_logo_dark.png') }}" class="w-full h-full object-contain" alt="Jann Azzam Mandiri">
                </span>
                <span class="font-title text-title-sm text-on-sidebar leading-tight truncate">{{ $resolvedAppName }}</span>
            </a>

            <div class="flex items-center gap-gutter-sm shrink-0">
                <span class="hidden lg:inline-flex font-mono text-mono-sm px-gutter-sm py-gutter-xs rounded-full bg-sidebar-active text-sidebar-accent border border-sidebar-border">v1.0</span>
                <button
                    type="button"
                    @click="close()"
                    class="p-1.5 rounded-ui text-sidebar-muted hover:text-on-sidebar hover:bg-sidebar-active transition-colors cursor-pointer"
                    title="Tutup sidebar"
                    aria-label="Tutup sidebar"
                >
                    <x-heroicon-o-chevron-left class="hidden lg:block w-4 h-4" />
                    <x-heroicon-o-x-mark class="lg:hidden w-5 h-5" />
                </button>
            </div>
        </div>

        {{-- Grouped Navigation --}}
        <nav class="flex-1 overflow-y-auto px-gutter-md py-gutter-xl space-y-gutter-xl" aria-label="Navigasi utama">
            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                @foreach ($groupedItems as $group => $groupItems)
                    <div class="flex flex-col gap-gutter-xs">
                        @if ($group !== '')
                            <p class="px-gutter-md font-label text-label-sm text-sidebar-muted uppercase">
                                {{ $group }}
                            </p>
                        @endif

                        @foreach ($groupItems as $item)
                            @php
                                $isActive = (bool) ($item['active'] ?? false);
                                $icon = $item['icon'] ?? 'heroicon-o-rectangle-stack';
                                $badge = $item['badge'] ?? null;
                            @endphp
                            <a
                                href="{{ $item['url'] ?? '#' }}"
                                @if ($isActive) aria-current="page" @endif
                                class="{{ $isActive ? 'sidebar-nav-active' : 'sidebar-nav-item' }}"
                            >
                                <span class="flex items-center gap-gutter-md min-w-0">
                                    <x-dynamic-component
                                        :component="$icon"
                                        @class([
                                            'w-5 h-5 shrink-0',
                                            'text-sidebar-accent' => $isActive,
                                        ])
                                    />
                                    <span class="font-label text-label-lg truncate">{{ $item['label'] ?? '' }}</span>
                                </span>

                                @if ($badge !== null)
                                    <span class="font-label text-label-md px-gutter-sm py-0.5 rounded-full bg-sidebar-active text-on-sidebar border border-sidebar-border tabular-nums shrink-0">
                                        {{ $badge }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </nav>
    </div>

    {{-- Sidebar Footer Card --}}
    <div class="p-gutter-lg border-t border-sidebar-border shrink-0">
        <div class="rounded-ui bg-sidebar-active border border-sidebar-border px-gutter-md py-gutter-sm flex items-center gap-gutter-sm">
            <span class="w-2 h-2 rounded-full bg-emerald shrink-0" aria-hidden="true"></span>
            <span class="font-body text-xs text-sidebar-muted whitespace-nowrap truncate">
                Sistem Aktif &middot; Siap Digunakan
            </span>
        </div>
    </div>
</aside>
