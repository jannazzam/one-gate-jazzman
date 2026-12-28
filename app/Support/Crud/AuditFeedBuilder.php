<?php

declare(strict_types=1);

namespace App\Support\Crud;

use App\Contracts\HasCrudResource;
use App\Support\Crud\Data\ResourceDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Throwable;

class AuditFeedBuilder
{
    /**
     * @param  array<string, ResourceDefinition>  $definitions
     * @return array<int, array<string, mixed>>
     */
    public function latest(array $definitions, int $limit = 5): array
    {
        $namePrefix = (string) config('crud.route.name_prefix', 'crud.');
        $entries = collect();

        foreach ($definitions as $definition) {
            if (! $definition->usesAuditTrail) {
                continue;
            }

            try {
                /** @var class-string<Model> $modelClass */
                $modelClass = $definition->modelClass;
                $query = $modelClass::query()->with(['creator', 'updater', 'deleter']);

                if ($definition->usesSoftDeletes) {
                    $query->withTrashed();
                }

                /** @var Collection<int, Model> $records */
                $records = $query->latest('updated_at')->limit($limit)->get();

                foreach ($records as $record) {
                    $entries->push($this->formatEntry($record, $definition, $namePrefix));
                }
            } catch (Throwable) {
                // Skip unmigrated or unavailable tables safely
            }
        }

        return $entries
            ->sortByDesc(static fn (array $entry): int => $entry['timestamp'])
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatEntry(Model $record, ResourceDefinition $definition, string $namePrefix): array
    {
        $deletedAt = $record->getAttribute('deleted_at');
        $updatedAt = $record->getAttribute('updated_at');
        $createdAt = $record->getAttribute('created_at');
        $showRoute = "{$namePrefix}{$definition->slug}.show";

        if ($deletedAt !== null) {
            $event = 'deleted_by';
            $verb = 'menghapus';
            $actor = $record->deleter?->name ?? 'Sistem';
            $time = Carbon::parse($deletedAt);
            $url = null;
        } elseif ($updatedAt !== null && $createdAt !== null && Carbon::parse($updatedAt)->gt(Carbon::parse($createdAt))) {
            $event = 'updated_by';
            $verb = 'memperbarui';
            $actor = $record->updater?->name ?? 'Sistem';
            $time = Carbon::parse($updatedAt);
            $url = Route::has($showRoute) ? route($showRoute, $record->getKey()) : null;
        } else {
            $event = 'created_by';
            $verb = 'menambahkan';
            $actor = $record->creator?->name ?? 'Sistem';
            $time = $createdAt ? Carbon::parse($createdAt) : now();
            $url = Route::has($showRoute) ? route($showRoute, $record->getKey()) : null;
        }

        $target = $record instanceof HasCrudResource
            ? $record->crudDisplayLabel()
            : (string) $record->getKey();

        $timestamp = $time->getTimestamp();

        return [
            'id' => "{$event}_{$definition->slug}_{$record->getKey()}_{$timestamp}",
            'actor' => $actor,
            'verb' => $verb,
            'target' => $target !== '' ? $target : $definition->label,
            'resource' => $definition->label,
            'event' => $event,
            'url' => $url,
            'timeHuman' => $time->diffForHumans(),
            'timestamp' => $timestamp,
        ];
    }
}
