<?php

declare(strict_types=1);

namespace App\Support\Crud\Data;

readonly class ResourceDefinition
{
    /**
     * @param  class-string  $modelClass
     * @param  array<int, string>  $middleware
     * @param  array<int, string>  $exceptActions
     * @param  array<string, FieldDefinition>  $fields
     * @param  array<string, RelationDefinition>  $relations
     * @param  array<string, ActionDefinition>  $actions
     */
    public function __construct(
        public string $modelClass,
        public string $table,
        public string $slug,
        public string $label,
        public string $pluralLabel,
        public string $icon = 'heroicon-o-rectangle-stack',
        public ?string $group = null,
        public string $primaryKey = 'id',
        public bool $usesUuids = false,
        public bool $usesSoftDeletes = false,
        public bool $usesAuditTrail = false,
        public int $perPage = 15,
        public string $defaultSort = 'created_at',
        public string $defaultDirection = 'desc',
        public ?string $displayColumn = null,
        public bool $searchable = true,
        public array $middleware = ['web'],
        public ?string $serviceClass = null,
        public ?string $storeRequestClass = null,
        public ?string $updateRequestClass = null,
        public array $exceptActions = [],
        public array $fields = [],
        public array $relations = [],
        public array $actions = [],
    ) {}

    /**
     * @return array<string, FieldDefinition>
     */
    public function indexFields(): array
    {
        return array_filter(
            $this->fields,
            static fn (FieldDefinition $field): bool => $field->showInIndex && ! $field->isHidden
        );
    }

    /**
     * @return array<string, FieldDefinition>
     */
    public function formFields(): array
    {
        return array_filter(
            $this->fields,
            static fn (FieldDefinition $field): bool => $field->showInForm && $field->isFillable
        );
    }

    /**
     * @return array<string, FieldDefinition>
     */
    public function detailFields(): array
    {
        return array_filter(
            $this->fields,
            static fn (FieldDefinition $field): bool => $field->showInDetail && ! $field->isHidden
        );
    }

    /**
     * @return array<int, string>
     */
    public function searchableColumns(): array
    {
        return array_values(array_map(
            static fn (FieldDefinition $field): string => $field->name,
            array_filter($this->fields, static fn (FieldDefinition $field): bool => $field->searchable && ! $field->isHidden)
        ));
    }

    /**
     * @return array<int, string>
     */
    public function sortableColumns(): array
    {
        return array_values(array_map(
            static fn (FieldDefinition $field): string => $field->name,
            array_filter($this->fields, static fn (FieldDefinition $field): bool => $field->sortable && ! $field->isHidden)
        ));
    }

    /**
     * @return array<string, FieldDefinition>
     */
    public function filterableFields(): array
    {
        return array_filter(
            $this->fields,
            static fn (FieldDefinition $field): bool => $field->filterable && ! $field->isHidden
        );
    }

    public function hasFileFields(): bool
    {
        foreach ($this->formFields() as $field) {
            if ($field->hasFileUpload()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function belongsToRelationMethods(): array
    {
        return $this->relationMethodsByType('belongsTo');
    }

    /**
     * @return array<string, RelationDefinition>
     */
    public function belongsToManyRelations(): array
    {
        return array_filter(
            $this->relations,
            static fn (RelationDefinition $relation): bool => $relation->type === 'belongsToMany'
        );
    }

    /**
     * @return array<string, RelationDefinition>
     */
    public function hasManyRelations(): array
    {
        return array_filter(
            $this->relations,
            static fn (RelationDefinition $relation): bool => $relation->type === 'hasMany'
        );
    }

    /**
     * @return array<int, string>
     */
    protected function relationMethodsByType(string $type): array
    {
        $methods = array_map(
            static fn (RelationDefinition $relation): string => $relation->method,
            array_filter($this->relations, static fn (RelationDefinition $relation): bool => $relation->type === $type)
        );

        return array_values(array_unique($methods));
    }

    public function allowsAction(string $action): bool
    {
        return ! in_array($action, $this->exceptActions, true);
    }
}
