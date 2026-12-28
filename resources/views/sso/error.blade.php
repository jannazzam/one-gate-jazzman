<x-layout.auth :title="$title ?? 'Akses SSO'">
    <div class="bg-surface-card border border-outline rounded-ui-lg shadow-sm p-section flex flex-col gap-gutter-xl">
        <div class="flex items-start gap-gutter-md">
            <span class="w-11 h-11 rounded-ui-lg bg-crimson-container text-crimson flex items-center justify-center shrink-0">
                <x-heroicon-o-shield-exclamation class="w-6 h-6" />
            </span>

            <div class="flex flex-col gap-gutter-xs">
                <h2 class="font-headline text-headline-md text-on-surface-card">{{ $title ?? 'Akses Ditolak' }}</h2>
                <p class="font-body text-body-md text-on-surface-muted">{{ $message ?? 'Anda tidak dapat melanjutkan proses otorisasi SSO.' }}</p>
            </div>
        </div>

        @if (! empty($project))
            <div class="rounded-ui bg-surface-subtle border border-outline px-gutter-md py-gutter-sm flex items-center justify-between gap-gutter-md">
                <div class="flex items-center gap-gutter-sm min-w-0">
                    <x-ui.icon :name="$project->icon" class="w-4 h-4 text-primary shrink-0" />
                    <span class="font-title text-title-sm text-on-surface-card truncate">{{ $project->name }}</span>
                </div>
                <span class="font-mono text-mono-sm text-on-surface-muted shrink-0">{{ $project->slug }}</span>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-gutter-sm pt-gutter-md border-t border-outline">
            @auth
                <x-ui.button :href="route('dashboard')" variant="primary" icon="heroicon-o-home">
                    Kembali ke Portal
                </x-ui.button>

                <x-ui.button
                    :href="route('sso.logout', ! empty($project) ? ['project' => $project->slug] : [])"
                    variant="outline"
                    icon="heroicon-o-arrow-right-start-on-rectangle"
                >
                    Keluar &amp; Ganti Akun
                </x-ui.button>
            @else
                <x-ui.button :href="route('login')" variant="primary" icon="heroicon-o-arrow-left">
                    Ke Halaman Login
                </x-ui.button>
            @endauth
        </div>
    </div>
</x-layout.auth>
