<?php

declare(strict_types=1);

namespace App\Services\Crud;

use App\Models\User;
use App\Support\Crud\Data\ResourceDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class UserCrudService extends BaseCrudService
{
    public function findRecord(ResourceDefinition $definition, string $id, bool $withTrashed = false): Model
    {
        $record = parent::findRecord($definition, $id, $withTrashed);

        if ($record instanceof User) {
            $record->loadMissing('projectAccesses.project');
        }

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeStore(array $data, ResourceDefinition $definition): array
    {
        return $this->normalizeIdentityFields($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeUpdate(Model $record, array $data, ResourceDefinition $definition): array
    {
        return $this->normalizeIdentityFields($data);
    }

    protected function beforeDelete(Model $record, ResourceDefinition $definition): void
    {
        if ((string) Auth::id() === (string) $record->getKey()) {
            abort(403, 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeIdentityFields(array $data): array
    {
        if (isset($data['username']) && is_string($data['username'])) {
            $data['username'] = Str::lower(trim($data['username']));
        }

        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = Str::lower(trim($data['email']));
        }

        return $data;
    }
}
