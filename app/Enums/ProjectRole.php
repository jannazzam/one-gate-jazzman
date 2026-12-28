<?php

declare(strict_types=1);

namespace App\Enums;

enum ProjectRole: string
{
    case Superadmin = 'superadmin';
    case Manager = 'manager';
    case ProjectManager = 'pm';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Manager => 'Manager',
            self::ProjectManager => 'Project Manager (PM)',
            self::Staff => 'Staff',
        };
    }
}
