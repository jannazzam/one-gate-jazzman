@php
    use App\Support\Crud\Formatters;

    $breadcrumbs = [
        ['label' => 'Beranda', 'url' => url('/')],
        ['label' => 'Profil Saya'],
    ];
@endphp

<x-layout.app title="Profil Saya" :breadcrumbs="$breadcrumbs">
    <x-ui.page-header
        title="Profil Saya"
        subtitle="Kelola identitas akun SSO, username, dan pembaruan kata sandi Anda."
    >
        @if (\Illuminate\Support\Facades\Route::has('logout'))
            <x-slot:actions>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="outline" icon="heroicon-o-arrow-right-start-on-rectangle">
                        Keluar
                    </x-ui.button>
                </form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-xl items-start">
        {{-- Left 1/3 Profile Card --}}
        <aside class="lg:col-span-1 bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden">
            {{-- Solid Deep Pine (#16332B) Header Strip --}}
            <div class="h-24 bg-sidebar-active border-b border-sidebar-border"></div>

            <div class="px-4 sm:px-gutter-xl pb-gutter-xl flex flex-col gap-gutter-lg">
                <div class="flex flex-col gap-gutter-md">
                    <div class="-mt-8 w-16 h-16 rounded-full bg-primary text-on-primary ring-4 ring-surface-card flex items-center justify-center shrink-0">
                        <span class="font-headline text-headline-md">
                            {{ strtoupper(substr((string) $user->name, 0, 1)) }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-gutter-xs">
                        <div class="flex flex-wrap items-center gap-gutter-sm">
                            <h2 class="font-title text-title-lg text-on-surface-card">{{ $user->name }}</h2>
                            <x-ui.badge :variant="$user->is_portal_admin ? 'success' : 'info'">
                                {{ $user->is_portal_admin ? 'Portal Admin' : 'Pengguna SSO' }}
                            </x-ui.badge>
                        </div>
                        @if ($user->username)
                            <p class="font-mono text-mono-sm text-primary truncate">{{ '@' . $user->username }}</p>
                        @endif
                        <p class="font-body text-body-sm text-on-surface-muted truncate">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="pt-gutter-md border-t border-outline flex flex-col gap-gutter-xs">
                    <span class="font-label text-label-md text-on-surface-muted">UUID Pengguna</span>
                    <div class="px-gutter-md py-gutter-sm rounded-ui bg-surface-subtle border border-outline">
                        <span class="font-mono text-mono-sm text-on-surface-card break-all">{{ $user->getKey() }}</span>
                    </div>
                </div>

                <div class="pt-gutter-md border-t border-outline flex items-center justify-between gap-gutter-sm">
                    <span class="font-label text-label-md text-on-surface-muted">Tanggal Bergabung</span>
                    <span class="font-body text-body-sm text-on-surface-card tabular-nums">
                        {{ Formatters::date($user->created_at) }}
                    </span>
                </div>
            </div>
        </aside>

        {{-- Right 2/3 Form Card: Informasi Akun --}}
        <section class="lg:col-span-2">
            <x-ui.card title="Informasi Akun" :padding="false">
                <x-form.form :action="route('profile.update')" method="PUT" class="space-y-0">
                    <div class="p-4 sm:p-gutter-xl flex flex-col gap-gutter-lg">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg">
                            <x-form.input
                                name="name"
                                label="Nama Lengkap"
                                :value="$user->name"
                                required
                            />
                            <x-form.input
                                name="username"
                                label="Username"
                                :value="$user->username"
                                autocomplete="username"
                                required
                            />
                            <div class="md:col-span-2">
                                <x-form.input
                                    name="email"
                                    type="email"
                                    label="Alamat Email"
                                    :value="$user->email"
                                    required
                                />
                            </div>
                        </div>

                        <div class="pt-gutter-lg border-t border-outline flex flex-col gap-gutter-lg">
                            <div class="flex flex-col gap-gutter-xs">
                                <h3 class="font-title text-title-sm text-on-surface-card">Pembaruan Kata Sandi (Opsional)</h3>
                                <p class="font-body text-body-sm text-on-surface-muted">
                                    Kosongkan kolom di bawah jika Anda tidak ingin mengubah kata sandi saat ini.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg">
                                <x-form.input
                                    name="password"
                                    type="password"
                                    label="Kata Sandi Baru"
                                    placeholder="Minimal 8 karakter"
                                    autocomplete="new-password"
                                    :toggleable="true"
                                />
                                <x-form.input
                                    name="password_confirmation"
                                    type="password"
                                    label="Konfirmasi Kata Sandi Baru"
                                    placeholder="Ulangi kata sandi baru"
                                    autocomplete="new-password"
                                    :toggleable="true"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="px-4 sm:px-gutter-xl py-gutter-md sm:py-gutter-lg bg-surface-subtle border-t border-outline flex items-center justify-end gap-gutter-md">
                        <x-ui.button type="submit" variant="primary" icon="heroicon-o-check" class="w-full sm:w-auto px-gutter-xl justify-center">
                            Simpan Perubahan
                        </x-ui.button>
                    </div>
                </x-form.form>
            </x-ui.card>
        </section>
    </div>
</x-layout.app>
