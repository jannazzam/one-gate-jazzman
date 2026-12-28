<?php

declare(strict_types=1);

namespace App\Contracts;

interface HasCrudResource
{
    public function crudDisplayColumn(): ?string;

    public function crudDisplayLabel(): string;
}
