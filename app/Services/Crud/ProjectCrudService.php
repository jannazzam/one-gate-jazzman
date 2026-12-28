<?php

declare(strict_types=1);

namespace App\Services\Crud;

use App\Models\Project;
use App\Support\Crud\Data\ResourceDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProjectCrudService extends BaseCrudService
{
    public function findRecord(ResourceDefinition $definition, string $id, bool $withTrashed = false): Model
    {
        $record = parent::findRecord($definition, $id, $withTrashed);

        if ($record instanceof Project) {
            $record->loadMissing('projectUsers.user');
        }

        return $record;
    }

    public function regenerateSecret(Project $project): string
    {
        $secret = $this->generateClientSecret();
        $project->update(['client_secret' => $secret]);

        return $secret;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeStore(array $data, ResourceDefinition $definition): array
    {
        $data['slug'] = filled($data['slug'] ?? null)
            ? Str::slug((string) $data['slug'])
            : $this->generateUniqueSlug((string) ($data['name'] ?? 'project'));

        $data['client_key'] = filled($data['client_key'] ?? null)
            ? trim((string) $data['client_key'])
            : $this->generateUniqueClientKey();

        $data['client_secret'] = $this->generateClientSecret();

        return $this->normalizeSharedFields($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeUpdate(Model $record, array $data, ResourceDefinition $definition): array
    {
        if (isset($data['slug']) && is_string($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }

        if (isset($data['client_key']) && is_string($data['client_key'])) {
            $data['client_key'] = trim($data['client_key']);
        }

        return $this->normalizeSharedFields($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeSharedFields(array $data): array
    {
        if (isset($data['base_url']) && is_string($data['base_url'])) {
            $data['base_url'] = rtrim(trim($data['base_url']), '/');
        }

        if (isset($data['sso_callback_url']) && is_string($data['sso_callback_url'])) {
            $data['sso_callback_url'] = trim($data['sso_callback_url']);
        }

        if (! filled($data['icon'] ?? null)) {
            $data['icon'] = 'heroicon-o-globe-alt';
        } else {
            $data['icon'] = trim((string) $data['icon']);
        }

        return $data;
    }

    protected function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'project';
        $candidate = $base;
        $counter = 2;

        while (Project::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    protected function generateUniqueClientKey(): string
    {
        do {
            $candidate = 'proj_'.Str::lower(Str::random(24));
        } while (Project::withTrashed()->where('client_key', $candidate)->exists());

        return $candidate;
    }

    protected function generateClientSecret(): string
    {
        return 'sec_'.Str::random(44);
    }
}
