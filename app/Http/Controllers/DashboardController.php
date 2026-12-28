<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ProjectUser;
use App\Models\User;
use App\Support\Crud\AuditFeedBuilder;
use App\Support\Crud\Data\ResourceDefinition;
use App\Support\Crud\ResourceRegistry;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ResourceRegistry $registry, AuditFeedBuilder $auditFeedBuilder): View
    {
        /** @var User $user */
        $user = $request->user();
        $isPortalAdmin = (bool) $user->is_portal_admin;

        $authorizedApps = $this->authorizedAppsFor($user);

        if (! $isPortalAdmin) {
            return view('dashboard', [
                'isPortalAdmin' => false,
                'authorizedApps' => $authorizedApps,
                'widgets' => [],
                'series7d' => [],
                'series30d' => [],
                'auditLogs' => [],
                'primaryCreateUrl' => null,
                'sidebarItems' => $registry->navigationItems(),
            ]);
        }

        $definitions = array_filter(
            $registry->all(),
            static fn (ResourceDefinition $def): bool => Gate::getPolicyFor($def->modelClass) === null
                || Gate::allows('viewAny', $def->modelClass)
        );
        $widgets = $this->buildWidgets($definitions);

        $trackedModels = collect($definitions)
            ->map(static fn (ResourceDefinition $def): string => $def->modelClass)
            ->push(User::class)
            ->unique()
            ->values()
            ->all();

        $series7d = $this->build7DaySeries($trackedModels);
        $series30d = $this->build30DaySeries($trackedModels);
        $auditLogs = $auditFeedBuilder->latest($definitions, 5);

        $namePrefix = (string) config('crud.route.name_prefix', 'crud.');
        $firstDef = reset($definitions);
        $primaryCreateUrl = ($firstDef instanceof ResourceDefinition && (Gate::getPolicyFor($firstDef->modelClass) === null || Gate::allows('create', $firstDef->modelClass)))
            ? route("{$namePrefix}{$firstDef->slug}.create")
            : null;

        return view('dashboard', [
            'isPortalAdmin' => true,
            'authorizedApps' => $authorizedApps,
            'widgets' => $widgets,
            'series7d' => $series7d,
            'series30d' => $series30d,
            'auditLogs' => $auditLogs,
            'primaryCreateUrl' => $primaryCreateUrl,
            'sidebarItems' => $registry->navigationItems(),
        ]);
    }

    /**
     * @return Collection<int, ProjectUser>
     */
    protected function authorizedAppsFor(User $user): Collection
    {
        return ProjectUser::query()
            ->with('project')
            ->where('user_id', $user->getKey())
            ->where('is_active', true)
            ->whereHas('project', static fn ($query) => $query->where('is_active', true))
            ->get()
            ->sortBy(static fn (ProjectUser $access): string => (string) ($access->project?->name ?? ''))
            ->values();
    }

    /**
     * @param  array<string, ResourceDefinition>  $definitions
     * @return array<int, array<string, mixed>>
     */
    protected function buildWidgets(array $definitions): array
    {
        $namePrefix = (string) config('crud.route.name_prefix', 'crud.');
        $variants = ['emerald', 'deep-pine', 'info', 'amber'];
        $widgets = [];
        $hasUsersResource = false;

        foreach (array_values($definitions) as $index => $definition) {
            /** @var class-string<Model> $modelClass */
            $modelClass = $definition->modelClass;
            if ($modelClass === User::class) {
                $hasUsersResource = true;
            }

            $count = $modelClass::query()->count();
            $variant = $variants[$index % count($variants)];
            $badge = 'Semua aktif';

            if (isset($definition->fields['created_at'])) {
                $monthlyCount = $modelClass::query()
                    ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count();
                if ($monthlyCount > 0) {
                    $badge = "+{$monthlyCount} bulan ini";
                }
            }

            $widgets[] = [
                'label' => $definition->pluralLabel,
                'singular' => $definition->label,
                'icon' => $definition->icon,
                'variant' => $variant,
                'count' => number_format($count),
                'badge' => $badge,
                'badgeVariant' => $variant === 'amber' ? 'amber' : 'emerald',
                'indexUrl' => route("{$namePrefix}{$definition->slug}.index"),
                'createUrl' => route("{$namePrefix}{$definition->slug}.create"),
            ];
        }

        if (! $hasUsersResource) {
            $userCount = User::query()->count();
            $widgets[] = [
                'label' => 'Users',
                'singular' => 'User',
                'icon' => 'heroicon-o-users',
                'variant' => 'amber',
                'count' => number_format($userCount),
                'badge' => 'Terverifikasi',
                'badgeVariant' => 'amber',
                'indexUrl' => Route::has('profile.show') && auth()->check()
                    ? route('profile.show')
                    : null,
                'createUrl' => null,
            ];
        }

        return $widgets;
    }

    /**
     * @param  array<int, class-string<Model>>  $modelClasses
     * @return array<int, array<string, mixed>>
     */
    protected function build7DaySeries(array $modelClasses): array
    {
        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $fullDayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $series = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $date = now()->subDays($offset);
            $start = $date->copy()->startOfDay();
            $end = $date->copy()->endOfDay();

            [$created, $updated] = $this->countActivityBetween($modelClasses, $start, $end);

            $series[] = [
                'label' => $dayNames[$date->dayOfWeek],
                'fullLabel' => $fullDayNames[$date->dayOfWeek],
                'created' => $created,
                'updated' => $updated,
            ];
        }

        return $series;
    }

    /**
     * @param  array<int, class-string<Model>>  $modelClasses
     * @return array<int, array<string, mixed>>
     */
    protected function build30DaySeries(array $modelClasses): array
    {
        $series = [];

        for ($week = 3; $week >= 0; $week--) {
            $end = now()->subWeeks($week)->endOfDay();
            $start = now()->subWeeks($week)->subDays(6)->startOfDay();
            $label = 'Pekan '.(4 - $week);

            [$created, $updated] = $this->countActivityBetween($modelClasses, $start, $end);

            $series[] = [
                'label' => $label,
                'fullLabel' => $label,
                'created' => $created,
                'updated' => $updated,
            ];
        }

        return $series;
    }

    /**
     * @param  array<int, class-string<Model>>  $modelClasses
     * @return array{0: int, 1: int}
     */
    protected function countActivityBetween(array $modelClasses, CarbonInterface $start, CarbonInterface $end): array
    {
        $created = 0;
        $updated = 0;

        foreach ($modelClasses as $modelClass) {
            /** @var Model $instance */
            $instance = new $modelClass;
            if (! $instance->usesTimestamps()) {
                continue;
            }

            $created += $modelClass::query()->whereBetween('created_at', [$start, $end])->count();
            $updated += $modelClass::query()
                ->whereBetween('updated_at', [$start, $end])
                ->whereColumn('updated_at', '>', 'created_at')
                ->count();
        }

        return [$created, $updated];
    }
}
