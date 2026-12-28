<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends PortalAdminPolicy
{
    public function delete(User $user, Model $model): bool
    {
        return $this->isAdmin($user) && (string) $user->getKey() !== (string) $model->getKey();
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->isAdmin($user) && (string) $user->getKey() !== (string) $model->getKey();
    }
}
