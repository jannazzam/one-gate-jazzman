@props([
    'title' => null,
    'appName' => null,
    'sidebarItems' => [],
    'breadcrumbs' => [],
])

@php
    $resolvedAppName = $appName ?? config('crud.ui.app_name', config('app.name', 'Jazzman Workspace'));
    $pageTitle = $title ? "{$title} — {$resolvedAppName}" : $resolvedAppName;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/images/jazzman_logo (1).png') }}">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full bg-surface-muted text-on-surface font-body antialiased overflow-x-clip">
    <div
        x-data="sidebarLayout()"
        @keydown.escape.window="closeMobile()"
        @keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'b') { $event.preventDefault(); toggle(); }"
        class="min-h-screen flex bg-surface-muted overflow-x-clip"
    >
        <x-layout.sidebar :app-name="$resolvedAppName" :items="$sidebarItems">
            @isset($sidebar)
                {{ $sidebar }}
            @endisset
        </x-layout.sidebar>

        <div
            :class="desktopOpen ? 'lg:pl-[260px]' : 'lg:pl-0'"
            class="flex-1 flex flex-col min-w-0 transition-[padding] duration-200 ease-out"
        >
            <x-layout.topbar :app-name="$resolvedAppName" :breadcrumbs="$breadcrumbs">
                @isset($topbar)
                    {{ $topbar }}
                @endisset
            </x-layout.topbar>

            <main class="flex-1 px-3.5 py-4 sm:p-page-margin flex flex-col gap-gutter-lg sm:gap-gutter-xl max-w-7xl w-full mx-auto min-w-0">
                {{ $slot }}
            </main>
        </div>
    </div>

    <x-ui.page-loader />
    <x-ui.toast />
    @stack('scripts')
</body>
</html>
