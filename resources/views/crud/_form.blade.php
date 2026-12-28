@php
    use App\Enums\FieldType;

    $record ??= null;
    $relationOptions ??= [];
    $namePrefix ??= (string) config('crud.route.name_prefix', 'crud.') . $definition->slug . '.';
    $formFields = $definition->formFields();

    $statusTypes = [
        FieldType::Switch,
        FieldType::Checkbox,
        FieldType::Date,
        FieldType::DateTime,
        FieldType::Time,
        FieldType::CheckboxGroup,
        FieldType::Radio,
    ];
    $mediaTypes = [
        FieldType::Image,
        FieldType::File,
    ];

    $statusFields = array_filter(
        $formFields,
        static fn ($f): bool => in_array($f->type, $statusTypes, true)
    );
    $mediaFields = array_filter(
        $formFields,
        static fn ($f): bool => in_array($f->type, $mediaTypes, true)
    );
    $primaryFields = array_filter(
        $formFields,
        static fn ($f): bool => ! in_array($f->type, $statusTypes, true) && ! in_array($f->type, $mediaTypes, true)
    );

    $hasSidebar = $statusFields !== [] || $mediaFields !== [];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-xl items-start">
    @if ($primaryFields !== [])
        <section @class([
            'bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden',
            'lg:col-span-2' => $hasSidebar,
            'lg:col-span-3' => ! $hasSidebar,
        ])>
            <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline flex flex-wrap items-center justify-between gap-gutter-sm sm:gap-gutter-md">
                <h2 class="font-title text-title-lg text-on-surface-card">Informasi Utama</h2>
                <span class="font-body text-body-sm text-on-surface-muted">Wajib diisi (*)</span>
            </div>

            <div class="p-4 sm:p-gutter-xl grid grid-cols-1 md:grid-cols-2 gap-gutter-lg items-start">
                @foreach ($primaryFields as $field)
                    @php
                        $fullWidth = in_array($field->type, [FieldType::Textarea, FieldType::Wysiwyg], true)
                            || ($field->type === FieldType::Select && $field->relation !== null);
                    @endphp
                    <div @class(['md:col-span-2' => $fullWidth])>
                        @include('crud._field', [
                            'field' => $field,
                            'record' => $record,
                            'relationOptions' => $relationOptions,
                            'namePrefix' => $namePrefix,
                        ])
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($hasSidebar)
        <div @class([
            'flex flex-col gap-gutter-xl',
            'lg:col-span-1' => $primaryFields !== [],
            'lg:col-span-3' => $primaryFields === [],
        ])>
            @if ($statusFields !== [])
                <section class="bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden">
                    <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline">
                        <h2 class="font-title text-title-lg text-on-surface-card">Status &amp; Publikasi</h2>
                    </div>

                    <div class="p-4 sm:p-gutter-xl flex flex-col gap-gutter-lg">
                        @foreach ($statusFields as $field)
                            @include('crud._field', [
                                'field' => $field,
                                'record' => $record,
                                'relationOptions' => $relationOptions,
                                'namePrefix' => $namePrefix,
                            ])
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($mediaFields !== [])
                <section class="bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden">
                    <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline">
                        <h2 class="font-title text-title-lg text-on-surface-card">Media {{ $definition->label }}</h2>
                    </div>

                    <div class="p-4 sm:p-gutter-xl flex flex-col gap-gutter-lg">
                        @foreach ($mediaFields as $field)
                            @include('crud._field', [
                                'field' => $field,
                                'record' => $record,
                                'relationOptions' => $relationOptions,
                                'namePrefix' => $namePrefix,
                            ])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
</div>
