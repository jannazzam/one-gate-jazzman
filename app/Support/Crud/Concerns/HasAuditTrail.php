<?php

declare(strict_types=1);

namespace App\Support\Crud\Concerns;

use App\Models\User;
use App\Observers\AuditableObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasAuditTrail
{
    /**
     * Boot the audit trail trait and bind AuditableObserver lifecycle events.
     */
    public static function bootHasAuditTrail(): void
    {
        foreach (['creating', 'updating', 'deleting', 'restoring'] as $event) {
            if ($event === 'restoring' && ! method_exists(static::class, 'restoring')) {
                continue;
            }

            static::{$event}(static function (Model $model) use ($event): void {
                app(AuditableObserver::class)->{$event}($model);
            });
        }
    }

    /**
     * The user who created this record.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            $this->auditUserModel(),
            $this->auditColumnName('created_by')
        );
    }

    /**
     * The user who last updated this record.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(
            $this->auditUserModel(),
            $this->auditColumnName('updated_by')
        );
    }

    /**
     * The user who soft-deleted this record.
     */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(
            $this->auditUserModel(),
            $this->auditColumnName('deleted_by')
        );
    }

    protected function auditUserModel(): string
    {
        return (string) config('crud.audit.user_model', User::class);
    }

    protected function auditColumnName(string $key): string
    {
        return (string) config("crud.audit.columns.{$key}", $key);
    }
}
