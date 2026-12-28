<?php

declare(strict_types=1);

namespace App\Support\Crud;

use App\Attributes\CrudResource;
use App\Contracts\HasCrudResource;
use App\Support\Crud\Data\ResourceDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Throwable;

class ResourceRegistry
{
    /**
     * @var array<string, ResourceDefinition>|null
     */
    protected ?array $resolved = null;

    /**
     * @var array<int, class-string<Model>>
     */
    protected array $manualModels = [];

    public function __construct(
        protected SchemaIntrospector $introspector,
    ) {}

    /**
     * Register a model class manually at runtime.
     *
     * @param  class-string<Model>  $modelClass
     */
    public function register(string $modelClass): void
    {
        if (! in_array($modelClass, $this->manualModels, true)) {
            $this->manualModels[] = $modelClass;
        }

        $this->resolved = null;
    }

    public function flush(): void
    {
        $this->resolved = null;
        $this->introspector->flushMemory();
    }

    /**
     * @return array<int, class-string<Model>>
     */
    public function modelClasses(): array
    {
        return $this->discoverModelClasses();
    }

    /**
     * @return array<string, ResourceDefinition>
     */
    public function all(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $definitions = [];
        foreach ($this->discoverModelClasses() as $modelClass) {
            if (! $this->hasBackingTable($modelClass)) {
                continue;
            }

            $definition = $this->introspector->introspect($modelClass);
            $definitions[$definition->slug] = $definition;
        }

        return $this->resolved = $definitions;
    }

    public function findBySlug(string $slug): ?ResourceDefinition
    {
        return $this->all()[$slug] ?? null;
    }

    public function findOrFail(string $slug): ResourceDefinition
    {
        $definition = $this->findBySlug($slug);
        if ($definition === null) {
            abort(404, "CRUD resource [{$slug}] tidak ditemukan.");
        }

        return $definition;
    }

    /**
     * @return array<int, array{label: string, url: string, icon: string, group: string, active: bool}>
     */
    public function navigationItems(?string $activeSlug = null): array
    {
        $namePrefix = (string) config('crud.route.name_prefix', 'crud.');
        $items = [
            [
                'label' => 'Dashboard',
                'url' => Route::has('dashboard') ? route('dashboard') : url('/'),
                'icon' => 'heroicon-o-home',
                'group' => 'Utama',
                'active' => $activeSlug === null && request()->routeIs('dashboard'),
            ],
        ];

        foreach ($this->all() as $definition) {
            if (Gate::getPolicyFor($definition->modelClass) !== null && Gate::denies('viewAny', $definition->modelClass)) {
                continue;
            }

            $routeName = "{$namePrefix}{$definition->slug}.index";
            $url = Route::has($routeName)
                ? route($routeName)
                : url(trim((string) config('crud.route.prefix', ''), '/').'/'.$definition->slug);

            $items[] = [
                'label' => $definition->pluralLabel,
                'url' => $url,
                'icon' => $definition->icon,
                'group' => $definition->group ?? 'Data Master',
                'active' => $activeSlug === $definition->slug
                    || request()->routeIs("{$namePrefix}{$definition->slug}.*"),
            ];
        }

        return $items;
    }

    /**
     * @return array<int, class-string<Model>>
     */
    protected function discoverModelClasses(): array
    {
        $classes = array_merge(
            (array) config('crud.models', []),
            $this->manualModels,
        );

        if (config('crud.auto_discover', true)) {
            foreach ((array) config('crud.model_paths', [app_path('Models')]) as $path) {
                if (! is_string($path) || ! is_dir($path)) {
                    continue;
                }

                $finder = (new Finder)->files()->in($path)->name('*.php');
                foreach ($finder as $file) {
                    $className = $this->resolveClassFromFile($file->getRealPath() ?: $file->getPathname());
                    if ($className !== null) {
                        $classes[] = $className;
                    }
                }
            }
        }

        $valid = [];
        foreach (array_unique($classes) as $class) {
            if (! is_string($class) || ! class_exists($class) || ! is_subclass_of($class, Model::class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            if ($reflection->isAbstract()) {
                continue;
            }

            $implementsContract = $reflection->implementsInterface(HasCrudResource::class);
            $hasAttribute = $reflection->getAttributes(CrudResource::class) !== [];

            if ($implementsContract || $hasAttribute) {
                $valid[] = $class;
            }
        }

        return $valid;
    }

    protected function hasBackingTable(string $modelClass): bool
    {
        try {
            /** @var Model $model */
            $model = new $modelClass;

            return $model->getConnection()->getSchemaBuilder()->hasTable($model->getTable());
        } catch (Throwable) {
            return false;
        }
    }

    protected function resolveClassFromFile(string $filePath): ?string
    {
        $contents = @file_get_contents($filePath);
        if ($contents === false) {
            return null;
        }

        $namespace = '';
        if (preg_match('/namespace\s+([^;]+);/', $contents, $nsMatch) === 1) {
            $namespace = trim($nsMatch[1]);
        }

        if (preg_match('/class\s+([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)/', $contents, $classMatch) !== 1) {
            return null;
        }

        return $namespace !== '' ? "{$namespace}\\{$classMatch[1]}" : $classMatch[1];
    }
}
