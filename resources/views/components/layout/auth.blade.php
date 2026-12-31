@props([
    'title' => 'Masuk',
    'appName' => null,
    'subtitle' => 'PT. Jann Azzam Mandiri',
    'headline' => 'Satu gerbang terpusat untuk seluruh aplikasi Anda.',
    'description' => 'Kelola identitas pengguna, hak akses project, dan handshake SSO lintas aplikasi dalam satu portal aman.',
    'features' => [
        'Single Sign-On Multi-Aplikasi',
        'UUID & Audit Trail Terpadu',
        'Role-Based Access per Project',
    ],
    'maxWidth' => 'max-w-md',
])

@php
    $resolvedAppName = $appName ?? config('crud.ui.app_name', config('app.name', 'Jazzman Workspace'));
    $pageTitle = $title ? "{$title} — {$resolvedAppName}" : $resolvedAppName;
    $dbDriver = strtoupper((string) config('database.default', 'mysql'));
    $laravelMajor = explode('.', app()->version())[0] ?? '13';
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
<body class="bg-surface-muted text-on-surface font-body antialiased min-h-full">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">

        {{-- Left Architectural Panel: Deep Forest Obsidian (#0C1F1A) --}}
        <aside class="lg:col-span-5 bg-sidebar-bg arch-grid border-b lg:border-b-0 lg:border-r border-sidebar-border p-section flex flex-col justify-between gap-section">
            @isset($aside)
                {{ $aside }}
            @else
                {{-- Top Brand Badge --}}
                <div class="flex items-center justify-between gap-gutter-md">
                    <a href="{{ url('/') }}" class="flex items-center gap-gutter-md">
                        <div class="w-20 h-16 flex items-center justify-center shrink-0">
                            <img src="{{ asset('assets/images/jazzman_logo_dark.png') }}" class="w-full h-full object-contain" alt="Jann Azzam Mandiri">
                        </div>
                        <div class="flex flex-col">
                            <span class="font-title text-title-lg text-on-sidebar leading-tight">{{ $resolvedAppName }}</span>
                            <span class="font-body text-body-sm text-sidebar-muted">{{ $subtitle }}</span>
                        </div>
                    </a>
                    <span class="font-mono text-mono-sm px-gutter-sm py-gutter-xs rounded-full bg-sidebar-active text-sidebar-accent border border-sidebar-border">v1.0</span>
                </div>

                {{-- Center Value Proposition & Operational Bullets --}}
                <div class="flex flex-col gap-gutter-xl my-auto py-gutter-xl">
                    <div class="flex flex-col gap-gutter-md">
                        <h1 class="font-display text-display-md text-on-sidebar text-balance">{{ $headline }}</h1>
                        <p class="font-body text-body-md text-sidebar-muted text-pretty">{{ $description }}</p>
                    </div>

                    <ul class="flex flex-col gap-gutter-lg pt-gutter-md border-t border-sidebar-border">
                        @foreach ($features as $feature)
                            <li class="flex items-center gap-gutter-md">
                                <span class="w-8 h-8 rounded-ui bg-sidebar-active border border-sidebar-border flex items-center justify-center shrink-0 text-sidebar-accent">
                                    <x-heroicon-o-check class="w-4 h-4" />
                                </span>
                                <span class="font-title text-title-sm text-on-sidebar">{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Bottom Environment Pill --}}
                <div class="pt-gutter-lg border-t border-sidebar-border flex items-center justify-between gap-gutter-md">
                    <div class="rounded-ui bg-sidebar-active border border-sidebar-border px-gutter-md py-gutter-sm inline-flex items-center gap-gutter-sm">
                        <span class="w-2 h-2 rounded-full bg-emerald shrink-0" aria-hidden="true"></span>
                        <span class="font-mono text-mono-sm text-sidebar-muted whitespace-nowrap">
                            Portal Online &middot; PT Jann Azzam Mandiri
                        </span>
                    </div>
                    <span class="font-body text-body-sm text-sidebar-muted">&copy; {{ date('Y') }} Jazzman</span>
                </div>
            @endisset
        </aside>

        {{-- Right Canvas Panel: Mint-Alabaster (#F8FAF9) --}}
        <main class="lg:col-span-7 bg-surface-muted p-page-margin flex items-center justify-center">
            <div class="w-full {{ $maxWidth }}">
                {{ $slot }}
            </div>
        </main>
    </div>

    <x-ui.page-loader />
    <x-ui.toast />
    @stack('scripts')
</body>
</html>
