@php
    use App\Enums\FieldType;
    use App\Support\Crud\FileUploadHelper;
    use App\Support\Crud\Formatters;
    use Illuminate\Support\Str;

    $indexFields = $definition->indexFields();
    $filterableFields = $definition->filterableFields();
    $rowActions = array_filter($definition->actions, static fn ($a): bool => $a->supportsRow);
    $bulkActions = array_filter($definition->actions, static fn ($a): bool => $a->supportsBulk);

    $hasActiveFilterOrSearch = (request('search') !== null && request('search') !== '')
        || collect($filterableFields)->contains(static function ($f): bool {
            $val = request()->input("filter.{$f->name}");

            return $val !== null && $val !== '';
        });

    $resetUrl = route($namePrefix . 'index', $showingTrashed ? ['trashed' => 1] : []);
@endphp

{{-- Bulk Action Bar --}}
<div
    x-cloak
    x-show="selected.length > 0"
    class="bg-primary-container/60 border-b border-outline px-gutter-lg py-2.5 flex flex-wrap items-center justify-between gap-gutter-md"
>
    <p class="font-label text-label-lg text-on-primary-container">
        <span x-text="selected.length"></span> item dipilih
    </p>

    <div class="flex flex-wrap items-center gap-2">
        @if ($showingTrashed)
            <form action="{{ route($namePrefix . 'bulk-restore') }}" method="POST" class="inline">
                @csrf
                <template x-for="id in selected" :key="'rest-' + id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <x-ui.button type="submit" size="sm" variant="primary">
                    Pulihkan Terpilih
                </x-ui.button>
            </form>
        @else
            @foreach ($bulkActions as $bulkAction)
                <form action="{{ route($namePrefix . 'action', $bulkAction->name) }}" method="POST" class="inline">
                    @csrf
                    <template x-for="id in selected" :key="'act-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <x-ui.button type="submit" size="sm" :variant="$bulkAction->variant" :icon="$bulkAction->icon">
                        {{ $bulkAction->label }}
                    </x-ui.button>
                </form>
            @endforeach

            @if ($definition->allowsAction('destroy'))
                <form action="{{ route($namePrefix . 'bulk-destroy') }}" method="POST" class="inline">
                    @csrf
                    <template x-for="id in selected" :key="'del-' + id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <x-ui.button type="submit" size="sm" variant="danger" icon="heroicon-o-trash">
                        Hapus Terpilih
                    </x-ui.button>
                </form>
            @endif
        @endif
    </div>
</div>

