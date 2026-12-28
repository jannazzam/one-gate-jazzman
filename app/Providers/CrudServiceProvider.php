<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Crud\AuditFeedBuilder;
use App\Support\Crud\ColumnTypeMapper;
use App\Support\Crud\ResourceRegistry;
use App\Support\Crud\SchemaIntrospector;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class CrudServiceProvider extends ServiceProvider
{
    /**
     * Register any CRUD workspace services.
     */
    public function register(): void
    {
        if (file_exists($configPath = config_path('crud.php'))) {
            $this->mergeConfigFrom($configPath, 'crud');
        }

        $this->app->singleton(ColumnTypeMapper::class);
        $this->app->singleton(SchemaIntrospector::class);
        $this->app->singleton(ResourceRegistry::class);
    }

    /**
     * Bootstrap any CRUD workspace services.
     */
    public function boot(): void
    {
        $this->registerBlueprintMacros();

        if (! config('crud.enabled', true)) {
            return;
        }

        if (file_exists($routesPath = base_path('routes/crud.php'))) {
            $this->loadRoutesFrom($routesPath);
        }

        View::composer('components.layout.app', function ($view): void {
            $data = $view->getData();
            if (empty($data['sidebarItems'])) {
                $view->with('sidebarItems', app(ResourceRegistry::class)->navigationItems());
            }
        });

        View::composer('components.layout.topbar', function ($view): void {
            if (! auth()->check()) {
                return;
            }

            $data = $view->getData();
            if (! array_key_exists('notifications', $data)) {
                $registry = app(ResourceRegistry::class);
                $authorized = array_filter(
                    $registry->all(),
                    static fn ($def): bool => Gate::getPolicyFor($def->modelClass) === null
                        || Gate::allows('viewAny', $def->modelClass)
                );
                $items = app(AuditFeedBuilder::class)->latest($authorized, 6);
                $view->with('notifications', $items);
            }
        });
    }

    protected function registerBlueprintMacros(): void
    {
        if (! Blueprint::hasMacro('uuidPrimary')) {
            Blueprint::macro('uuidPrimary', function (string $column = 'id'): ColumnDefinition {
                /** @var Blueprint $this */
                return $this->uuid($column)->primary();
            });
        }

        if (! Blueprint::hasMacro('auditable')) {
            Blueprint::macro('auditable', function (bool $softDeletes = true, bool $deletedBy = true, bool $constrained = true): void {
                /** @var Blueprint $this */
                $userTable = (string) config('crud.audit.user_table', 'users');
                $createdByCol = (string) config('crud.audit.columns.created_by', 'created_by');
                $updatedByCol = (string) config('crud.audit.columns.updated_by', 'updated_by');
                $deletedByCol = (string) config('crud.audit.columns.deleted_by', 'deleted_by');

                $columns = [$createdByCol, $updatedByCol];
                if ($softDeletes && $deletedBy) {
                    $columns[] = $deletedByCol;
                }

                foreach ($columns as $column) {
                    if ($constrained) {
                        $this->foreignUuid($column)->nullable()->constrained($userTable)->nullOnDelete();
                    } else {
                        $this->uuid($column)->nullable()->index();
                    }
                }

                $this->timestamps();

                if ($softDeletes) {
                    $this->softDeletes();
                }
            });
        }

        if (! Blueprint::hasMacro('dropAuditable')) {
            Blueprint::macro('dropAuditable', function (bool $softDeletes = true, bool $deletedBy = true, bool $constrained = true): void {
                /** @var Blueprint $this */
                $createdByCol = (string) config('crud.audit.columns.created_by', 'created_by');
                $updatedByCol = (string) config('crud.audit.columns.updated_by', 'updated_by');
                $deletedByCol = (string) config('crud.audit.columns.deleted_by', 'deleted_by');

                $columns = [];
                if ($softDeletes && $deletedBy) {
                    $columns[] = $deletedByCol;
                }
                $columns[] = $updatedByCol;
                $columns[] = $createdByCol;

                foreach ($columns as $column) {
                    if ($constrained) {
                        $this->dropConstrainedForeignId($column);
                    } else {
                        $this->dropColumn($column);
                    }
                }

                $this->dropTimestamps();

                if ($softDeletes) {
                    $this->dropSoftDeletes();
                }
            });
        }
    }
}
