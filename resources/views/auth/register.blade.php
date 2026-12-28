<x-layout.auth title="Daftar">
    <div class="bg-surface-card border border-outline rounded-ui-lg shadow-sm p-section flex flex-col gap-gutter-xl">
        <div class="flex flex-col gap-gutter-xs">
            <h2 class="font-headline text-headline-lg text-on-surface-card">Buat Akun Portal</h2>
            <p class="font-body text-body-md text-on-surface-muted">Daftarkan akun baru untuk mengakses aplikasi terhubung SSO.</p>
        </div>

        <x-form.form :action="route('register')" method="POST" class="flex flex-col gap-gutter-lg space-y-0">
            <x-form.input name="name" label="Nama Lengkap" placeholder="Budi Santoso" required autofocus />
            <x-form.input name="username" label="Username" placeholder="budi.santoso" autocomplete="username" required />
            <x-form.input name="email" type="email" label="Email" placeholder="nama@perusahaan.id" autocomplete="email" required />
            <x-form.input name="password" type="password" label="Kata Sandi" autocomplete="new-password" :toggleable="true" required />
            <x-form.input name="password_confirmation" type="password" label="Konfirmasi Kata Sandi" autocomplete="new-password" :toggleable="true" required />

            <x-ui.button type="submit" variant="primary" class="w-full py-gutter-md font-label text-label-lg">
                Daftar
            </x-ui.button>
        </x-form.form>

        <div class="pt-gutter-lg border-t border-outline text-center">
            <p class="font-body text-body-sm text-on-surface-muted">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-label text-label-lg text-primary hover:text-primary-hover ml-gutter-xs transition-colors">
                    Masuk
                </a>
            </p>
        </div>
    </div>
</x-layout.auth>
