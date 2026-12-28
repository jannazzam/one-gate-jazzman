<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class PortalAdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->isAdmin($user);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->isAdmin($user);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->isAdmin($user);
    }

    protected function isAdmin(User $user): bool
    {
        return (bool) $user->is_portal_admin && (bool) $user->is_active;
    }
}
