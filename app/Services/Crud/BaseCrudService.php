<?php

declare(strict_types=1);

namespace App\Services\Crud;

use App\Enums\FieldType;
use App\Support\Crud\Data\FieldDefinition;
use App\Support\Crud\Data\ResourceDefinition;
use App\Support\Crud\FileUploadHelper;
use App\Support\Crud\Formatters;
use BackedEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BaseCrudService
{
    public function paginate(Request $request, ResourceDefinition $definition): LengthAwarePaginator
    {
        $query = $this->buildIndexQuery($request, $definition);

        $perPageOptions = (array) config('crud.pagination.per_page_options', [10, 15, 25, 50, 100]);
        $requestedPerPage = (int) $request->query('per_page', $definition->perPage);
        $perPage = in_array($requestedPerPage, $perPageOptions, true) ? $requestedPerPage : $definition->perPage;

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{total: int, secondLabel: string, secondValue: int, trashed: int}
     */
    public function summaryStats(ResourceDefinition $definition): array
    {
        $modelClass = $definition->modelClass;
        $total = $modelClass::query()->count();

        $booleanField = collect($definition->fields)->first(
            static fn (FieldDefinition $field): bool => in_array($field->type, [FieldType::Switch, FieldType::Checkbox], true)
                && in_array($field->name, ['is_active', 'active'], true)
        );

        $instance = new $modelClass;

        if ($booleanField !== null) {
            $secondLabel = 'Aktif';
            $secondValue = $modelClass::query()->where($booleanField->name, true)->count();
        } elseif ($instance->usesTimestamps()) {
            $secondLabel = '7 Hari Terakhir';
            $secondValue = $modelClass::query()->where($instance->getCreatedAtColumn(), '>=', now()->subDays(7))->count();
        } else {
            $secondLabel = 'Total Data';
            $secondValue = $total;
        }

        $trashed = $definition->usesSoftDeletes
            ? $modelClass::onlyTrashed()->count()
            : 0;

        return [
            'total' => $total,
            'secondLabel' => $secondLabel,
            'secondValue' => $secondValue,
            'trashed' => $trashed,
        ];
    }

    /**
     * @return Builder<Model>
     */
    public function buildIndexQuery(Request $request, ResourceDefinition $definition): Builder
    {
        $modelClass = $definition->modelClass;

        /** @var Builder<Model> $query */
        $query = $modelClass::query();

        $relations = $definition->belongsToRelationMethods();
        if ($relations !== []) {
            $query->with($relations);
        }

        if ($definition->usesSoftDeletes && $request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        $this->applySearch($query, $request, $definition);
        $this->applyFilters($query, $request, $definition);

        $query = $this->modifyIndexQuery($query, $request, $definition);

        $this->applySorting($query, $request, $definition);

        return $query;
    }

    public function findRecord(ResourceDefinition $definition, string $id, bool $withTrashed = false): Model
    {
        $modelClass = $definition->modelClass;

        /** @var Builder<Model> $query */
        $query = $modelClass::query();

        if ($definition->usesSoftDeletes && $withTrashed) {
            $query->withTrashed();
        }

        $relations = array_merge(
            $definition->belongsToRelationMethods(),
            array_map(static fn ($r): string => $r->method, $definition->belongsToManyRelations()),
            array_map(static fn ($r): string => $r->method, $definition->hasManyRelations()),
        );
        if ($definition->usesAuditTrail) {
            $relations = array_merge($relations, ['creator', 'updater', 'deleter']);
        }

        $relations = array_values(array_unique($relations));
        if ($relations !== []) {
            $query->with($relations);
        }

        return $query->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(ResourceDefinition $definition, array $data): Model
    {
        return DB::transaction(function () use ($definition, $data): Model {
            $payload = $this->preparePayload($definition, $data);
            $payload = $this->beforeStore($payload, $definition);

            $modelClass = $definition->modelClass;
            /** @var Model $record */
            $record = $modelClass::create($payload);

            $this->syncBelongsToMany($definition, $record, $data);
            $this->afterStore($record, $payload, $definition);

            return $record;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ResourceDefinition $definition, Model $record, array $data): Model
    {
        return DB::transaction(function () use ($definition, $record, $data): Model {
            $payload = $this->preparePayload($definition, $data, $record);
            $payload = $this->beforeUpdate($record, $payload, $definition);

            $record->update($payload);

            $this->syncBelongsToMany($definition, $record, $data);
            $this->afterUpdate($record, $payload, $definition);

            return $record;
        });
    }

    public function destroy(ResourceDefinition $definition, Model $record): void
    {
        DB::transaction(function () use ($definition, $record): void {
            $this->beforeDelete($record, $definition);

            $filePaths = $definition->usesSoftDeletes ? [] : $this->collectFilePaths($definition, $record);

            $record->delete();

            foreach ($filePaths as $item) {
                FileUploadHelper::delete($item['path'], $item['disk']);
            }

            $this->afterDelete($record, $definition);
        });
    }

    public function restore(ResourceDefinition $definition, Model $record): void
    {
        if (! $definition->usesSoftDeletes || ! method_exists($record, 'restore')) {
            return;
        }

        DB::transaction(static function () use ($record): void {
            $record->restore();
        });
    }

    public function forceDelete(ResourceDefinition $definition, Model $record): void
    {
        if (! $definition->usesSoftDeletes || ! method_exists($record, 'forceDelete')) {
            return;
        }

        DB::transaction(function () use ($definition, $record): void {
            $this->beforeDelete($record, $definition);

            $filePaths = $this->collectFilePaths($definition, $record);
            $record->forceDelete();

            foreach ($filePaths as $item) {
                FileUploadHelper::delete($item['path'], $item['disk']);
            }

            $this->afterDelete($record, $definition);
        });
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function bulkDestroy(ResourceDefinition $definition, array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        $modelClass = $definition->modelClass;
        $hasPolicy = Gate::getPolicyFor($modelClass) !== null;
        $count = 0;

        foreach ($modelClass::query()->whereKey($ids)->get() as $record) {
            if ($hasPolicy && Gate::denies('delete', $record)) {
                continue;
            }
            $this->destroy($definition, $record);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $ids
     */
    public function bulkRestore(ResourceDefinition $definition, array $ids): int
    {
        if ($ids === [] || ! $definition->usesSoftDeletes) {
            return 0;
        }

        $modelClass = $definition->modelClass;
        $hasPolicy = Gate::getPolicyFor($modelClass) !== null;
        $count = 0;

        foreach ($modelClass::onlyTrashed()->whereKey($ids)->get() as $record) {
            if ($hasPolicy && Gate::denies('restore', $record)) {
                continue;
            }
            $this->restore($definition, $record);
            $count++;
        }

        return $count;
    }

    public function exportCsv(Request $request, ResourceDefinition $definition): StreamedResponse
    {
        $fields = $definition->indexFields();
        $query = $this->buildIndexQuery($request, $definition);
        $filename = $definition->slug.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query, $fields): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = array_map(static fn ($f): string => $f->label, $fields);
            fputcsv($handle, $headers);

            $query->chunk(200, function ($rows) use ($handle, $fields): void {
                foreach ($rows as $row) {
                    $line = [];
                    foreach ($fields as $field) {
                        $line[] = $this->formatExportValue($row, $field);
                    }
                    fputcsv($handle, $line);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function lookupRelation(ResourceDefinition $definition, string $fieldName, string $search = '', int $limit = 30): array
    {
        $relation = $definition->relations[$fieldName] ?? null;
        if ($relation === null) {
            return [];
        }

        $relatedClass = $relation->relatedModel;
        $query = $relatedClass::query()->orderBy($relation->displayColumn);

        $search = trim($search);
        if ($search !== '') {
            $query->whereLike($relation->displayColumn, "%{$search}%", caseSensitive: false);
        }

        return $query->limit($limit)
            ->get([$relation->ownerKey, $relation->displayColumn])
            ->map(static fn (Model $item): array => [
                'value' => (string) $item->getAttribute($relation->ownerKey),
                'label' => (string) $item->getAttribute($relation->displayColumn),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function relationOptions(ResourceDefinition $definition): array
    {
        $options = [];

        foreach ($definition->relations as $relKey => $relation) {
            if (! in_array($relation->type, ['belongsTo', 'belongsToMany'], true)) {
                continue;
            }

            $relatedClass = $relation->relatedModel;
            $records = $relatedClass::query()
                ->orderBy($relation->displayColumn)
                ->limit(250)
                ->get([$relation->ownerKey, $relation->displayColumn]);

            $mapped = [];
            foreach ($records as $item) {
                $mapped[(string) $item->getAttribute($relation->ownerKey)] = (string) $item->getAttribute($relation->displayColumn);
            }

            $options[$relKey] = $mapped;
        }

        return $options;
    }

    /**
     * Override in custom service subclasses to customize the index query.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected function modifyIndexQuery(Builder $query, Request $request, ResourceDefinition $definition): Builder
    {
        return $query;
    }

    /**
     * Override in custom service subclasses before creating a record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeStore(array $data, ResourceDefinition $definition): array
    {
        return $data;
    }

    /**
     * Override in custom service subclasses after creating a record.
     *
     * @param  array<string, mixed>  $data
     */
    protected function afterStore(Model $record, array $data, ResourceDefinition $definition): void
    {
        //
    }

    /**
     * Override in custom service subclasses before updating a record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeUpdate(Model $record, array $data, ResourceDefinition $definition): array
    {
        return $data;
    }

    /**
     * Override in custom service subclasses after updating a record.
     *
     * @param  array<string, mixed>  $data
     */
    protected function afterUpdate(Model $record, array $data, ResourceDefinition $definition): void
    {
        //
    }

    /**
     * Override in custom service subclasses before deleting a record.
     */
    protected function beforeDelete(Model $record, ResourceDefinition $definition): void
    {
        //
    }

    /**
     * Override in custom service subclasses after deleting a record.
     */
    protected function afterDelete(Model $record, ResourceDefinition $definition): void
    {
        //
    }

    /**
     * @param  Builder<Model>  $query
     */
    protected function applySearch(Builder $query, Request $request, ResourceDefinition $definition): void
    {
        if (! $definition->searchable) {
            return;
        }

        $search = trim((string) $request->query('search', ''));
        if ($search === '') {
            return;
        }

        $searchableFields = array_filter(
            $definition->fields,
            static fn (FieldDefinition $field): bool => ! $field->isHidden
                && ($field->searchable || ($field->relation !== null && $field->relation->type === 'belongsTo' && $field->showInIndex))
        );

        if ($searchableFields === []) {
            return;
        }

        $query->where(function (Builder $subQuery) use ($searchableFields, $search): void {
            foreach ($searchableFields as $field) {
                if ($field->searchable) {
                    $subQuery->orWhereLike($field->name, "%{$search}%", caseSensitive: false);
                }

                if ($field->relation !== null && $field->relation->type === 'belongsTo') {
                    $relation = $field->relation;
                    $subQuery->orWhereHas($relation->method, static function (Builder $relQuery) use ($relation, $search): void {
                        $relQuery->whereLike($relation->displayColumn, "%{$search}%", caseSensitive: false);
                    });
                }
            }
        });
    }

    /**
     * @param  Builder<Model>  $query
     */
    protected function applyFilters(Builder $query, Request $request, ResourceDefinition $definition): void
    {
        $filters = (array) $request->query('filter', []);

        foreach ($definition->filterableFields() as $field) {
            $rawValue = $filters[$field->name] ?? $request->query($field->name);
            if ($rawValue === null || $rawValue === '') {
                continue;
            }

            if ($field->type === FieldType::Switch || $field->type === FieldType::Checkbox) {
                $query->where($field->name, filter_var($rawValue, FILTER_VALIDATE_BOOLEAN));
            } else {
                $query->where($field->name, $rawValue);
            }
        }

        $dateColumn = isset($definition->fields['created_at']) ? 'created_at' : null;
        if ($dateColumn !== null) {
            $dateFrom = $filters['date_from'] ?? $request->query('date_from');
            $dateTo = $filters['date_to'] ?? $request->query('date_to');

            if (is_string($dateFrom) && $dateFrom !== '') {
                $query->whereDate($dateColumn, '>=', $dateFrom);
            }
            if (is_string($dateTo) && $dateTo !== '') {
                $query->whereDate($dateColumn, '<=', $dateTo);
            }
        }
    }

    /**
     * @param  Builder<Model>  $query
     */
    protected function applySorting(Builder $query, Request $request, ResourceDefinition $definition): void
    {
        $allowedSorts = array_unique(array_merge(
            $definition->sortableColumns(),
            ['created_at', 'updated_at', $definition->primaryKey]
        ));

        $requestedSort = (string) $request->query('sort', $definition->defaultSort);
        $sortColumn = in_array($requestedSort, $allowedSorts, true) ? $requestedSort : $definition->defaultSort;

        $direction = strtolower((string) $request->query('direction', $definition->defaultDirection));
        $sortDirection = in_array($direction, ['asc', 'desc'], true) ? $direction : 'desc';

        if (isset($definition->fields[$sortColumn]) || in_array($sortColumn, ['created_at', 'updated_at', $definition->primaryKey], true)) {
            $query->orderBy($sortColumn, $sortDirection);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function preparePayload(ResourceDefinition $definition, array $data, ?Model $existingRecord = null): array
    {
        $payload = [];

        foreach ($definition->formFields() as $field) {
            if ($field->relation !== null && $field->relation->type === 'belongsToMany') {
                continue;
            }

            $name = $field->name;
            if (! array_key_exists($name, $data)) {
                continue;
            }

            $value = $data[$name];

            if ($field->type === FieldType::Password) {
                if ($existingRecord !== null && ($value === null || $value === '')) {
                    continue;
                }
                $payload[$name] = $value;

                continue;
            }

            if ($field->hasFileUpload()) {
                if ($value instanceof UploadedFile) {
                    $subDir = $field->directory ?? $definition->slug;
                    $payload[$name] = $existingRecord !== null
                        ? FileUploadHelper::replace($value, $existingRecord->getAttribute($name), $subDir, $field->disk)
                        : FileUploadHelper::upload($value, $subDir, $field->disk);
                }

                continue;
            }

            if ($field->type === FieldType::Switch || $field->type === FieldType::Checkbox) {
                $payload[$name] = filter_var($value, FILTER_VALIDATE_BOOLEAN);

                continue;
            }

            $payload[$name] = $value;
        }

        return $payload;
    }

    /**
     * @return array<int, array{path: string, disk: ?string}>
     */
    protected function collectFilePaths(ResourceDefinition $definition, Model $record): array
    {
        $paths = [];

        foreach ($definition->fields as $field) {
            if (! $field->hasFileUpload()) {
                continue;
            }

            $path = $record->getAttribute($field->name);
            if (is_string($path) && $path !== '') {
                $paths[] = [
                    'path' => $path,
                    'disk' => $field->disk,
                ];
            }
        }

        return $paths;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function syncBelongsToMany(ResourceDefinition $definition, Model $record, array $data): void
    {
        foreach ($definition->belongsToManyRelations() as $relKey => $relation) {
            if (! array_key_exists($relKey, $data)) {
                continue;
            }

            $ids = is_array($data[$relKey]) ? $data[$relKey] : [];
            $record->{$relation->method}()->sync($ids);
        }
    }

    protected function formatExportValue(Model $row, FieldDefinition $field): string
    {
        if ($field->isHidden) {
            return '';
        }

        if ($field->relation !== null) {
            return (string) ($row->{$field->relation->method}?->getAttribute($field->relation->displayColumn) ?? '');
        }

        $val = $row->getAttribute($field->name);

        if ($field->type === FieldType::Switch || $field->type === FieldType::Checkbox) {
            return Formatters::booleanLabel($val);
        }

        if ($field->type === FieldType::Select) {
            if ($val instanceof BackedEnum) {
                return $field->options[$val->value] ?? $val->name;
            }

            return (string) ($field->options[(string) $val] ?? $val ?? '');
        }

        if ($field->type === FieldType::Date) {
            return Formatters::date($val);
        }

        if ($field->type === FieldType::DateTime) {
            return Formatters::datetime($val);
        }

        return (string) ($val ?? '');
    }
}
