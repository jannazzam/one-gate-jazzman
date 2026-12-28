<?php

declare(strict_types=1);

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditableObserver
{
    /**
     * Cached table column lookups keyed by "connection:table".
     *
     * @var array<string, array<string, int>>
     */
    protected static array $columnCache = [];

    /**
     * Handle the Model "creating" event.
     */
    public function creating(Model $model): void
    {
        if (! config('crud.audit.enabled', true)) {
            return;
        }

        $actorId = $this->resolveActorId();
        if ($actorId === null) {
            return;
        }

        $createdBy = $this->columnName('created_by');
        if ($this->hasColumn($model, $createdBy)
            && ! $model->isDirty($createdBy)
            && $model->getAttribute($createdBy) === null) {
            $model->setAttribute($createdBy, $actorId);
        }

        if (config('crud.audit.set_updated_by_on_create', true)) {
            $updatedBy = $this->columnName('updated_by');
            if ($this->hasColumn($model, $updatedBy)
                && ! $model->isDirty($updatedBy)
                && $model->getAttribute($updatedBy) === null) {
                $model->setAttribute($updatedBy, $actorId);
            }
        }
    }

    /**
     * Handle the Model "updating" event.
     */
    public function updating(Model $model): void
    {
        if (! config('crud.audit.enabled', true)) {
            return;
        }

        $actorId = $this->resolveActorId();
        if ($actorId === null) {
            return;
        }

        $updatedBy = $this->columnName('updated_by');
        if ($this->hasColumn($model, $updatedBy) && ! $model->isDirty($updatedBy)) {
            $model->setAttribute($updatedBy, $actorId);
        }
    }

    /**
     * Handle the Model "deleting" event (captures actor on soft delete).
     */
    public function deleting(Model $model): void
    {
        if (! config('crud.audit.enabled', true)) {
            return;
        }

        if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
            return;
        }

        $actorId = $this->resolveActorId();
        if ($actorId === null) {
            return;
        }

        $deletedBy = $this->columnName('deleted_by');
        if ($this->hasColumn($model, $deletedBy)) {
            $model->setAttribute($deletedBy, $actorId);
            $model->saveQuietly();
        }
    }

    /**
     * Handle the Model "restoring" event.
     */
    public function restoring(Model $model): void
    {
        if (! config('crud.audit.enabled', true)) {
            return;
        }

        $deletedBy = $this->columnName('deleted_by');
        if ($this->hasColumn($model, $deletedBy)) {
            $model->setAttribute($deletedBy, null);
        }

        $actorId = $this->resolveActorId();
        $updatedBy = $this->columnName('updated_by');
        if ($actorId !== null && $this->hasColumn($model, $updatedBy) && ! $model->isDirty($updatedBy)) {
            $model->setAttribute($updatedBy, $actorId);
        }
    }

    /**
     * Clear the cached schema column lookup table.
     */
    public static function flushColumnCache(): void
    {
        self::$columnCache = [];
    }

    protected function resolveActorId(): string|int|null
    {
        $id = Auth::id();

        return $id === null || $id === '' ? null : $id;
    }

    protected function columnName(string $key): string
    {
        return (string) config("crud.audit.columns.{$key}", $key);
    }

    protected function hasColumn(Model $model, string $column): bool
    {
        $connection = $model->getConnectionName() ?? (string) config('database.default');
        $table = $model->getTable();
        $cacheKey = "{$connection}:{$table}";

        if (! array_key_exists($cacheKey, self::$columnCache)) {
            $columns = $model->getConnection()->getSchemaBuilder()->getColumnListing($table);
            self::$columnCache[$cacheKey] = array_flip($columns);
        }

        return isset(self::$columnCache[$cacheKey][$column]);
    }
}
