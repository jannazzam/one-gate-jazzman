@php
    $projectItems = $projects->map(static function ($project): array {
        $host = (string) parse_url((string) $project->base_url, PHP_URL_HOST);
        $port = parse_url((string) $project->base_url, PHP_URL_PORT);
        $domain = $host !== '' ? ($port ? "{$host}:{$port}" : $host) : (string) $project->base_url;

        return [
            'id' => (string) $project->getKey(),
            'name' => (string) $project->name,
            'slug' => (string) $project->slug,
            'domain' => $domain,
            'description' => (string) ($project->description ?? ''),
        ];
    })->values()->all();

    $targetLabels = collect($projectItems)->pluck('name', 'id')->all();
    if ($allowPortalLogin) {
        $targetLabels['__portal__'] = 'Portal Admin SSO';
    }
@endphp

<x-layout.auth title="Masuk" max-width="max-w-lg">
    <div
        x-data="{
            selected: @js($selectedTarget),
            search: '',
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
            <h2 class="font-headline text-headline-lg text-on-surface-card">Masuk ke Portal SSO</h2>
            <p class="font-body text-body-md text-on-surface-muted">
                Pilih Web / Project tujuan terlebih dahulu, lalu masukkan username atau email dan kata sandi Anda.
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
        <x-form.form :action="route('login')" method="POST" class="flex flex-col gap-gutter-lg space-y-0">
            <input type="hidden" name="target" :value="selected">
            @if ($ssoState !== '')
                <input type="hidden" name="sso_state" value="{{ $ssoState }}">
            @endif

            {{-- Step 1: Web / Project Selector --}}
            <div class="flex flex-col gap-gutter-sm">
                <div class="flex items-center justify-between gap-2">
                    <label class="font-label text-label-lg text-on-surface-card">
                        Web / Project Tujuan <span class="text-crimson">*</span>
                    </label>
                    @if ($projects->count() > 4)
                        <input
                            type="search"
                            x-model="search"
                            placeholder="Cari aplikasi..."
                            class="w-40 px-2.5 py-1 text-body-sm rounded-ui-sm border border-outline-strong bg-surface-subtle text-on-surface-card placeholder:text-on-surface-muted focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                        >
                    @endif
                </div>

                @if ($projects->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm max-h-60 overflow-y-auto pr-0.5">
                        @foreach ($projects as $project)
                            @php
                                $host = (string) parse_url((string) $project->base_url, PHP_URL_HOST);
                                $port = parse_url((string) $project->base_url, PHP_URL_PORT);
                                $domainLabel = $host !== '' ? ($port ? "{$host}:{$port}" : $host) : (string) $project->base_url;
                                $searchKey = \Illuminate\Support\Str::lower($project->name.' '.$project->slug.' '.$domainLabel);
                            @endphp
                            <button
                                type="button"
                                x-show="search.trim() === '' || @js($searchKey).includes(search.toLowerCase().trim())"
                                @click="selected = @js((string) $project->getKey())"
                                :class="selected === @js((string) $project->getKey())
                                    ? 'border-primary bg-primary-container/50 ring-2 ring-primary/20'
                                    : 'border-outline bg-surface-subtle/50 hover:border-outline-strong hover:bg-surface-subtle'"
                                class="p-gutter-md rounded-ui border text-left transition-all cursor-pointer flex items-start gap-gutter-md"
                            >
                                <span
                                    :class="selected === @js((string) $project->getKey()) ? 'bg-primary text-on-primary' : 'bg-surface-card text-primary border border-outline'"
                                    class="w-9 h-9 rounded-ui flex items-center justify-center shrink-0 transition-colors"
                                >
                                    <x-ui.icon :name="$project->icon" class="w-4 h-4" />
                                </span>

                                <span class="flex flex-col min-w-0 flex-1">
                                    <span class="font-title text-title-sm text-on-surface-card truncate">{{ $project->name }}</span>
                                    <span class="font-mono text-[11px] text-on-surface-muted truncate">{{ $domainLabel }}</span>
                                </span>

                                <span
                                    x-cloak
                                    x-show="selected === @js((string) $project->getKey())"
                                    class="shrink-0 mt-0.5"
                                >
                                    <x-heroicon-s-check-circle class="w-4 h-4 text-primary" />
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($allowPortalLogin)
                    <button
                        type="button"
                        @click="selected = '__portal__'"
                        :class="selected === '__portal__'
                            ? 'border-primary bg-primary-container/50 ring-2 ring-primary/20'
                            : 'border-outline bg-surface-card hover:border-outline-strong hover:bg-surface-subtle'"
                        class="w-full px-gutter-md py-gutter-sm rounded-ui border text-left transition-all cursor-pointer flex items-center justify-between gap-gutter-md"
                    >
                        <span class="flex items-center gap-gutter-md min-w-0">
                            <span
                                :class="selected === '__portal__' ? 'bg-primary text-on-primary' : 'bg-sidebar-bg text-sidebar-accent'"
                                class="w-8 h-8 rounded-ui flex items-center justify-center shrink-0 transition-colors"
                            >
                                <x-heroicon-o-shield-check class="w-4 h-4" />
                            </span>
                            <span class="flex flex-col min-w-0">
                                <span class="font-label text-label-lg text-on-surface-card">Portal Admin SSO</span>
                                <span class="font-body text-xs text-on-surface-muted truncate">Kelola pengguna, master project &amp; hak akses</span>
                            </span>
                        </span>

                        <span
                            x-cloak
                            x-show="selected === '__portal__'"
                            class="shrink-0"
                        >
                            <x-heroicon-s-check-circle class="w-4 h-4 text-primary" />
                        </span>
                    </button>
                @endif

                <x-form.error name="target" />
            </div>

            {{-- Step 2: Credentials --}}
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
