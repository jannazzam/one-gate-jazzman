<?php

declare(strict_types=1);

use App\Http\Controllers\Crud\ResourceCrudController;
use App\Support\Crud\ResourceRegistry;
use Illuminate\Support\Facades\Route;

$registry = app(ResourceRegistry::class);
$resources = $registry->all();

if ($resources === []) {
    return;
}

$routePrefix = trim((string) config('crud.route.prefix', ''), '/');
$namePrefix = (string) config('crud.route.name_prefix', 'crud.');

Route::prefix($routePrefix)
    ->name($namePrefix)
    ->group(function () use ($resources): void {
        foreach ($resources as $definition) {
            Route::middleware($definition->middleware)
                ->prefix($definition->slug)
                ->name("{$definition->slug}.")
                ->group(function () use ($definition): void {
                    $slug = $definition->slug;

                    Route::get('/', [ResourceCrudController::class, 'index'])
                        ->name('index')
                        ->defaults('crud_resource', $slug);
                    Route::get('/create', [ResourceCrudController::class, 'create'])
                        ->name('create')
                        ->defaults('crud_resource', $slug);
                    Route::get('/export', [ResourceCrudController::class, 'export'])
                        ->name('export')
                        ->defaults('crud_resource', $slug);
                    Route::get('/lookup/{field}', [ResourceCrudController::class, 'lookup'])
                        ->name('lookup')
                        ->defaults('crud_resource', $slug);
                    Route::post('/', [ResourceCrudController::class, 'store'])
                        ->name('store')
                        ->defaults('crud_resource', $slug);
                    Route::post('/bulk-destroy', [ResourceCrudController::class, 'bulkDestroy'])
                        ->name('bulk-destroy')
                        ->defaults('crud_resource', $slug);
                    Route::post('/actions/{action}/{record?}', [ResourceCrudController::class, 'executeAction'])
                        ->name('action')
                        ->defaults('crud_resource', $slug);

                    if ($definition->usesSoftDeletes) {
                        Route::post('/bulk-restore', [ResourceCrudController::class, 'bulkRestore'])
                            ->name('bulk-restore')
                            ->defaults('crud_resource', $slug);
                    }

                    Route::get('/{record}', [ResourceCrudController::class, 'show'])
                        ->name('show')
                        ->defaults('crud_resource', $slug);
                    Route::get('/{record}/edit', [ResourceCrudController::class, 'edit'])
                        ->name('edit')
                        ->defaults('crud_resource', $slug);
                    Route::match(['put', 'patch'], '/{record}', [ResourceCrudController::class, 'update'])
                        ->name('update')
                        ->defaults('crud_resource', $slug);
                    Route::delete('/{record}', [ResourceCrudController::class, 'destroy'])
                        ->name('destroy')
                        ->defaults('crud_resource', $slug);

                    if ($definition->usesSoftDeletes) {
                        Route::post('/{record}/restore', [ResourceCrudController::class, 'restore'])
                            ->name('restore')
                            ->defaults('crud_resource', $slug);
                        Route::delete('/{record}/force', [ResourceCrudController::class, 'forceDestroy'])
                            ->name('force-destroy')
                            ->defaults('crud_resource', $slug);
                    }
                });
        }
    });
