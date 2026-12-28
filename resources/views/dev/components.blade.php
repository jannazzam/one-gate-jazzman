@php
    $sidebarItems = [
        ['label' => 'Dashboard', 'url' => url('/'), 'icon' => 'heroicon-o-home', 'group' => 'Utama'],
        ['label' => 'Component Showcase', 'url' => route('dev.components'), 'icon' => 'heroicon-o-swatch', 'active' => true, 'group' => 'Developer'],
    ];

    $breadcrumbs = [
        ['label' => 'Beranda', 'url' => url('/')],
        ['label' => 'Component Showcase'],
    ];

    $categories = [
        'cat-1' => 'Elektronik',
        'cat-2' => 'Aksesoris',
        'cat-3' => 'Perlengkapan Kantor',
    ];

    $showcaseErrors = new \Illuminate\Support\ViewErrorBag();
    $showcaseErrors->put('showcase', new \Illuminate\Support\MessageBag([
        'email_error' => 'Format email tidak valid (contoh state error).',
    ]));
@endphp

<x-layout.app title="Component Showcase" :sidebar-items="$sidebarItems" :breadcrumbs="$breadcrumbs">
    <x-ui.page-header
        title="Component Showcase"
        subtitle="Pratinjau seluruh komponen UI dan form terpisah untuk Jazzman Workspace."
    >
        <x-slot:actions>
            <x-ui.button
                variant="outline"
                icon="heroicon-o-bell"
                x-on:click="$dispatch('toast', { type: 'success', message: 'Contoh notifikasi toast berhasil muncul!' })"
            >
                Uji Toast
            </x-ui.button>
            <x-ui.button
                variant="primary"
                icon="heroicon-o-sparkles"
                x-on:click="$dispatch('open-modal', 'showcase-modal')"
            >
                Buka Modal
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-6">
        {{-- Alerts & Badges --}}
        <x-ui.card title="Alert, Badge & Button">
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <x-ui.alert variant="info" title="Informasi" dismissible>Komponen alert dapat ditutup.</x-ui.alert>
                    <x-ui.alert variant="success" title="Berhasil">Perubahan berhasil disimpan.</x-ui.alert>
                    <x-ui.alert variant="warning" title="Peringatan">Periksa kembali konfigurasi Anda.</x-ui.alert>
                    <x-ui.alert variant="danger" title="Kesalahan">Terjadi kesalahan validasi.</x-ui.alert>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2">
                    <x-ui.badge variant="neutral">Neutral</x-ui.badge>
                    <x-ui.badge variant="primary">Primary</x-ui.badge>
                    <x-ui.badge variant="success">Aktif</x-ui.badge>
                    <x-ui.badge variant="warning">Pending</x-ui.badge>
                    <x-ui.badge variant="danger">Nonaktif</x-ui.badge>
                    <x-ui.badge variant="info">Info</x-ui.badge>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2">
                    <x-ui.button variant="primary" icon="heroicon-o-plus">Primary</x-ui.button>
                    <x-ui.button variant="secondary">Secondary</x-ui.button>
                    <x-ui.button variant="outline">Outline</x-ui.button>
                    <x-ui.button variant="ghost">Ghost</x-ui.button>
                    <x-ui.button
                        variant="danger"
                        icon="heroicon-o-trash"
                        x-on:click="$dispatch('open-confirm', { title: 'Hapus Contoh?', message: 'Ini hanya simulasi dialog konfirmasi.', action: '#' })"
                    >
                        Hapus (Confirm Dialog)
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        {{-- Table & Search --}}
        <x-ui.card title="Search Bar, Table & Formatters">
            <div class="space-y-4">
                <x-ui.search-bar placeholder="Cari nama produk..." />

                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <x-ui.table.th sortable sort-key="name" current-sort="name" current-direction="asc">Produk</x-ui.table.th>
                            <x-ui.table.th sortable sort-key="price" align="right">Harga</x-ui.table.th>
                            <x-ui.table.th>Status</x-ui.table.th>
                            <x-ui.table.th>Tanggal</x-ui.table.th>
                        </tr>
                    </x-slot:head>

                    <x-ui.table.tr>
                        <x-ui.table.td class="font-medium text-slate-900">Keyboard Mekanikal</x-ui.table.td>
                        <x-ui.table.td align="right">{{ \App\Support\Crud\Formatters::currency(750000) }}</x-ui.table.td>
                        <x-ui.table.td><x-ui.badge variant="success">{{ \App\Support\Crud\Formatters::booleanLabel(true) }}</x-ui.badge></x-ui.table.td>
                        <x-ui.table.td>{{ \App\Support\Crud\Formatters::date(now()) }}</x-ui.table.td>
                    </x-ui.table.tr>
                </x-ui.table>

                <x-ui.empty-state title="Contoh Empty State" description="Tampil saat tabel tidak memiliki data." />
            </div>
        </x-ui.card>

        {{-- Form Components --}}
        <x-ui.card title="Komponen Form Terpisah (Normal, Pre-filled, & Validation Error)">
            @php
                $originalErrors = $errors;
                \Illuminate\Support\Facades\View::share('errors', $showcaseErrors);
            @endphp
            <x-form.form action="#" method="PUT" :has-files="true">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.input name="title" label="Input Teks (Normal)" placeholder="Masukkan judul" required help="Contoh helper text." />
                    <x-form.input name="prefilled" label="Input Pre-filled" value="Nilai bawaan model" />
                    <x-form.input name="email_error" type="email" label="Input State Error" value="bukan-email" bag="showcase" required />
                    <x-form.input name="price" type="number" label="Input Angka" value="150000" />
                    <x-form.select name="category_id" label="Select Native" :options="$categories" value="cat-2" required />
                    <x-form.select name="category_search" label="Select Searchable (Alpine)" :options="$categories" :searchable="true" value="cat-1" />
                    <x-form.date name="published_date" label="Tanggal" :value="now()" />
                    <x-form.datetime name="published_at" label="Tanggal & Waktu" :value="now()" />
                    <x-form.time name="open_time" label="Waktu" value="09:00" />
                    <x-form.switch name="is_active" label="Status Aktif (Switch)" :checked="true" help="Toggle boolean." />
                </div>

                <x-form.textarea name="description" label="Textarea" placeholder="Tulis deskripsi..." value="Contoh teks multi-baris." />

                <x-form.wysiwyg
                    name="content"
                    label="Editor Konten (WYSIWYG)"
                    value="<h3>Deskripsi Produk</h3><p>Mendukung format <strong>tebal</strong>, <em>miring</em>, daftar poin, kutipan, serta mode HTML.</p><ul><li>Tema Hijau Emerald konsisten</li><li>Responsif untuk desktop &amp; mobile</li></ul>"
                    help="Komponen rich text editor siap pakai untuk form maupun #[CrudField(type: FieldType::Wysiwyg)]."
                />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.checkbox name="agree" label="Saya menyetujui syarat & ketentuan (Checkbox)" :checked="true" />
                    <x-form.radio-group name="status" label="Radio Group" :options="['draft' => 'Draft', 'published' => 'Published']" value="published" :inline="true" />
                </div>

                <x-form.checkbox-group name="tags" label="Checkbox Group" :options="$categories" :value="['cat-1', 'cat-3']" :columns="3" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.file name="attachment" label="Upload File" />
                    <x-form.image name="thumbnail" label="Upload Gambar (Live Preview)" />
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="heroicon-o-check">Simpan Contoh</x-ui.button>
                </div>
            </x-form.form>
            @php(\Illuminate\Support\Facades\View::share('errors', $originalErrors))
        </x-ui.card>
    </div>

    <x-ui.modal name="showcase-modal" title="Contoh Modal Dialog">
        <p class="text-sm text-slate-600">Modal ini menggunakan Alpine.js dan design tokens Tailwind v4.</p>
        <x-slot:footer>
            <x-ui.button variant="outline" x-on:click="$dispatch('close-modal', 'showcase-modal')">Tutup</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.confirm-dialog />
</x-layout.app>
