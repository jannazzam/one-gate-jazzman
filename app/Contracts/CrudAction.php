<?php

declare(strict_types=1);

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface CrudAction
{
    public function name(): string;

    public function label(): string;

    public function icon(): ?string;

    public function variant(): string;

    public function requiresConfirmation(): bool;

    public function confirmMessage(): ?string;

    public function supportsRow(): bool;

    public function supportsBulk(): bool;

    public function authorize(Model $model): bool;

    /**
     * @param  Model|Collection<int, Model>  $target
     */
    public function handle(Model|Collection $target): mixed;
}
