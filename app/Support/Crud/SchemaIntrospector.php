<?php

declare(strict_types=1);

namespace App\Support\Crud;

use App\Attributes\CrudField;
use App\Attributes\CrudResource;
use App\Contracts\CrudAction;
use App\Contracts\HasCrudResource;
use App\Enums\FieldType;
use App\Support\Crud\Concerns\HasAuditTrail;
use App\Support\Crud\Data\ActionDefinition;
use App\Support\Crud\Data\FieldDefinition;
use App\Support\Crud\Data\RelationDefinition;
use App\Support\Crud\Data\ResourceDefinition;
use BackedEnum;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use ReflectionClass;

class SchemaIntrospector
{
    /**
     * @var array<string, ResourceDefinition>
     */
    protected array $memoryCache = [];

    public function __construct(
        protected ColumnTypeMapper $typeMapper,
    ) {}

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function introspect(string $modelClass): ResourceDefinition
    {
        /** @var Model $model */
        $model = new $modelClass;
        $connectionName = $model->getConnectionName() ?? (string) config('database.default');
        $cacheKey = $this->cacheKey($modelClass, $connectionName);

        if (isset($this->memoryCache[$cacheKey])) {
            return $this->memoryCache[$cacheKey];
        }

        if (config('crud.cache.enabled', false)) {
            $ttl = (int) config('crud.cache.ttl', 3600);

            return $this->memoryCache[$cacheKey] = Cache::remember(
                $cacheKey,
                $ttl,
                fn (): ResourceDefinition => $this->buildDefinition($model, $modelClass)
            );
        }

        return $this->memoryCache[$cacheKey] = $this->buildDefinition($model, $modelClass);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function forget(string $modelClass): void
    {
        /** @var Model $model */
        $model = new $modelClass;
        $connectionName = $model->getConnectionName() ?? (string) config('database.default');
        $cacheKey = $this->cacheKey($modelClass, $connectionName);

        unset($this->memoryCache[$cacheKey]);
        Cache::forget($cacheKey);
    }

    public function flushMemory(): void
    {
        $this->memoryCache = [];
    }

    protected function cacheKey(string $modelClass, string $connectionName): string
    {
        $prefix = (string) config('crud.cache.prefix', 'crud_schema_');

        return $prefix.$connectionName.'_'.md5($modelClass);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function buildDefinition(Model $model, string $modelClass): ResourceDefinition
    {
        $reflection = new ReflectionClass($modelClass);
        $resourceAttr = $this->resolveResourceAttribute($reflection);
        $fieldOverrides = $this->resolveFieldAttributes($reflection);

        $traits = class_uses_recursive($modelClass);
        $usesUuids = in_array(HasUuids::class, $traits, true);
        $usesSoftDeletes = in_array(SoftDeletes::class, $traits, true);
        $usesAuditTrail = in_array(HasAuditTrail::class, $traits, true);

        $table = $model->getTable();
        $primaryKey = $model->getKeyName();
        $schema = $model->getConnection()->getSchemaBuilder();

        $columns = $schema->getColumns($table);
        $uniqueColumns = $this->resolveUniqueColumns($schema->getIndexes($table));
        $foreignKeys = $this->resolveForeignKeys($schema->getForeignKeys($table));

        $fillable = $model->getFillable();
        $hidden = array_unique(array_merge(
            $model->getHidden(),
            (array) config('crud.schema.hidden_columns', ['password', 'remember_token'])
        ));
        $casts = $model->getCasts();

        $relations = array_merge(
            $this->resolveBelongsToRelations($model, $reflection, $foreignKeys),
            $this->resolveMethodRelations($model, $reflection),
        );

        $excludedForm = (array) config('crud.schema.excluded_form_columns', []);
        $excludedIndex = (array) config('crud.schema.excluded_index_columns', []);
        $auditColumns = $this->auditColumnNames();

        $fields = [];
        foreach ($columns as $position => $column) {
            $name = (string) $column['name'];
            $typeName = (string) ($column['type_name'] ?? 'varchar');
            $fullType = (string) ($column['type'] ?? $typeName);
            $nullable = (bool) ($column['nullable'] ?? false);
            $defaultValue = $column['default'] ?? null;

            $override = $fieldOverrides[$name] ?? null;
            $relation = $relations[$name] ?? null;
            $cast = isset($casts[$name]) ? (string) $casts[$name] : null;

            $isPrimary = $name === $primaryKey;
            $isUuid = $this->typeMapper->isUuidColumn($name, $typeName, $fullType);
            $isHidden = in_array($name, $hidden, true);
            $isAudit = in_array($name, $auditColumns, true);
            $isFillable = in_array($name, $fillable, true);
            $isUnique = in_array($name, $uniqueColumns, true);
            $maxLength = $this->typeMapper->extractMaxLength($typeName, $fullType);

            $mapped = $this->typeMapper->map($name, $typeName, $fullType, $cast, $relation);
            $fieldType = $override?->type ?? $mapped['type'];

            $options = $this->resolveFieldOptions($override, $mapped['options']);
            $enumClass = $mapped['enumClass'];
            $step = $override?->step ?? $mapped['step'];
            $component = $override?->component ?? $fieldType->component();
            $required = $override?->required ?? (! $nullable && ! $isPrimary && ! $isAudit && $fieldType !== FieldType::Switch);

            $rules = $this->resolveRules($override, $name, $fieldType, $fullType, $nullable, $isUuid, $maxLength, $step, $options, $enumClass, $relation);
            $storeRules = $this->normalizeRules($override?->storeRules);
            $updateRules = $this->normalizeRules($override?->updateRules);

            $showInForm = $override?->showInForm ?? (! $isPrimary && ! $isHidden && ! $isAudit && ! in_array($name, $excludedForm, true) && $isFillable);
            $showInIndex = $override?->showInIndex ?? (! $isPrimary && ! $isHidden && ! in_array($name, $excludedIndex, true) && ! in_array($fieldType, [FieldType::Textarea, FieldType::Wysiwyg, FieldType::Password], true));
            $showInDetail = $override?->showInDetail ?? ! $isHidden;

            $searchable = $override?->searchable ?? (! $isHidden && ! $isAudit && ! $isPrimary && in_array($fieldType, [FieldType::Text, FieldType::Email, FieldType::Textarea, FieldType::Wysiwyg], true));
            $sortable = $override?->sortable ?? (! $isHidden && ! $fieldType->isFileUpload() && ! in_array($fieldType, [FieldType::Textarea, FieldType::Wysiwyg], true));
            $filterable = $override?->filterable ?? (! $isHidden && ! $isAudit && in_array($fieldType, [FieldType::Switch, FieldType::Checkbox, FieldType::Select], true));

            $fields[$name] = new FieldDefinition(
                name: $name,
                label: $override?->label ?? Str::headline($relation !== null ? Str::beforeLast($name, '_id') : $name),
                type: $fieldType,
                dbType: $fullType,
                component: $component,
                nullable: $nullable,
                required: $required,
                unique: $isUnique,
                isPrimary: $isPrimary,
                isUuid: $isUuid,
                isFillable: $isFillable,
                isHidden: $isHidden,
                isAudit: $isAudit,
                searchable: $searchable,
                sortable: $sortable,
                filterable: $filterable,
                showInIndex: $showInIndex,
                showInForm: $showInForm,
                showInDetail: $showInDetail,
                order: $override?->order ?? (($position + 1) * 10),
                maxLength: $maxLength,
                placeholder: $override?->placeholder,
                help: $override?->help,
                step: $step,
                rows: $override?->rows,
                defaultValue: $defaultValue,
                options: $options,
                enumClass: $enumClass,
                relation: $relation,
                rules: $rules,
                storeRules: $storeRules,
                updateRules: $updateRules,
                disk: $override?->disk,
                directory: $override?->directory,
            );
        }

        foreach ($relations as $relKey => $relation) {
            if ($relation->type !== 'belongsToMany') {
                continue;
            }

            $override = $fieldOverrides[$relKey] ?? null;
            $relatedUsesUuid = in_array(HasUuids::class, class_uses_recursive($relation->relatedModel), true);

            $fields[$relKey] = new FieldDefinition(
                name: $relKey,
                label: $override?->label ?? Str::headline($relKey),
                type: $override?->type ?? FieldType::CheckboxGroup,
                dbType: 'pivot',
                component: $override?->component ?? FieldType::CheckboxGroup->component(),
                nullable: true,
                required: $override?->required ?? false,
                isFillable: true,
                showInIndex: $override?->showInIndex ?? false,
                showInForm: $override?->showInForm ?? true,
                showInDetail: $override?->showInDetail ?? true,
                order: $override?->order ?? 900,
                help: $override?->help,
                relation: $relation,
                rules: ['nullable', 'array'],
                storeRules: [$relatedUsesUuid ? 'uuid' : 'string'],
                updateRules: [$relatedUsesUuid ? 'uuid' : 'string'],
            );
        }

        uasort($fields, static fn (FieldDefinition $a, FieldDefinition $b): int => $a->order <=> $b->order);

        $baseName = class_basename($modelClass);
        $slug = $resourceAttr?->slug ?? Str::kebab(Str::pluralStudly($baseName));
        $label = $resourceAttr?->label ?? Str::headline($baseName);
        $pluralLabel = $resourceAttr?->pluralLabel ?? Str::plural($label);

        $middleware = $resourceAttr?->middleware ?? (
            config('crud.auth.enabled', false)
                ? (array) config('crud.auth.middleware', ['web', 'auth'])
                : (array) config('crud.route.middleware', ['web'])
        );

        $defaultSort = $resourceAttr?->defaultSort ?? (isset($fields['created_at']) ? 'created_at' : $primaryKey);

        return new ResourceDefinition(
            modelClass: $modelClass,
            table: $table,
            slug: $slug,
            label: $label,
            pluralLabel: $pluralLabel,
            icon: $resourceAttr?->icon ?? 'heroicon-o-rectangle-stack',
            group: $resourceAttr?->group,
            primaryKey: $primaryKey,
            usesUuids: $usesUuids,
            usesSoftDeletes: $usesSoftDeletes,
            usesAuditTrail: $usesAuditTrail,
            perPage: $resourceAttr?->perPage ?? (int) config('crud.pagination.per_page', 15),
            defaultSort: $defaultSort,
            defaultDirection: $resourceAttr?->defaultDirection ?? 'desc',
            displayColumn: $this->resolveModelDisplayColumn($model, $fields),
            searchable: $resourceAttr?->searchable ?? true,
            middleware: $middleware,
            serviceClass: $resourceAttr?->service,
            storeRequestClass: $resourceAttr?->storeRequest,
            updateRequestClass: $resourceAttr?->updateRequest,
            exceptActions: $resourceAttr?->exceptActions ?? [],
            fields: $fields,
            relations: $relations,
            actions: $this->resolveActions($resourceAttr?->actions ?? []),
        );
    }

    /**
     * @param  ReflectionClass<Model>  $reflection
     */
    protected function resolveResourceAttribute(ReflectionClass $reflection): ?CrudResource
    {
        $attributes = $reflection->getAttributes(CrudResource::class);

        return $attributes !== [] ? $attributes[0]->newInstance() : null;
    }

    /**
     * @param  ReflectionClass<Model>  $reflection
     * @return array<string, CrudField>
     */
    protected function resolveFieldAttributes(ReflectionClass $reflection): array
    {
        $fields = [];

        foreach ($reflection->getAttributes(CrudField::class) as $attribute) {
            $instance = $attribute->newInstance();
            $fields[$instance->column] = $instance;
        }

        foreach ($reflection->getProperties() as $property) {
            foreach ($property->getAttributes(CrudField::class) as $attribute) {
                $instance = $attribute->newInstance();
                $fields[$instance->column] = $instance;
            }
        }

        return $fields;
    }

    /**
     * @param  array<int, array<string, mixed>>  $indexes
     * @return array<int, string>
     */
    protected function resolveUniqueColumns(array $indexes): array
    {
        $unique = [];
        foreach ($indexes as $index) {
            if (($index['unique'] ?? false) === true && count($index['columns'] ?? []) === 1) {
                $unique[] = (string) $index['columns'][0];
            }
        }

        return array_values(array_unique($unique));
    }

    /**
     * @param  array<int, array<string, mixed>>  $foreignKeys
     * @return array<string, array{table: string, column: string}>
     */
    protected function resolveForeignKeys(array $foreignKeys): array
    {
        $resolved = [];
        foreach ($foreignKeys as $fk) {
            $localColumns = $fk['columns'] ?? [];
            $foreignColumns = $fk['foreign_columns'] ?? [];
            $foreignTable = (string) ($fk['foreign_table'] ?? '');

            if (count($localColumns) === 1 && count($foreignColumns) === 1 && $foreignTable !== '') {
                $resolved[(string) $localColumns[0]] = [
                    'table' => $foreignTable,
                    'column' => (string) $foreignColumns[0],
                ];
            }
        }

        return $resolved;
    }

    /**
     * @param  ReflectionClass<Model>  $reflection
     * @param  array<string, array{table: string, column: string}>  $foreignKeys
     * @return array<string, RelationDefinition>
     */
    protected function resolveBelongsToRelations(Model $model, ReflectionClass $reflection, array $foreignKeys): array
    {
        $relations = [];
        $auditColumns = $this->auditColumnNames();

        foreach ($foreignKeys as $fkColumn => $fkMeta) {
            if (in_array($fkColumn, $auditColumns, true)) {
                continue;
            }

            $candidateMethod = Str::camel(Str::beforeLast($fkColumn, '_id'));
            if (! $reflection->hasMethod($candidateMethod)) {
                continue;
            }

            $method = $reflection->getMethod($candidateMethod);
            if (! $method->isPublic() || $method->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            $relation = $model->{$candidateMethod}();
            if (! $relation instanceof BelongsTo) {
                continue;
            }

            $related = $relation->getRelated();
            $displayColumn = $this->guessRelatedDisplayColumn($related);

            $relations[$fkColumn] = new RelationDefinition(
                method: $candidateMethod,
                foreignKey: $fkColumn,
                relatedModel: $related::class,
                relatedTable: $fkMeta['table'],
                ownerKey: $relation->getOwnerKeyName(),
                displayColumn: $displayColumn,
                type: 'belongsTo',
            );
        }

        return $relations;
    }

    /**
     * Detect BelongsToMany and HasMany relationships via typed Model methods.
     *
     * @param  ReflectionClass<Model>  $reflection
     * @return array<string, RelationDefinition>
     */
    protected function resolveMethodRelations(Model $model, ReflectionClass $reflection): array
    {
        $relations = [];

        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }

            if ($method->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            $returnType = $method->getReturnType();
            if (! $returnType instanceof \ReflectionNamedType) {
                continue;
            }

            $typeName = $returnType->getName();
            if ($typeName !== BelongsToMany::class && $typeName !== HasMany::class) {
                continue;
            }

            $methodName = $method->getName();
            $relation = $model->{$methodName}();
            $related = $relation->getRelated();

            if ($relation instanceof BelongsToMany) {
                $relations[$methodName] = new RelationDefinition(
                    method: $methodName,
                    foreignKey: $relation->getRelatedPivotKeyName(),
                    relatedModel: $related::class,
                    relatedTable: $related->getTable(),
                    ownerKey: $related->getKeyName(),
                    displayColumn: $this->guessRelatedDisplayColumn($related),
                    type: 'belongsToMany',
                );
            } elseif ($relation instanceof HasMany) {
                $relations["hasMany:{$methodName}"] = new RelationDefinition(
                    method: $methodName,
                    foreignKey: $relation->getForeignKeyName(),
                    relatedModel: $related::class,
                    relatedTable: $related->getTable(),
                    ownerKey: $related->getKeyName(),
                    displayColumn: $this->guessRelatedDisplayColumn($related),
                    type: 'hasMany',
                );
            }
        }

        return $relations;
    }

    protected function guessRelatedDisplayColumn(Model $related): string
    {
        if ($related instanceof HasCrudResource && ($explicit = $related->crudDisplayColumn()) !== null) {
            return $explicit;
        }

        $columns = $related->getConnection()->getSchemaBuilder()->getColumnListing($related->getTable());
        $candidates = (array) config('crud.schema.display_column_candidates', ['name', 'title', 'label', 'code', 'slug', 'email']);

        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return (string) $candidate;
            }
        }

        return $related->getKeyName();
    }

