@php
    use App\Enums\ProjectRole;

    $breadcrumbs = [
        ['label' => 'Beranda', 'url' => url('/')],
        ['label' => $isPortalAdmin ? 'Portal SSO & Ringkasan' : 'Aplikasi Saya'],
    ];
@endphp

<x-layout.app :title="$isPortalAdmin ? 'Dashboard Portal SSO' : 'Aplikasi Saya'" :sidebar-items="$sidebarItems" :breadcrumbs="$breadcrumbs">
    <x-ui.page-header
        :title="$isPortalAdmin ? 'Portal SSO & Ringkasan Operasional' : 'Aplikasi Terhubung SSO'"
        :subtitle="$isPortalAdmin ? 'Luncurkan aplikasi terhubung atau kelola pengguna, project, dan hak akses terpusat.' : 'Pilih aplikasi yang diizinkan untuk masuk otomatis tanpa memasukkan kata sandi ulang.'"
    >
        <x-slot:actions>
            @if (app()->isLocal() && \Illuminate\Support\Facades\Route::has('dev.components'))
                <x-ui.button :href="route('dev.components')" variant="outline" icon="heroicon-o-square-3-stack-3d">
                    Component Showcase
                </x-ui.button>
            @endif

            @if ($primaryCreateUrl)
                <x-ui.button :href="$primaryCreateUrl" variant="primary" icon="heroicon-o-plus">
                    Tambah Data
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    {{-- SSO App Launcher --}}
    <section aria-label="Daftar aplikasi SSO" class="space-y-gutter-md">
        <div class="flex items-center justify-between gap-gutter-md">
            <h2 class="font-title text-title-lg text-on-surface-card">
                Aplikasi Anda ({{ $authorizedApps->count() }})
            </h2>
            <span class="font-body text-body-sm text-on-surface-muted">
                Masuk otomatis via one-time SSO code
            </span>
        </div>

        @if ($authorizedApps->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="Belum ada aplikasi yang diizinkan"
                    description="Akun Anda belum memiliki hak akses ke aplikasi project mana pun. Hubungi Portal Administrator untuk mendapatkan akses."
                />
            </x-ui.card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter-lg">
                @foreach ($authorizedApps as $access)
                    @php
                        $project = $access->project;
                        $roleLabel = $access->role instanceof ProjectRole ? $access->role->label() : (string) $access->role;
                        $host = (string) parse_url((string) $project->base_url, PHP_URL_HOST);
                        $port = parse_url((string) $project->base_url, PHP_URL_PORT);
                        $domainLabel = $host !== '' ? ($port ? "{$host}:{$port}" : $host) : (string) $project->base_url;
                    @endphp
                    <article class="bg-surface-card border border-outline rounded-ui-lg shadow-sm p-gutter-xl flex flex-col justify-between gap-gutter-lg hover:border-primary/40 transition-colors">
                        <div class="flex flex-col gap-gutter-md">
                            <div class="flex items-start justify-between gap-gutter-md">
                                <span class="w-11 h-11 rounded-ui-lg bg-primary-container text-primary flex items-center justify-center shrink-0">
                                    <x-ui.icon :name="$project->icon" class="w-6 h-6" />
                                </span>
                                <x-ui.badge variant="info">{{ $roleLabel }}</x-ui.badge>
                            </div>

                            <div class="flex flex-col gap-gutter-xs">
                                <h3 class="font-headline text-headline-md text-on-surface-card">{{ $project->name }}</h3>
                                <p class="font-mono text-mono-sm text-on-surface-muted truncate">{{ $domainLabel }}</p>
                                @if ($project->description)
                                    <p class="font-body text-body-sm text-on-surface-subtle line-clamp-2 mt-1">
                                        {{ $project->description }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="pt-gutter-md border-t border-outline flex items-center justify-between gap-gutter-sm">
                            <span class="font-mono text-[11px] text-on-surface-muted truncate">{{ $project->slug }}</span>
                            <x-ui.button
                                :href="route('sso.launch', $project->slug)"
                                variant="primary"
                                size="sm"
                                icon="heroicon-o-arrow-top-right-on-square"
                            >
                                Buka Aplikasi
                            </x-ui.button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    @if ($isPortalAdmin)
        {{-- KPI Metric Cards --}}
        <section aria-label="Metrik operasional utama" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-lg items-stretch">
            @foreach ($widgets as $widget)
                <x-ui.stat-card
                    :label="$widget['label']"
                    :value="$widget['count']"
                    :badge="$widget['badge']"
                    :badge-variant="$widget['badgeVariant']"
                    :icon="$widget['icon']"
                    :icon-variant="$widget['variant']"
                    :href="$widget['indexUrl']"
                    :create-href="$widget['createUrl']"
                    :create-text="$widget['createUrl'] ? '+ Tambah ' . $widget['singular'] : null"
                />
            @endforeach
        </section>

        {{-- 2-Column Main Asymmetric Grid (2/3 Chart + 1/3 Audit Feed) --}}
        <section aria-label="Analitik dan log audit" class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-xl items-stretch">
            <x-dashboard.activity-chart :series7d="$series7d" :series30d="$series30d" />
            <x-dashboard.audit-feed :logs="$auditLogs" />
        </section>
    @endif
</x-layout.app>