@if ($records->isEmpty())
    <div class="py-12 px-gutter-lg">
        <x-ui.empty-state
            :title="$showingTrashed ? 'Tempat sampah kosong' : 'Belum ada data ' . Str::lower($definition->label)"
            :description="$showingTrashed ? 'Tidak ada data terhapus saat ini.' : ($hasActiveFilterOrSearch ? 'Coba ubah atau reset kata kunci pencarian dan filter Anda.' : 'Klik tombol tambah untuk membuat data baru.')"
        >
            @if ($hasActiveFilterOrSearch)
                <x-slot:action>
                    <x-ui.button :href="$resetUrl" variant="outline" icon="heroicon-o-arrow-path">
                        Reset Filter
                    </x-ui.button>
                </x-slot:action>
            @elseif (! $showingTrashed && $definition->allowsAction('create'))
                <x-slot:action>
                    <x-ui.button :href="route($namePrefix . 'create')" variant="primary" icon="heroicon-o-plus">
                        Tambah {{ $definition->label }}
                    </x-ui.button>
                </x-slot:action>
            @endif
        </x-ui.empty-state>
    </div>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-surface-subtle border-b border-outline">
                <tr>
                    <th class="w-11 px-gutter-md py-gutter-md">
                        <input
                            type="checkbox"
                            :checked="allSelected"
                            @change="toggleAll()"
                            class="h-4 w-4 rounded border-outline-strong text-primary focus:ring-primary/30 cursor-pointer"
                            aria-label="Pilih semua"
                        >
                    </th>
                    @foreach ($indexFields as $field)
                        <x-ui.table.th
                            :column="$field->name"
                            :sortable="$field->sortable"
                            :sort-key="$field->name"
                            :current-sort="request('sort', $definition->defaultSort)"
                            :current-direction="request('direction', $definition->defaultDirection)"
                            :align="$field->type === FieldType::Number ? 'right' : 'left'"
                        >
                            {{ $field->label }}
                        </x-ui.table.th>
                    @endforeach
                    <x-ui.table.th align="right">Aksi</x-ui.table.th>
                </tr>
            </thead>

            <tbody class="divide-y divide-outline bg-surface-card text-body-md text-on-surface-card">
                @foreach ($records as $row)
                    <x-ui.table.tr>
                        <td class="w-11 px-gutter-md py-3.5">
                            <input
                                type="checkbox"
                                value="{{ $row->getKey() }}"
                                x-model="selected"
                                class="h-4 w-4 rounded border-outline-strong text-primary focus:ring-primary/30 cursor-pointer"
                                aria-label="Pilih baris"
                            >
                        </td>
                        @foreach ($indexFields as $field)
                            @php($cellValue = $row->getAttribute($field->name))
                            <x-ui.table.td :column="$field->name" :align="$field->type === FieldType::Number ? 'right' : 'left'">
                                @if ($field->relation !== null)
                                    @php($related = $row->{$field->relation->method})
                                    <span class="text-on-surface-subtle">{{ $related?->getAttribute($field->relation->displayColumn) ?? '-' }}</span>
                                @elseif ($field->type === FieldType::Switch || $field->type === FieldType::Checkbox)
                                    <x-ui.badge :dot="true" :variant="$cellValue ? 'success' : 'neutral'">
                                        {{ Formatters::booleanLabel($cellValue) }}
                                    </x-ui.badge>
                                @elseif ($field->type === FieldType::Select)
                                    @php($displayOpt = $cellValue instanceof \BackedEnum ? ($field->options[$cellValue->value] ?? $cellValue->name) : ($field->options[(string) $cellValue] ?? $cellValue))
                                    <x-ui.badge variant="info">{{ $displayOpt ?: '-' }}</x-ui.badge>
                                @elseif ($field->type === FieldType::Image)
                                    @if ($cellValue)
                                        <img
                                            src="{{ FileUploadHelper::url((string) $cellValue, $field->disk) }}"
                                            alt=""
                                            class="w-9 h-9 rounded-ui object-cover border border-outline shrink-0"
                                        >
                                    @else
                                        <div class="w-9 h-9 rounded-ui border border-outline bg-surface-subtle flex items-center justify-center text-on-surface-muted shrink-0">
                                            <x-heroicon-o-photo class="w-4 h-4" />
                                        </div>
                                    @endif
                                @elseif ($field->type === FieldType::File)
                                    @if ($cellValue)
                                        <a href="{{ FileUploadHelper::url((string) $cellValue, $field->disk) }}" target="_blank" class="font-label text-label-md text-primary hover:text-primary-hover hover:underline">
                                            Unduh
                                        </a>
                                    @else
                                        <span class="text-on-surface-muted">-</span>
                                    @endif
                                @elseif ($field->type === FieldType::Date)
                                    <span class="text-on-surface-subtle tabular-nums">{{ Formatters::date($cellValue) }}</span>
                                @elseif ($field->type === FieldType::DateTime)
                                    <span class="text-on-surface-subtle tabular-nums">{{ Formatters::datetime($cellValue) }}</span>
                                @elseif ($field->type === FieldType::Number)
                                    <span class="font-medium text-on-surface-card tabular-nums">{{ Formatters::number($cellValue, $field->step === '1' ? 0 : 2) }}</span>
                                @elseif ($field->type === FieldType::Wysiwyg)
                                    @php($plainPreview = trim(strip_tags((string) $cellValue)))
                                    <span class="text-on-surface-subtle">{{ $plainPreview !== '' ? Str::limit($plainPreview, 60) : '-' }}</span>
                                @else
                                    <span class="text-on-surface-card">{{ $cellValue !== null && $cellValue !== '' ? Str::limit((string) $cellValue, 60) : '-' }}</span>
                                @endif
                            </x-ui.table.td>
                        @endforeach

                        <x-ui.table.td align="right" class="whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1">
                                @if ($showingTrashed)
                                    <x-ui.button
                                        size="sm"
                                        variant="outline"
                                        x-on:click="$dispatch('open-confirm', {
                                            title: 'Pulihkan {{ $definition->label }}?',
                                            message: 'Data akan dikembalikan ke daftar aktif.',
                                            confirmText: 'Pulihkan',
                                            variant: 'primary',
                                            method: 'POST',
                                            action: '{{ route($namePrefix . 'restore', $row->getKey()) }}'
                                        })"
                                    >
                                        Pulihkan
                                    </x-ui.button>
                                    <x-ui.button
                                        size="sm"
                                        variant="danger"
                                        x-on:click="$dispatch('open-confirm', {
                                            title: 'Hapus Permanen?',
                                            message: 'Data yang dihapus permanen tidak dapat dikembalikan.',
                                            confirmText: 'Hapus Permanen',
                                            variant: 'danger',
                                            method: 'DELETE',
                                            action: '{{ route($namePrefix . 'force-destroy', $row->getKey()) }}'
                                        })"
                                    >
                                        Hapus Permanen
                                    </x-ui.button>
                                @else
                                    @foreach ($rowActions as $rowAction)
                                        @if ($rowAction->requiresConfirmation)
                                            <x-ui.button
                                                size="sm"
                                                :variant="$rowAction->variant"
                                                :icon="$rowAction->icon"
                                                x-on:click="$dispatch('open-confirm', {
                                                    title: '{{ $rowAction->label }}?',
                                                    message: '{{ $rowAction->confirmMessage ?? 'Lanjutkan aksi ini?' }}',
                                                    confirmText: '{{ $rowAction->label }}',
                                                    variant: '{{ $rowAction->variant }}',
                                                    method: 'POST',
                                                    action: '{{ route($namePrefix . 'action', [$rowAction->name, $row->getKey()]) }}'
                                                })"
                                            >
                                                {{ $rowAction->label }}
                                            </x-ui.button>
                                        @else
                                            <form action="{{ route($namePrefix . 'action', [$rowAction->name, $row->getKey()]) }}" method="POST" class="inline">
                                                @csrf
                                                <x-ui.button type="submit" size="sm" :variant="$rowAction->variant" :icon="$rowAction->icon">
                                                    {{ $rowAction->label }}
                                                </x-ui.button>
                                            </form>
                                        @endif
                                    @endforeach

                                    @if ($definition->allowsAction('show'))
                                        <a
                                            href="{{ route($namePrefix . 'show', $row->getKey()) }}"
                                            title="Detail"
                                            aria-label="Detail"
                                            class="w-8 h-8 flex items-center justify-center rounded-ui text-on-surface-subtle hover:text-primary hover:bg-primary-container/50 transition-colors"
                                        >
                                            <x-heroicon-o-eye class="w-4 h-4" />
                                        </a>
                                    @endif

                                    @if ($definition->allowsAction('edit'))
                                        <a
                                            href="{{ route($namePrefix . 'edit', $row->getKey()) }}"
                                            title="Ubah"
                                            aria-label="Ubah"
                                            class="w-8 h-8 flex items-center justify-center rounded-ui text-on-surface-subtle hover:text-on-surface hover:bg-surface transition-colors"
                                        >
                                            <x-heroicon-o-pencil-square class="w-4 h-4" />
                                        </a>
                                    @endif

                                    @if ($definition->allowsAction('destroy'))
                                        <button
                                            type="button"
                                            title="Hapus"
                                            aria-label="Hapus"
                                            x-on:click="$dispatch('open-confirm', {
                                                title: 'Hapus {{ $definition->label }}?',
                                                message: 'Apakah Anda yakin ingin menghapus data ini?',
                                                confirmText: 'Hapus',
                                                variant: 'danger',
                                                method: 'DELETE',
                                                action: '{{ route($namePrefix . 'destroy', $row->getKey()) }}'
                                            })"
                                            class="w-8 h-8 flex items-center justify-center rounded-ui text-on-surface-subtle hover:text-crimson hover:bg-crimson-container/60 transition-colors cursor-pointer"
                                        >
                                            <x-heroicon-o-trash class="w-4 h-4" />
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </x-ui.table.td>
                    </x-ui.table.tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<x-ui.pagination :paginator="$records" />
