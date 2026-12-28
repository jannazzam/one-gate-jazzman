@php
    use Illuminate\Support\Str;

    $breadcrumbs = array_values(array_filter([
        ['label' => 'Beranda', 'url' => url('/')],
        $definition->group ? ['label' => $definition->group] : null,
        ['label' => $definition->pluralLabel, 'url' => route($namePrefix . 'index')],
        ['label' => 'Ubah ' . $definition->label],
    ]));

    $hasCustomForm = view()->exists("crud.custom.{$definition->slug}._form");
@endphp

<x-layout.app :title="'Ubah ' . $definition->label" :sidebar-items="$sidebarItems" :breadcrumbs="$breadcrumbs">
    <div class="space-y-gutter-xl">
        <x-ui.page-header
            :title="'Ubah ' . $definition->label"
            :subtitle="'Perbarui informasi ' . Str::lower($definition->label) . ' yang sudah tersimpan.'"
        >
            <x-slot:actions>
                <x-ui.button :href="route($namePrefix . 'index')" variant="outline" icon="heroicon-o-arrow-left">
                    Kembali
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        <x-form.form
            :action="route($namePrefix . 'update', $record->getKey())"
            method="PUT"
            :has-files="$definition->hasFileFields()"
            class="space-y-gutter-xl"
        >
            @if ($hasCustomForm)
                <x-ui.card>
                    @include("crud.custom.{$definition->slug}._form", [
                        'definition' => $definition,
                        'record' => $record,
                        'relationOptions' => $relationOptions,
                    ])
                </x-ui.card>
            @else
                @include('crud._form', [
                    'definition' => $definition,
                    'record' => $record,
                    'relationOptions' => $relationOptions,
                ])
            @endif

            {{-- Bottom Action Bar --}}
            <section class="bg-surface-card border border-outline rounded-ui-lg px-4 py-gutter-lg sm:px-gutter-xl shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-gutter-md">
                <span class="font-body text-body-sm text-on-surface-muted">
                    Periksa kembali perubahan data sebelum memperbarui record.
                </span>
                <div class="grid grid-cols-2 sm:flex items-center gap-gutter-sm sm:gap-gutter-md w-full sm:w-auto shrink-0">
                    <x-ui.button :href="route($namePrefix . 'index')" variant="outline" class="justify-center">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="heroicon-o-check" class="justify-center">
                        Perbarui {{ $definition->label }}
                    </x-ui.button>
                </div>
            </section>
        </x-form.form>
    </div>
</x-layout.app>
