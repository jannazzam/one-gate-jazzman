@php
    use App\Enums\FieldType;
    use Illuminate\Support\Facades\Route;

    $record ??= null;
    $relationOptions ??= [];
    $namePrefix ??= null;

    $value = $record?->getAttribute($field->name);
    if ($field->relation !== null && $field->relation->type === 'belongsToMany' && $record !== null) {
        $value = $record->{$field->relation->method}->pluck($field->relation->ownerKey)->all();
    }

    $options = $field->relation !== null
        ? ($relationOptions[$field->name] ?? [])
        : $field->options;

    $isMonoField = in_array($field->name, ['sku', 'code', 'kode', 'slug', 'number', 'nomor'], true);
    $isNumericStyle = $field->type === FieldType::Number;
    $extraClass = trim(implode(' ', array_filter([
        $isMonoField ? 'font-mono text-mono-sm' : null,
        $isNumericStyle ? 'tabular-nums' : null,
    ])));
@endphp

@if ($field->type === FieldType::Custom || $field->component !== $field->type->component())
    <x-dynamic-component
        :component="$field->component"
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :required="$field->required"
        :placeholder="$field->placeholder"
        :help="$field->help"
        :options="$options"
    />
@elseif ($field->type === FieldType::Textarea)
    <x-form.textarea
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :rows="$field->rows ?? 4"
        :required="$field->required"
        :placeholder="$field->placeholder"
        :help="$field->help"
    />
@elseif ($field->type === FieldType::Wysiwyg)
    <x-form.wysiwyg
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :required="$field->required"
        :placeholder="$field->placeholder ?? 'Tulis konten di sini...'"
        :help="$field->help"
    />
@elseif ($field->type === FieldType::Select)
    <x-form.select
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :options="$options"
        :searchable="$field->relation !== null || count($options) > 5"
        :lookup-url="($field->relation !== null && $namePrefix && Route::has($namePrefix . 'lookup')) ? route($namePrefix . 'lookup', $field->name) : null"
        :required="$field->required"
        :help="$field->help"
    />
@elseif ($field->type === FieldType::Switch)
    <x-form.switch
        :name="$field->name"
        :label="$field->label"
        :checked="$record !== null ? (bool) $value : (bool) ($field->defaultValue ?? false)"
        :help="$field->help"
    />
@elseif ($field->type === FieldType::Checkbox)
    <x-form.checkbox
        :name="$field->name"
        :label="$field->label"
        :checked="$record !== null ? (bool) $value : (bool) ($field->defaultValue ?? false)"
        :help="$field->help"
    />
@elseif ($field->type === FieldType::CheckboxGroup)
    <x-form.checkbox-group
        :name="$field->name"
        :label="$field->label"
        :value="$value ?? []"
        :options="$options"
        :required="$field->required"
        :help="$field->help"
        :columns="1"
    />
@elseif ($field->type === FieldType::Radio)
    <x-form.radio-group
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :options="$options"
        :required="$field->required"
        :help="$field->help"
    />
@elseif ($field->type === FieldType::Date)
    <x-form.date
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :required="$field->required"
        :help="$field->help"
        class="tabular-nums"
    />
@elseif ($field->type === FieldType::DateTime)
    <x-form.datetime
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :required="$field->required"
        :help="$field->help"
        class="tabular-nums"
    />
@elseif ($field->type === FieldType::Time)
    <x-form.time
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :required="$field->required"
        :help="$field->help"
        class="tabular-nums"
    />
@elseif ($field->type === FieldType::File)
    <x-form.file
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :required="$field->required && $record === null"
        :help="$field->help"
    />
@elseif ($field->type === FieldType::Image)
    <x-form.image
        :name="$field->name"
        :label="$field->label"
        :value="$value"
        :required="$field->required && $record === null"
        :help="$field->help"
    />
@else
    <x-form.input
        :name="$field->name"
        :type="$field->type->inputType() ?? 'text'"
        :label="$field->label"
        :value="$value"
        :required="$field->required"
        :placeholder="$field->placeholder"
        :help="$field->help"
        :step="$field->step"
        :class="$extraClass"
    />
@endif