    /**
     * @param  array<string|int, string>  $defaultOptions
     * @return array<string|int, string>
     */
    protected function resolveFieldOptions(?CrudField $override, array $defaultOptions): array
    {
        if ($override === null || $override->options === null) {
            return $defaultOptions;
        }

        if (is_string($override->options) && enum_exists($override->options) && is_subclass_of($override->options, BackedEnum::class)) {
            return $this->typeMapper->extractEnumOptions($override->options);
        }

        return is_array($override->options) ? $override->options : $defaultOptions;
    }

    /**
     * @param  array<string|int, string>  $options
     * @return array<int, mixed>
     */
    protected function resolveRules(
        ?CrudField $override,
        string $name,
        FieldType $type,
        string $fullType,
        bool $nullable,
        bool $isUuid,
        ?int $maxLength,
        ?string $step,
        array $options,
        ?string $enumClass,
        ?RelationDefinition $relation,
    ): array {
        if ($override !== null && $override->rules !== null) {
            return $this->normalizeRules($override->rules);
        }

        return $this->typeMapper->inferValidationRules(
            name: $name,
            type: $type,
            dbType: $fullType,
            nullable: $nullable,
            isUuid: $isUuid,
            maxLength: $maxLength,
            step: $step,
            options: $options,
            enumClass: $enumClass,
            relation: $relation,
        );
    }

