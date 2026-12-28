@php
    use App\Enums\FieldType;
    use App\Support\Crud\FileUploadHelper;
    use App\Support\Crud\Formatters;
    use Illuminate\Support\Str;

    $breadcrumbs = array_values(array_filter([
        ['label' => 'Beranda', 'url' => url('/')],
        $definition->group ? ['label' => $definition->group] : null,
        ['label' => $definition->pluralLabel, 'url' => route($namePrefix . 'index')],
        ['label' => 'Detail ' . $definition->label],
    ]));

    $detailFields = $definition->detailFields();
    $businessFields = array_filter(
        $detailFields,
        static fn ($field): bool => ! $field->isAudit && ! $field->isPrimary
    );

    $rowActions = array_filter(
        $definition->actions,
        static fn ($action): bool => $action->supportsRow
    );

    $isTrashed = method_exists($record, 'trashed') && $record->trashed();

    $displayHeading = $definition->displayColumn
        ? $record->getAttribute($definition->displayColumn)
        : null;

    if (($displayHeading === null || $displayHeading === '') && $businessFields !== []) {
        $firstTextField = collect($businessFields)->first(
            static fn ($f): bool => in_array($f->type, [FieldType::Text, FieldType::Email], true)
        );
        if ($firstTextField !== null) {
            $displayHeading = $record->getAttribute($firstTextField->name);
        }
    }

    $codeField = collect($businessFields)->first(
        static fn ($f): bool => in_array($f->name, ['sku', 'code', 'kode', 'slug', 'number', 'nomor'], true)
    );
    $codeValue = $codeField ? $record->getAttribute($codeField->name) : null;

    $imageField = collect($businessFields)->first(
        static fn ($f): bool => $f->type === FieldType::Image
    );
    $imageValue = $imageField ? $record->getAttribute($imageField->name) : null;

    $statusField = collect($businessFields)->first(
        static fn ($f): bool => in_array($f->type, [FieldType::Switch, FieldType::Checkbox], true)
    );
    $statusValue = $statusField ? (bool) $record->getAttribute($statusField->name) : null;

    $categoryField = collect($businessFields)->first(
        static fn ($f): bool => $f->type === FieldType::Select && $f->name !== ($statusField?->name ?? '')
    );

    $creatorName = $definition->usesAuditTrail ? ($record->creator?->name ?? 'Sistem') : 'Sistem';
    $updaterName = $definition->usesAuditTrail ? ($record->updater?->name ?? null) : null;
    $deleterName = $definition->usesAuditTrail ? ($record->deleter?->name ?? null) : null;
@endphp

