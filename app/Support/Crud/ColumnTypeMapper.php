<?php

declare(strict_types=1);

namespace App\Support\Crud;

use App\Enums\FieldType;
use App\Support\Crud\Data\RelationDefinition;
use BackedEnum;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ColumnTypeMapper
{
    public function isUuidColumn(string $name, string $typeName, string $fullType): bool
    {
        $normalizedType = strtolower($typeName);
        $normalizedFull = strtolower($fullType);

        if ($normalizedType === 'uuid' || str_contains($normalizedFull, 'uuid')) {
            return true;
        }

        if ($normalizedType === 'char' && preg_match('/char\(36\)/i', $normalizedFull) === 1) {
            return true;
        }

        return str_ends_with($name, '_uuid');
    }

    public function extractMaxLength(string $typeName, string $fullType): ?int
    {
        $normalizedType = strtolower($typeName);
        if (! in_array($normalizedType, ['varchar', 'char', 'character varying', 'character', 'string'], true)) {
            return null;
        }

        if (preg_match('/\((\d+)\)/', $fullType, $matches) === 1) {
            return (int) $matches[1];
        }

        return $normalizedType === 'varchar' || $normalizedType === 'character varying' ? 255 : null;
    }

    /**
     * @return array{type: FieldType, options: array<string|int, string>, enumClass: class-string|null, step: string|null}
     */
    public function map(
        string $name,
        string $typeName,
        string $fullType,
        ?string $cast = null,
        ?RelationDefinition $relation = null,
    ): array {
        $normalizedType = strtolower($typeName);
        $normalizedFull = strtolower($fullType);

        // 1. Relation (BelongsTo FK)
        if ($relation !== null) {
            return [
                'type' => FieldType::Select,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        // 2. PHP BackedEnum cast
        if ($cast !== null && enum_exists($cast) && is_subclass_of($cast, BackedEnum::class)) {
            return [
                'type' => FieldType::Select,
                'options' => $this->extractEnumOptions($cast),
                'enumClass' => $cast,
                'step' => null,
            ];
        }

        // 3. DB native enum('a','b')
        if ($normalizedType === 'enum') {
            return [
                'type' => FieldType::Select,
                'options' => $this->parseDbEnumOptions($fullType),
                'enumClass' => null,
                'step' => null,
            ];
        }

        // 4. Special column name conventions
        if ($name === 'password' || str_ends_with($name, '_password')) {
            return [
                'type' => FieldType::Password,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        if ($name === 'email' || str_ends_with($name, '_email')) {
            return [
                'type' => FieldType::Email,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        if ($this->matchesKeyword($name, (array) config('crud.schema.image_column_keywords', []))) {
            return [
                'type' => FieldType::Image,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        if ($this->matchesKeyword($name, (array) config('crud.schema.file_column_keywords', []))) {
            return [
                'type' => FieldType::File,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        // 5. Boolean across MySQL (tinyint(1)), Postgres (bool/boolean), SQLite, and casts
        if ($this->isBooleanType($name, $normalizedType, $normalizedFull, $cast)) {
            return [
                'type' => FieldType::Switch,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        // 6. Date / DateTime / Time
        if ($normalizedType === 'date' || $cast === 'date' || $cast === 'immutable_date') {
            return [
                'type' => FieldType::Date,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        if (in_array($normalizedType, ['datetime', 'timestamp', 'timestamptz', 'datetime2'], true)
            || in_array($cast, ['datetime', 'immutable_datetime', 'timestamp'], true)) {
            return [
                'type' => FieldType::DateTime,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        if (in_array($normalizedType, ['time', 'timetz'], true)) {
            return [
                'type' => FieldType::Time,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        // 7. Numeric types across MySQL / Postgres / SQLite
        if (in_array($normalizedType, ['decimal', 'numeric', 'float', 'double', 'real', 'float4', 'float8', 'money'], true)
            || in_array($cast, ['float', 'double', 'decimal'], true)) {
            return [
                'type' => FieldType::Number,
                'options' => [],
                'enumClass' => null,
                'step' => '0.01',
            ];
        }

        if (in_array($normalizedType, ['int', 'integer', 'tinyint', 'smallint', 'mediumint', 'bigint', 'int2', 'int4', 'int8', 'serial', 'bigserial', 'smallserial'], true)
            || in_array($cast, ['int', 'integer'], true)) {
            return [
                'type' => FieldType::Number,
                'options' => [],
                'enumClass' => null,
                'step' => '1',
            ];
        }

        // 8. Text / JSON
        if (in_array($normalizedType, ['text', 'tinytext', 'mediumtext', 'longtext', 'clob', 'json', 'jsonb'], true)
            || in_array($cast, ['array', 'json', 'collection', 'object'], true)) {
            return [
                'type' => FieldType::Textarea,
                'options' => [],
                'enumClass' => null,
                'step' => null,
            ];
        }

        return [
            'type' => FieldType::Text,
            'options' => [],
            'enumClass' => null,
            'step' => null,
        ];
    }

    /**
     * @param  array<string|int, string>  $options
     * @return array<int, mixed>
     */
    public function inferValidationRules(
        string $name,
        FieldType $type,
        string $dbType,
        bool $nullable,
        bool $isUuid = false,
        ?int $maxLength = null,
        ?string $step = null,
        array $options = [],
        ?string $enumClass = null,
        ?RelationDefinition $relation = null,
    ): array {
        $rules = [$nullable ? 'nullable' : 'required'];

        if ($relation !== null) {
            if ($isUuid) {
                $rules[] = 'uuid';
            }
            $rules[] = "exists:{$relation->relatedTable},{$relation->ownerKey}";

            return $rules;
        }

        if ($enumClass !== null && enum_exists($enumClass)) {
            $rules[] = Rule::enum($enumClass);

            return $rules;
        }

        if ($type === FieldType::Select && $options !== []) {
            $rules[] = Rule::in(array_map('strval', array_keys($options)));

            return $rules;
        }

        switch ($type) {
            case FieldType::Email:
                $rules[] = 'email:rfc';
                if ($maxLength !== null) {
                    $rules[] = "max:{$maxLength}";
                }
                break;

            case FieldType::Password:
                $rules[] = 'string';
                $rules[] = 'min:8';
                break;

            case FieldType::Number:
                $rules[] = $step === '1' ? 'integer' : 'numeric';
                break;

            case FieldType::Switch:
            case FieldType::Checkbox:
                $rules[] = 'boolean';
                break;

            case FieldType::Date:
            case FieldType::DateTime:
                $rules[] = 'date';
                break;

            case FieldType::Image:
                $maxKb = (int) config('crud.upload.max_image_size_kb', 2048);
                $mimes = implode(',', (array) config('crud.upload.image_mimes', ['jpg', 'jpeg', 'png', 'webp']));
                $rules[] = 'image';
                $rules[] = "mimes:{$mimes}";
                $rules[] = "max:{$maxKb}";
                break;

            case FieldType::File:
                $maxKb = (int) config('crud.upload.max_file_size_kb', 5120);
                $mimes = implode(',', (array) config('crud.upload.file_mimes', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip']));
                $rules[] = 'file';
                $rules[] = "mimes:{$mimes}";
                $rules[] = "max:{$maxKb}";
                break;

            case FieldType::Textarea:
                $rules[] = in_array(strtolower($dbType), ['json', 'jsonb'], true) ? 'json' : 'string';
                break;

            case FieldType::Wysiwyg:
                $rules[] = 'string';
                break;

            default:
                if ($isUuid) {
                    $rules[] = 'uuid';
                } else {
                    $rules[] = 'string';
                    if ($maxLength !== null) {
                        $rules[] = "max:{$maxLength}";
                    }
                }
                break;
        }

        return $rules;
    }

    /**
     * @param  class-string<BackedEnum>  $enumClass
     * @return array<string|int, string>
     */
    public function extractEnumOptions(string $enumClass): array
    {
        $options = [];
        foreach ($enumClass::cases() as $case) {
            $options[$case->value] = method_exists($case, 'label')
                ? (string) $case->label()
                : Str::headline($case->name);
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    protected function parseDbEnumOptions(string $fullType): array
    {
        if (preg_match("/enum\((.*)\)/i", $fullType, $matches) !== 1) {
            return [];
        }

        preg_match_all("/'([^']+)'/", $matches[1], $values);
        $options = [];
        foreach ($values[1] ?? [] as $value) {
            $options[$value] = Str::headline($value);
        }

        return $options;
    }

    protected function isBooleanType(string $name, string $typeName, string $fullType, ?string $cast): bool
    {
        if (in_array($cast, ['bool', 'boolean'], true)) {
            return true;
        }

        if (in_array($typeName, ['bool', 'boolean', 'bit'], true)) {
            return true;
        }

        if ($typeName === 'tinyint' && str_starts_with($fullType, 'tinyint(1)')) {
            return true;
        }

        if (in_array($typeName, ['tinyint', 'smallint', 'int', 'integer'], true)) {
            $prefixes = (array) config('crud.schema.boolean_prefixes', ['is_', 'has_', 'can_']);
            foreach ($prefixes as $prefix) {
                if (str_starts_with($name, (string) $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $keywords
     */
    protected function matchesKeyword(string $name, array $keywords): bool
    {
        $lower = strtolower($name);
        foreach ($keywords as $keyword) {
            $kw = strtolower((string) $keyword);
            if ($kw !== '' && ($lower === $kw || str_contains($lower, $kw))) {
                return true;
            }
        }

        return false;
    }
}
