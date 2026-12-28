<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Requests\Crud\DynamicFormRequest;
use App\Support\Crud\Data\ResourceDefinition;
use App\Support\Crud\ResourceRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CrudEjectCommand extends Command
{
    protected $signature = 'crud:eject
        {target : Nama model atau slug resource (contoh: Product atau products)}
        {--force : Timpa file jika sudah ada}';

    protected $description = 'Generate Controller, FormRequest, dan Blade views eksplisit untuk kustomisasi penuh';

    public function handle(ResourceRegistry $registry, DynamicFormRequest $formRequest): int
    {
        $target = trim((string) $this->argument('target'));
        $definition = $this->resolveDefinition($registry, $target);

        if ($definition === null) {
            $this->components->error("Resource [{$target}] tidak ditemukan di ResourceRegistry.");

            return self::FAILURE;
        }

        $modelName = class_basename($definition->modelClass);
        $force = (bool) $this->option('force');

        $this->generateRequest($definition, $formRequest, "Store{$modelName}Request", false, $force);
        $this->generateRequest($definition, $formRequest, "Update{$modelName}Request", true, $force);
        $this->generateController($definition, $modelName, $force);
        $this->copyViews($definition, $force);

        $this->newLine();
        $this->components->info("Resource [{$modelName}] berhasil di-eject.");
        $this->components->bulletList([
            'Tambahkan route manual di routes/web.php sebelum routes/crud.php aktif:',
            "Route::resource('{$definition->slug}', \\App\\Http\\Controllers\\{$modelName}Controller::class);",
        ]);

        return self::SUCCESS;
    }

    protected function resolveDefinition(ResourceRegistry $registry, string $target): ?ResourceDefinition
    {
        $bySlug = $registry->findBySlug($target);
        if ($bySlug !== null) {
            return $bySlug;
        }

        $studly = Str::studly(class_basename($target));
        foreach ($registry->all() as $definition) {
            if (class_basename($definition->modelClass) === $studly || $definition->modelClass === $target) {
                return $definition;
            }
        }

        return null;
    }

    protected function generateRequest(
        ResourceDefinition $definition,
        DynamicFormRequest $formRequest,
        string $requestClass,
        bool $isUpdate,
        bool $force,
    ): void {
        $path = app_path("Http/Requests/{$requestClass}.php");
        if (File::exists($path) && ! $force) {
            $this->components->warn("Lewati [{$requestClass}.php] karena sudah ada.");

            return;
        }

        $rules = $formRequest->rulesFor($definition, $isUpdate);
        $lines = [];
        foreach ($rules as $field => $fieldRules) {
            $stringRules = array_values(array_filter($fieldRules, static fn ($r): bool => is_string($r)));
            $exported = implode(', ', array_map(static fn (string $r): string => "'{$r}'", $stringRules));
            $lines[] = "            '{$field}' => [{$exported}],";
        }
        $rulesBody = implode("\n", $lines);

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class {$requestClass} extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
{$rulesBody}
        ];
    }
}

