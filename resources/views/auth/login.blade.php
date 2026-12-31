@php
    $targetOptions = [];
    $targetLabels = [];

    foreach ($projects as $project) {
        $host = (string) parse_url((string) $project->base_url, PHP_URL_HOST);
        $port = parse_url((string) $project->base_url, PHP_URL_PORT);
        $domainLabel = $host !== '' ? ($port ? "{$host}:{$port}" : $host) : (string) $project->base_url;
        $projectId = (string) $project->getKey();

        $targetOptions[$projectId] = "{$project->name} ({$domainLabel})";
        $targetLabels[$projectId] = (string) $project->name;
    }

    if ($allowPortalLogin) {
        $targetOptions['__portal__'] = 'Portal Admin SSO (Kelola Project & Pengguna)';
        $targetLabels['__portal__'] = 'Portal Admin SSO';
    }
@endphp

<x-layout.auth title="Masuk">
    <div
        x-data="{
            selected: @js($selectedTarget),
            labels: @js($targetLabels),
            get submitLabel() {
                if (this.selected && this.labels[this.selected]) {
                    return 'Masuk ke ' + this.labels[this.selected];
                }

                return 'Masuk';
            }
        }"
        class="bg-surface-card border border-outline rounded-ui-lg shadow-sm p-section flex flex-col gap-gutter-xl"
    >
        {{-- Card Header --}}
        <div class="flex flex-col gap-gutter-xs">
            <h2 class="font-headline text-headline-lg text-on-surface-card">Masuk ke Portal Jazzman</h2>
            <p class="font-body text-body-md text-on-surface-muted">
                Pilih Web / Project tujuan, lalu masukkan username atau email dan kata sandi Anda.
            </p>
        </div>

        @if ($matchedProject)
            <div class="rounded-ui bg-primary-container/70 border border-primary/25 px-gutter-md py-gutter-sm flex items-center gap-gutter-sm">
                <x-ui.icon :name="$matchedProject->icon" class="w-4 h-4 text-primary shrink-0" />
                <p class="font-label text-label-md text-on-primary-container">
                    Akses diarahkan menuju: <span class="font-semibold">{{ $matchedProject->name }}</span>
                </p>
            </div>
        @endif

        {{-- Login Form --}}
        <x-form.form :action="route('login')" method="POST" class="flex flex-col gap-gutter-sm space-y-0">
            @if ($ssoState !== '')
                <input type="hidden" name="sso_state" value="{{ $ssoState }}">
            @endif

            <x-form.select
                name="target"
                label="Web / Project Tujuan"
                placeholder="-- Pilih Web / Project Tujuan --"
                :options="$targetOptions"
                :value="$selectedTarget"
                x-model="selected"
                required
            />

            <x-form.input
                name="login"
                type="text"
                label="Username atau Email"
                placeholder="budi atau nama@perusahaan.id"
                autocomplete="username"
                required
                autofocus
            />

            <x-form.input
                name="password"
                type="password"
                label="Kata Sandi"
                placeholder="Masukkan kata sandi"
                autocomplete="current-password"
                :toggleable="true"
                required
            >
                @if (\Illuminate\Support\Facades\Route::has('password.request'))
                    <x-slot:labelAction>
                        <a
                            href="{{ route('password.request') }}"
                            class="font-label text-label-md text-primary hover:text-primary-hover transition-colors"
                        >
                            Lupa kata sandi?
                        </a>
                    </x-slot:labelAction>
                @endif
            </x-form.input>

            <x-form.checkbox
                name="remember"
                label="Ingat sesi saya di portal ini"
                :include-hidden="false"
            />

            <x-ui.button type="submit" variant="primary" class="w-full py-gutter-md font-label text-label-lg">
                <span x-text="submitLabel">Masuk</span>
            </x-ui.button>
        </x-form.form>

        {{-- Register Link Footer (only when public registration is enabled) --}}
        @if (config('sso.allow_public_register', false) && \Illuminate\Support\Facades\Route::has('register'))
            <div class="pt-gutter-lg border-t border-outline text-center">
                <p class="font-body text-body-sm text-on-surface-muted">
                    Belum punya akun?
                    <a
                        href="{{ route('register') }}"
                        class="font-label text-label-lg text-primary hover:text-primary-hover ml-gutter-xs transition-colors"
                    >
                        Daftar sekarang
                    </a>
                </p>
            </div>
        @endif
    </div>
</x-layout.auth>
