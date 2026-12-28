<?php

declare(strict_types=1);

namespace App\Services\Crud;

use App\Models\ProjectUser;
use App\Support\Crud\Data\ResourceDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProjectUserCrudService extends BaseCrudService
{
    /**
     * Restore an existing soft-deleted assignment when the same user & project pair is re-granted.
     *
     * @param  array<string, mixed>  $data
     */
    public function store(ResourceDefinition $definition, array $data): Model
    {
        return DB::transaction(function () use ($definition, $data): Model {
            $payload = $this->preparePayload($definition, $data);
            $payload = $this->beforeStore($payload, $definition);

            /** @var ProjectUser|null $trashed */
            $trashed = ProjectUser::onlyTrashed()
                ->where('project_id', $payload['project_id'] ?? null)
                ->where('user_id', $payload['user_id'] ?? null)
                ->first();

            if ($trashed !== null) {
                $trashed->restore();
                $trashed->update($payload);
                $this->afterStore($trashed, $payload, $definition);

                return $trashed;
            }

            /** @var ProjectUser $record */
            $record = ProjectUser::query()->create($payload);
            $this->afterStore($record, $payload, $definition);

            return $record;
        });
    }
}
