<?php

declare(strict_types=1);

namespace App\Http\Controllers\Crud;

use App\Contracts\CrudAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crud\DynamicFormRequest;
use App\Services\Crud\BaseCrudService;
use App\Support\Crud\Data\ResourceDefinition;
use App\Support\Crud\ResourceRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceCrudController extends Controller
{
    public function __construct(
        protected ResourceRegistry $registry,
        protected DynamicFormRequest $formRequest,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'index');
        $this->authorizePolicy('viewAny', $definition->modelClass);

        $service = $this->resolveService($definition);
        $paginator = $service->paginate($request, $definition);
        $relationOptions = $service->relationOptions($definition);
        $showingTrashed = $definition->usesSoftDeletes && $request->boolean('trashed');
        $namePrefix = $this->namePrefix($definition);

        if ($request->hasHeader('X-Table-Partial')) {
            $rowIds = $paginator->getCollection()
                ->map(static fn (Model $item): string => (string) $item->getKey())
                ->values()
                ->all();

            $partialData = [
                'definition' => $definition,
                'records' => $paginator,
                'relationOptions' => $relationOptions,
                'showingTrashed' => $showingTrashed,
                'namePrefix' => $namePrefix,
            ];

            return response()->json([
                'resultsHtml' => view('crud._index_results', $partialData)->render(),
                'chipsHtml' => view('crud._index_chips', $partialData)->render(),
                'rowIds' => $rowIds,
                'total' => $paginator->total(),
                'exportUrl' => (! $showingTrashed && $definition->allowsAction('export'))
                    ? route($namePrefix.'export', $request->query())
                    : null,
            ]);
        }

        $summary = $service->summaryStats($definition);

        return $this->resolveView($definition, 'index', [
            'definition' => $definition,
            'records' => $paginator,
            'relationOptions' => $relationOptions,
            'summary' => $summary,
            'showingTrashed' => $showingTrashed,
            'sidebarItems' => $this->registry->navigationItems($definition->slug),
            'namePrefix' => $namePrefix,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'export');
        $this->authorizePolicy('viewAny', $definition->modelClass);

        return $this->resolveService($definition)->exportCsv($request, $definition);
    }

    public function lookup(Request $request, string $field): JsonResponse
    {
        $definition = $this->resolveResource($request);
        $this->authorizePolicy('viewAny', $definition->modelClass);

        $items = $this->resolveService($definition)->lookupRelation(
            $definition,
            $field,
            (string) $request->query('q', '')
        );

        return response()->json(['data' => $items]);
    }

    public function create(Request $request): View
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'create');
        $this->authorizePolicy('create', $definition->modelClass);

        $service = $this->resolveService($definition);

        return $this->resolveView($definition, 'create', [
            'definition' => $definition,
            'relationOptions' => $service->relationOptions($definition),
            'sidebarItems' => $this->registry->navigationItems($definition->slug),
            'namePrefix' => $this->namePrefix($definition),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'create');
        $this->authorizePolicy('create', $definition->modelClass);

        $validated = $this->formRequest->validateRequest($request, $definition);
        $this->resolveService($definition)->store($definition, $validated);

        return redirect()
            ->route($this->namePrefix($definition).'index')
            ->with('success', "{$definition->label} berhasil ditambahkan.");
    }

    public function show(Request $request, string $record): View
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'show');

        $model = $this->resolveService($definition)->findRecord(
            $definition,
            $record,
            $definition->usesSoftDeletes
        );
        $this->authorizePolicy('view', $model);

        return $this->resolveView($definition, 'show', [
            'definition' => $definition,
            'record' => $model,
            'sidebarItems' => $this->registry->navigationItems($definition->slug),
            'namePrefix' => $this->namePrefix($definition),
        ]);
    }

    public function edit(Request $request, string $record): View
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'edit');

        $service = $this->resolveService($definition);
        $model = $service->findRecord($definition, $record);
        $this->authorizePolicy('update', $model);

        return $this->resolveView($definition, 'edit', [
            'definition' => $definition,
            'record' => $model,
            'relationOptions' => $service->relationOptions($definition),
            'sidebarItems' => $this->registry->navigationItems($definition->slug),
            'namePrefix' => $this->namePrefix($definition),
        ]);
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'edit');

        $service = $this->resolveService($definition);
        $model = $service->findRecord($definition, $record);
        $this->authorizePolicy('update', $model);

        $validated = $this->formRequest->validateRequest($request, $definition, $model);
        $service->update($definition, $model, $validated);

        return redirect()
            ->route($this->namePrefix($definition).'index')
            ->with('success', "{$definition->label} berhasil diperbarui.");
    }

    public function destroy(Request $request, string $record): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'destroy');

        $service = $this->resolveService($definition);
        $model = $service->findRecord($definition, $record);
        $this->authorizePolicy('delete', $model);

        $service->destroy($definition, $model);

        return redirect()
            ->route($this->namePrefix($definition).'index')
            ->with('deleted', "{$definition->label} berhasil dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'destroy');

        $ids = array_values(array_filter((array) $request->input('ids', []), 'is_string'));
        $count = $this->resolveService($definition)->bulkDestroy($definition, $ids);

        return redirect()
            ->route($this->namePrefix($definition).'index')
            ->with('deleted', "{$count} {$definition->label} berhasil dihapus.");
    }

    public function restore(Request $request, string $record): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'restore');

        $service = $this->resolveService($definition);
        $model = $service->findRecord($definition, $record, withTrashed: true);
        $this->authorizePolicy('restore', $model);

        $service->restore($definition, $model);

        return redirect()
            ->route($this->namePrefix($definition).'index', ['trashed' => 1])
            ->with('success', "{$definition->label} berhasil dipulihkan.");
    }

    public function bulkRestore(Request $request): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'restore');

        $ids = array_values(array_filter((array) $request->input('ids', []), 'is_string'));
        $count = $this->resolveService($definition)->bulkRestore($definition, $ids);

        return redirect()
            ->route($this->namePrefix($definition).'index', ['trashed' => 1])
            ->with('success', "{$count} {$definition->label} berhasil dipulihkan.");
    }

    public function forceDestroy(Request $request, string $record): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $this->ensureActionAllowed($definition, 'forceDestroy');

        $service = $this->resolveService($definition);
        $model = $service->findRecord($definition, $record, withTrashed: true);
        $this->authorizePolicy('forceDelete', $model);

        $service->forceDelete($definition, $model);

        return redirect()
            ->route($this->namePrefix($definition).'index', ['trashed' => 1])
            ->with('deleted', "{$definition->label} dihapus permanen.");
    }

    public function executeAction(Request $request, string $action, ?string $record = null): RedirectResponse
    {
        $definition = $this->resolveResource($request);
        $actionDef = $definition->actions[$action] ?? null;

        if ($actionDef === null) {
            abort(404);
        }

        /** @var CrudAction $instance */
        $instance = app($actionDef->className);
        $service = $this->resolveService($definition);

        if ($record !== null) {
            abort_unless($instance->supportsRow(), 404);
            $model = $service->findRecord($definition, $record);
            abort_unless($instance->authorize($model), 403);

            DB::transaction(static fn () => $instance->handle($model));
        } else {
            abort_unless($instance->supportsBulk(), 404);
            $ids = array_values(array_filter((array) $request->input('ids', []), 'is_string'));
            $modelClass = $definition->modelClass;
            $models = $modelClass::query()->whereKey($ids)->get()
                ->filter(static fn (Model $m): bool => $instance->authorize($m))
                ->values();

            if ($models->isNotEmpty()) {
                DB::transaction(static fn () => $instance->handle($models));
            }
        }

        return back()->with('success', "Aksi {$actionDef->label} berhasil dijalankan.");
    }

    protected function resolveResource(Request $request): ResourceDefinition
    {
        $slug = (string) ($request->route()?->defaults['crud_resource'] ?? '');

        return $this->registry->findOrFail($slug);
    }

    protected function resolveService(ResourceDefinition $definition): BaseCrudService
    {
        $serviceClass = $definition->serviceClass;

        if ($serviceClass !== null && class_exists($serviceClass) && is_subclass_of($serviceClass, BaseCrudService::class)) {
            /** @var BaseCrudService $service */
            $service = app($serviceClass);

            return $service;
        }

        return app(BaseCrudService::class);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveView(ResourceDefinition $definition, string $page, array $data = []): View
    {
        $customView = "crud.custom.{$definition->slug}.{$page}";
        $defaultView = "crud.{$page}";

        return view()->first([$customView, $defaultView], $data);
    }

    protected function namePrefix(ResourceDefinition $definition): string
    {
        return (string) config('crud.route.name_prefix', 'crud.').$definition->slug.'.';
    }

    protected function ensureActionAllowed(ResourceDefinition $definition, string $action): void
    {
        if (! $definition->allowsAction($action)) {
            abort(404);
        }
    }

    protected function authorizePolicy(string $ability, string|Model $target): void
    {
        $modelClass = is_string($target) ? $target : $target::class;

        if (Gate::getPolicyFor($modelClass) !== null) {
            Gate::authorize($ability, $target);
        }
    }
}