PHP;

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $content);
        $this->components->info("Request dibuat: app/Http/Requests/{$requestClass}.php");
    }

    protected function generateController(ResourceDefinition $definition, string $modelName, bool $force): void
    {
        $controllerClass = "{$modelName}Controller";
        $path = app_path("Http/Controllers/{$controllerClass}.php");

        if (File::exists($path) && ! $force) {
            $this->components->warn("Lewati [{$controllerClass}.php] karena sudah ada.");

            return;
        }

        $slug = $definition->slug;
        $serviceClass = $definition->serviceClass ?? 'App\Services\Crud\BaseCrudService';
        $serviceShort = class_basename($serviceClass);

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Store{$modelName}Request;
use App\Http\Requests\Update{$modelName}Request;
use App\Support\Crud\ResourceRegistry;
use {$serviceClass};
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class {$controllerClass} extends Controller
{
    public function __construct(
        protected ResourceRegistry \$registry,
        protected {$serviceShort} \$service,
    ) {}

    public function index(Request \$request): View
    {
        \$definition = \$this->registry->findOrFail('{$slug}');
        \$records = \$this->service->paginate(\$request, \$definition);

        return view('crud.custom.{$slug}.index', [
            'definition' => \$definition,
            'records' => \$records,
            'relationOptions' => \$this->service->relationOptions(\$definition),
            'showingTrashed' => \$definition->usesSoftDeletes && \$request->boolean('trashed'),
            'sidebarItems' => \$this->registry->navigationItems(\$definition->slug),
            'namePrefix' => '{$slug}.',
        ]);
    }

    public function create(): View
    {
        \$definition = \$this->registry->findOrFail('{$slug}');

        return view('crud.custom.{$slug}.create', [
            'definition' => \$definition,
            'relationOptions' => \$this->service->relationOptions(\$definition),
            'sidebarItems' => \$this->registry->navigationItems(\$definition->slug),
            'namePrefix' => '{$slug}.',
        ]);
    }

    public function store(Store{$modelName}Request \$request): RedirectResponse
    {
        \$definition = \$this->registry->findOrFail('{$slug}');
        \$this->service->store(\$definition, \$request->validated());

        return redirect()->route('{$slug}.index')->with('success', '{$definition->label} berhasil ditambahkan.');
    }

    public function show(string \$record): View
    {
        \$definition = \$this->registry->findOrFail('{$slug}');
        \$model = \$this->service->findRecord(\$definition, \$record, \$definition->usesSoftDeletes);

        return view('crud.custom.{$slug}.show', [
            'definition' => \$definition,
            'record' => \$model,
            'sidebarItems' => \$this->registry->navigationItems(\$definition->slug),
            'namePrefix' => '{$slug}.',
        ]);
    }

    public function edit(string \$record): View
    {
        \$definition = \$this->registry->findOrFail('{$slug}');
        \$model = \$this->service->findRecord(\$definition, \$record);

        return view('crud.custom.{$slug}.edit', [
            'definition' => \$definition,
            'record' => \$model,
            'relationOptions' => \$this->service->relationOptions(\$definition),
            'sidebarItems' => \$this->registry->navigationItems(\$definition->slug),
            'namePrefix' => '{$slug}.',
        ]);
    }

    public function update(Update{$modelName}Request \$request, string \$record): RedirectResponse
    {
        \$definition = \$this->registry->findOrFail('{$slug}');
        \$model = \$this->service->findRecord(\$definition, \$record);
        \$this->service->update(\$definition, \$model, \$request->validated());

        return redirect()->route('{$slug}.index')->with('success', '{$definition->label} berhasil diperbarui.');
    }

    public function destroy(string \$record): RedirectResponse
    {
        \$definition = \$this->registry->findOrFail('{$slug}');
        \$model = \$this->service->findRecord(\$definition, \$record);
        \$this->service->destroy(\$definition, \$model);

        return redirect()->route('{$slug}.index')->with('success', '{$definition->label} berhasil dihapus.');
    }
}

PHP;

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $content);
        $this->components->info("Controller dibuat: app/Http/Controllers/{$controllerClass}.php");
    }

    protected function copyViews(ResourceDefinition $definition, bool $force): void
    {
        $targetDir = resource_path("views/crud/custom/{$definition->slug}");
        File::ensureDirectoryExists($targetDir);

        foreach (['index', 'create', 'edit', 'show', '_form'] as $view) {
            $dest = "{$targetDir}/{$view}.blade.php";
            if (File::exists($dest) && ! $force) {
                $this->components->warn("Lewati view [crud/custom/{$definition->slug}/{$view}.blade.php] karena sudah ada.");

                continue;
            }

            File::copy(resource_path("views/crud/{$view}.blade.php"), $dest);
        }

        $this->components->info("Views disalin ke: resources/views/crud/custom/{$definition->slug}/");
    }
}
