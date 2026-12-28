<?php

declare(strict_types=1);

namespace App\Actions\Crud;

use App\Contracts\CrudAction;
use App\Models\Project;
use App\Services\Crud\ProjectCrudService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class RegenerateClientCredentialsAction implements CrudAction
{
    public function __construct(
        protected ProjectCrudService $service,
    ) {}

    public function name(): string
    {
        return 'regenerate-secret';
    }

    public function label(): string
    {
        return 'Regenerate Secret';
    }

    public function icon(): ?string
    {
        return 'heroicon-o-arrow-path';
    }

    public function variant(): string
    {
        return 'outline';
    }

    public function requiresConfirmation(): bool
    {
        return true;
    }

    public function confirmMessage(): ?string
    {
        return 'Client secret lama akan langsung tidak berlaku. Pastikan Anda memperbarui SSO_CLIENT_SECRET di web tujuan.';
    }

    public function supportsRow(): bool
    {
        return true;
    }

    public function supportsBulk(): bool
    {
        return false;
    }

    public function authorize(Model $model): bool
    {
        return (bool) (Auth::user()?->is_portal_admin ?? false);
    }

    /**
     * @param  Model|Collection<int, Model>  $target
     */
    public function handle(Model|Collection $target): mixed
    {
        if (! $target instanceof Project) {
            return null;
        }

        return $this->service->regenerateSecret($target);
    }
}