<x-layout.app :title="'Detail ' . $definition->label" :sidebar-items="$sidebarItems" :breadcrumbs="$breadcrumbs">
    <div class="space-y-gutter-xl">
        <x-ui.page-header :title="'Detail ' . $definition->label">
            @if ($displayHeading || $codeValue)
                <x-slot:subtitleSlot>
                    <p class="mt-0.5 font-body text-body-md text-on-surface-muted flex flex-wrap items-center gap-1.5">
                        @if ($displayHeading)
                            <span>{{ $displayHeading }}</span>
                        @endif
                        @if ($displayHeading && $codeValue)
                            <span aria-hidden="true">·</span>
                        @endif
                        @if ($codeValue)
                            <span class="font-mono text-mono-sm text-on-surface-subtle">{{ $codeValue }}</span>
                        @endif
                    </p>
                </x-slot:subtitleSlot>
            @endif

            <x-slot:actions>
                <x-ui.button
                    :href="route($namePrefix . 'index', $isTrashed ? ['trashed' => 1] : [])"
                    variant="outline"
                    icon="heroicon-o-arrow-left"
                >
                    Kembali
                </x-ui.button>

                @if ($isTrashed)
                    @if ($definition->allowsAction('restore'))
                        <x-ui.button
                            variant="primary"
                            icon="heroicon-o-arrow-uturn-left"
                            x-on:click="$dispatch('open-confirm', {
                                title: 'Pulihkan {{ $definition->label }}?',
                                message: 'Data akan dikembalikan ke daftar aktif.',
                                confirmText: 'Pulihkan',
                                variant: 'primary',
                                method: 'POST',
                                action: '{{ route($namePrefix . 'restore', $record->getKey()) }}'
                            })"
                        >
                            Pulihkan
                        </x-ui.button>
                    @endif

                    @if ($definition->allowsAction('forceDestroy'))
                        <x-ui.button
                            variant="danger-outline"
                            icon="heroicon-o-trash"
                            x-on:click="$dispatch('open-confirm', {
                                title: 'Hapus Permanen?',
                                message: 'Data yang dihapus permanen tidak dapat dikembalikan.',
                                confirmText: 'Hapus Permanen',
                                variant: 'danger',
                                method: 'DELETE',
                                action: '{{ route($namePrefix . 'force-destroy', $record->getKey()) }}'
                            })"
                        >
                            Hapus Permanen
                        </x-ui.button>
                    @endif
                @else
                    @foreach ($rowActions as $rowAction)
                        @if ($rowAction->requiresConfirmation)
                            <x-ui.button
                                :variant="$rowAction->variant"
                                :icon="$rowAction->icon"
                                x-on:click="$dispatch('open-confirm', {
                                    title: '{{ $rowAction->label }}?',
                                    message: '{{ $rowAction->confirmMessage ?? 'Lanjutkan aksi ini?' }}',
                                    confirmText: '{{ $rowAction->label }}',
                                    variant: '{{ $rowAction->variant }}',
                                    method: 'POST',
                                    action: '{{ route($namePrefix . 'action', [$rowAction->name, $record->getKey()]) }}'
                                })"
                            >
                                {{ $rowAction->label }}
                            </x-ui.button>
                        @else
                            <form action="{{ route($namePrefix . 'action', [$rowAction->name, $record->getKey()]) }}" method="POST" class="inline">
                                @csrf
                                <x-ui.button type="submit" :variant="$rowAction->variant" :icon="$rowAction->icon">
                                    {{ $rowAction->label }}
                                </x-ui.button>
                            </form>
                        @endif
                    @endforeach

                    @if ($definition->allowsAction('edit'))
                        <x-ui.button :href="route($namePrefix . 'edit', $record->getKey())" variant="primary" icon="heroicon-o-pencil-square">
                            Ubah
                        </x-ui.button>
                    @endif

                    @if ($definition->allowsAction('destroy'))
                        <x-ui.button
                            variant="danger-outline"
                            icon="heroicon-o-trash"
                            x-on:click="$dispatch('open-confirm', {
                                title: 'Hapus {{ $definition->label }}?',
                                message: 'Apakah Anda yakin ingin menghapus data ini?',
                                confirmText: 'Hapus',
                                variant: 'danger',
                                method: 'DELETE',
                                action: '{{ route($namePrefix . 'destroy', $record->getKey()) }}'
                            })"
                        >
                            Hapus
                        </x-ui.button>
                    @endif
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        {{-- 2-Column Asymmetric Layout (2/3 Left + 1/3 Right) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-xl items-start">

            {{-- Left 2/3 Column: Record Information & HasMany Relations --}}
            <div class="lg:col-span-2 space-y-gutter-xl">
                <section class="bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden">
                    <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline flex flex-wrap items-center justify-between gap-gutter-sm sm:gap-gutter-md">
                        <h2 class="font-title text-title-lg text-on-surface-card">Informasi {{ $definition->label }}</h2>

                        @if ($isTrashed)
                            <x-ui.badge :dot="true" variant="danger">Di Tempat Sampah</x-ui.badge>
                        @elseif ($statusField !== null)
                            <x-ui.badge :dot="true" :variant="$statusValue ? 'success' : 'neutral'">
                                {{ Formatters::booleanLabel($statusValue) }}
                            </x-ui.badge>
                        @endif
                    </div>

                    @if ($imageField || $displayHeading)
                        <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline flex flex-wrap items-center gap-gutter-md sm:gap-gutter-xl bg-surface-subtle/40">
                            @if ($imageField)
                                @if ($imageValue)
                                    <img
                                        src="{{ FileUploadHelper::url((string) $imageValue, $imageField->disk) }}"
                                        alt="{{ $displayHeading ?? $definition->label }}"
                                        class="w-20 h-20 sm:w-24 sm:h-24 rounded-ui-lg object-cover border border-outline shrink-0 bg-surface-card"
                                    >
                                @else
                                    <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-ui-lg border border-outline bg-surface-card flex items-center justify-center text-on-surface-muted shrink-0">
                                        <x-heroicon-o-photo class="w-8 h-8" />
                                    </div>
                                @endif
                            @endif

                            <div class="flex flex-col gap-gutter-xs min-w-0 flex-1">
                                @if ($categoryField || $codeValue)
                                    <div class="flex flex-wrap items-center gap-gutter-sm">
                                        @if ($categoryField)
                                            @php
                                                $catVal = $record->getAttribute($categoryField->name);
                                                $catDisplay = $categoryField->relation !== null
                                                    ? ($record->{$categoryField->relation->method}?->getAttribute($categoryField->relation->displayColumn) ?? null)
                                                    : ($catVal instanceof \BackedEnum
                                                        ? ($categoryField->options[$catVal->value] ?? $catVal->name)
                                                        : ($categoryField->options[(string) $catVal] ?? $catVal));
                                            @endphp
                                            @if ($catDisplay)
                                                <x-ui.badge variant="info">{{ $catDisplay }}</x-ui.badge>
                                            @endif
                                        @endif

                                        @if ($codeValue)
                                            <span class="font-mono text-mono-sm px-gutter-sm py-0.5 rounded-ui bg-surface-card border border-outline text-on-surface-muted">
                                                {{ strtoupper($codeField->label) }}: {{ $codeValue }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                @if ($displayHeading)
                                    <h3 class="font-headline text-headline-md text-on-surface-card break-words">
                                        {{ $displayHeading }}
                                    </h3>
                                @endif
                            </div>
                        </div>
                    @endif

                    <dl class="p-4 sm:p-gutter-xl grid grid-cols-1 sm:grid-cols-2 gap-x-gutter-xl gap-y-gutter-lg">
                        @foreach ($businessFields as $field)
                            @php
                                $val = $record->getAttribute($field->name);
                                $isFullSpan = in_array($field->type, [FieldType::Textarea, FieldType::Wysiwyg], true) || ($field->relation !== null && $field->relation->type === 'belongsToMany');
                            @endphp
                            <div @class([
                                'flex flex-col gap-gutter-xs',
                                'sm:col-span-2 pt-gutter-sm border-t border-outline' => $isFullSpan,
                            ])>
                                <dt class="font-label text-label-md text-on-surface-muted">{{ $field->label }}</dt>
                                <dd class="font-body text-body-md text-on-surface-card">
                                    @if ($field->relation !== null && $field->relation->type === 'belongsToMany')
                                        @php
                                            $relatedItems = $record->{$field->relation->method};
                                        @endphp
                                        @if ($relatedItems && $relatedItems->isNotEmpty())
                                            <div class="flex flex-wrap items-center gap-gutter-sm mt-0.5">
                                                @foreach ($relatedItems as $relItem)
                                                    <x-ui.badge :variant="$loop->odd ? 'success' : 'primary'">
                                                        {{ $relItem->getAttribute($field->relation->displayColumn) }}
                                                    </x-ui.badge>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-on-surface-muted">-</span>
                                        @endif
                                    @elseif ($field->relation !== null)
                                        <span class="font-medium text-on-surface-card">
                                            {{ $record->{$field->relation->method}?->getAttribute($field->relation->displayColumn) ?? '-' }}
                                        </span>
                                    @elseif ($field->type === FieldType::Switch || $field->type === FieldType::Checkbox)
                                        <x-ui.badge :dot="true" :variant="$val ? 'success' : 'neutral'">
                                            {{ Formatters::booleanLabel($val) }}
                                        </x-ui.badge>
                                    @elseif ($field->type === FieldType::Select)
                                        @php
                                            $displayOpt = $val instanceof \BackedEnum ? ($field->options[$val->value] ?? $val->name) : ($field->options[(string) $val] ?? $val);
                                        @endphp
                                        <x-ui.badge variant="info">{{ $displayOpt ?: '-' }}</x-ui.badge>
                                    @elseif ($field->type === FieldType::Image)
                                        @if ($val)
                                            <img
                                                src="{{ FileUploadHelper::url((string) $val, $field->disk) }}"
                                                alt="{{ $field->label }}"
                                                class="h-28 w-28 object-cover rounded-ui-lg border border-outline bg-surface-subtle"
                                            >
                                        @else
                                            <span class="text-on-surface-muted">-</span>
                                        @endif
                                    @elseif ($field->type === FieldType::File)
                                        @if ($val)
                                            <a
                                                href="{{ FileUploadHelper::url((string) $val, $field->disk) }}"
                                                target="_blank"
                                                class="inline-flex items-center gap-1.5 font-label text-label-md text-primary hover:text-primary-hover hover:underline"
                                            >
                                                <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                                <span>{{ basename((string) $val) }}</span>
                                            </a>
                                        @else
                                            <span class="text-on-surface-muted">-</span>
                                        @endif
                                    @elseif ($field->type === FieldType::Date)
                                        <span class="tabular-nums">{{ Formatters::date($val) }}</span>
                                    @elseif ($field->type === FieldType::DateTime)
                                        <span class="tabular-nums">{{ Formatters::datetime($val) }}</span>
                                    @elseif ($field->type === FieldType::Number)
                                        <span class="font-title text-title-sm text-on-surface-card tabular-nums">
                                            {{ Formatters::number($val, $field->step === '1' ? 0 : 2) }}
                                        </span>
                                    @elseif ($field->type === FieldType::Textarea)
                                        <p class="text-on-surface-subtle leading-relaxed whitespace-pre-line">{{ $val !== null && $val !== '' ? $val : '-' }}</p>
                                    @elseif ($field->type === FieldType::Wysiwyg)
                                        @if ($val !== null && trim((string) $val) !== '')
                                            <div class="wysiwyg-content rounded-ui bg-surface-subtle/40 border border-outline p-gutter-md mt-1">
                                                {!! Formatters::sanitizeHtml((string) $val) !!}
                                            </div>
                                        @else
                                            <span class="text-on-surface-muted">-</span>
                                        @endif
                                    @elseif ($field->name === ($codeField?->name ?? ''))
                                        <span class="font-mono text-mono-sm text-on-surface-card">{{ $val !== null && $val !== '' ? $val : '-' }}</span>
                                    @else
                                        <span class="font-medium text-on-surface-card">{{ $val !== null && $val !== '' ? $val : '-' }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                @foreach ($definition->hasManyRelations() as $hasManyRel)
                    @php
                        $allChildren = $record->{$hasManyRel->method};
                        $children = $allChildren->take(10);
                    @endphp
                    <x-ui.card :title="Str::headline($hasManyRel->method) . ' (' . $allChildren->count() . ')'">
                        @if ($children->isEmpty())
                            <p class="font-body text-body-sm text-on-surface-muted">Belum ada data terkait.</p>
                        @else
                            <ul class="divide-y divide-outline">
                                @foreach ($children as $child)
                                    @php
                                        $childDisplay = $child instanceof \App\Contracts\HasCrudResource
                                            ? $child->crudDisplayLabel()
                                            : $child->getAttribute($hasManyRel->displayColumn);
                                        if ($childDisplay instanceof \BackedEnum) {
                                            $childDisplay = method_exists($childDisplay, 'label')
                                                ? $childDisplay->label()
                                                : $childDisplay->value;
                                        }
                                    @endphp
                                    <li class="py-2.5 flex items-center justify-between gap-gutter-md">
                                        <span class="font-body text-body-md text-on-surface-card">
                                            {{ $childDisplay ?? $child->getKey() }}
                                        </span>
                                        <span class="font-mono text-mono-sm text-on-surface-muted shrink-0">
                                            {{ $child->getKey() }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-ui.card>
                @endforeach
            </div>

            {{-- Right 1/3 Column: Metadata & Audit Trail --}}
            <aside class="lg:col-span-1 bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden">
                <div class="px-gutter-xl py-gutter-lg bg-surface-subtle border-b border-outline">
                    <h2 class="font-title text-title-lg text-on-surface-card">Metadata &amp; Audit Trail</h2>
                </div>

                <div class="p-gutter-xl flex flex-col gap-gutter-xl">
                    {{-- UUID / Record Primary Key --}}
                    <div class="flex flex-col gap-gutter-xs">
                        <span class="font-label text-label-md text-on-surface-muted">
                            {{ $definition->usesUuids ? 'UUID Record' : 'ID Record' }}
                        </span>
                        <div class="px-gutter-md py-gutter-sm rounded-ui bg-surface-subtle border border-outline">
                            <span class="font-mono text-mono-sm text-on-surface-card break-all">{{ $record->getKey() }}</span>
                        </div>
                    </div>

                    @if ($definition->usesAuditTrail || $record->getAttribute('created_at'))
                        <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-outline">
                            <span class="font-label text-label-md text-on-surface-muted">Dibuat Oleh</span>
                            <div class="flex items-center gap-gutter-md">
                                <span class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center shrink-0 font-label text-label-md">
                                    {{ Str::upper(Str::substr((string) $creatorName, 0, 1)) }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-sm text-on-surface-card truncate">{{ $creatorName }}</span>
                                    <span class="font-body text-body-sm text-on-surface-muted tabular-nums">
                                        {{ Formatters::datetime($record->getAttribute('created_at')) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($definition->usesAuditTrail || $record->getAttribute('updated_at'))
                        <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-outline">
                            <span class="font-label text-label-md text-on-surface-muted">Diubah Oleh</span>
                            <div class="flex items-center gap-gutter-md">
                                <span class="w-8 h-8 rounded-full bg-deep-pine-container text-on-deep-pine-container flex items-center justify-center shrink-0 font-label text-label-md">
                                    {{ Str::upper(Str::substr((string) ($updaterName ?: $creatorName), 0, 1)) }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-sm text-on-surface-card truncate">{{ $updaterName ?: '-' }}</span>
                                    <span class="font-body text-body-sm text-on-surface-muted tabular-nums">
                                        {{ Formatters::datetime($record->getAttribute('updated_at')) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($definition->usesSoftDeletes && $record->getAttribute('deleted_at'))
                        <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-outline">
                            <span class="font-label text-label-md text-crimson">Dihapus Oleh</span>
                            <div class="flex items-center gap-gutter-md">
                                <span class="w-8 h-8 rounded-full bg-crimson-container text-on-crimson-container flex items-center justify-center shrink-0 font-label text-label-md">
                                    {{ Str::upper(Str::substr((string) ($deleterName ?: 'S'), 0, 1)) }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-sm text-crimson truncate">{{ $deleterName ?: 'Sistem' }}</span>
                                    <span class="font-body text-body-sm text-crimson/80 tabular-nums">
                                        {{ Formatters::datetime($record->getAttribute('deleted_at')) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($definition->usesAuditTrail)
                        <div class="pt-gutter-md border-t border-outline flex items-center justify-between gap-gutter-sm">
                            <span class="font-label text-label-md text-on-surface-muted">Audit Observer</span>
                            <span class="font-mono text-mono-sm px-gutter-sm py-0.5 rounded-ui bg-surface-subtle border border-outline text-on-surface-subtle">
                                AuditableObserver
                            </span>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    <x-ui.confirm-dialog />
</x-layout.app>
