<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasSsoRole
{
    public function ssoRole(): ?string
    {
        $sessionRole = session('sso.role');
        if (is_string($sessionRole) && $sessionRole !== '') {
            return strtolower(trim($sessionRole));
        }

        $roleColumn = config('sso_client.columns.role', 'role');
        if (is_string($roleColumn) && $roleColumn !== '') {
            $columnRole = $this->getAttribute($roleColumn);
            if (is_string($columnRole) && $columnRole !== '') {
                return strtolower(trim($columnRole));
            }
        }

        return null;
    }

    public function hasSsoRole(string ...$roles): bool
    {
        $currentRole = $this->ssoRole();
        if ($currentRole === null) {
            return false;
        }

        $allowed = array_map(
            static fn (string $role): string => strtolower(trim($role)),
            $roles
        );

        return in_array($currentRole, $allowed, true);
    }
}