    /**
     * @param  array<int, mixed>|string|null  $rules
     * @return array<int, mixed>
     */
    protected function normalizeRules(array|string|null $rules): array
    {
        if ($rules === null) {
            return [];
        }

        return is_string($rules) ? explode('|', $rules) : $rules;
    }

    /**
     * @param  array<string, FieldDefinition>  $fields
     */
    protected function resolveModelDisplayColumn(Model $model, array $fields): ?string
    {
        if ($model instanceof HasCrudResource && ($explicit = $model->crudDisplayColumn()) !== null) {
            return $explicit;
        }

        $candidates = (array) config('crud.schema.display_column_candidates', ['name', 'title', 'label', 'code', 'slug', 'email']);
        foreach ($candidates as $candidate) {
            if (isset($fields[$candidate])) {
                return (string) $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<int, class-string>  $actionClasses
     * @return array<string, ActionDefinition>
     */
    protected function resolveActions(array $actionClasses): array
    {
        $actions = [];
        foreach ($actionClasses as $actionClass) {
            if (! class_exists($actionClass) || ! is_subclass_of($actionClass, CrudAction::class)) {
                continue;
            }

            /** @var CrudAction $instance */
            $instance = app($actionClass);
            $actions[$instance->name()] = new ActionDefinition(
                className: $actionClass,
                name: $instance->name(),
                label: $instance->label(),
                icon: $instance->icon(),
                variant: $instance->variant(),
                requiresConfirmation: $instance->requiresConfirmation(),
                confirmMessage: $instance->confirmMessage(),
                supportsRow: $instance->supportsRow(),
                supportsBulk: $instance->supportsBulk(),
            );
        }

        return $actions;
    }

    /**
     * @return array<int, string>
     */
    protected function auditColumnNames(): array
    {
        $cols = (array) config('crud.audit.columns', []);

        return array_values(array_unique(array_merge(
            array_values($cols),
            ['created_at', 'updated_at', 'deleted_at']
        )));
    }
}
