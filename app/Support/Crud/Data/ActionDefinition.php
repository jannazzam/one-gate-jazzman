<?php

declare(strict_types=1);

namespace App\Support\Crud\Data;

readonly class ActionDefinition
{
    /**
     * @param  class-string  $className
     */
    public function __construct(
        public string $className,
        public string $name,
        public string $label,
        public ?string $icon = null,
        public string $variant = 'outline',
        public bool $requiresConfirmation = false,
        public ?string $confirmMessage = null,
        public bool $supportsRow = true,
        public bool $supportsBulk = false,
    ) {}
}
