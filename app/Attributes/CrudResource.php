<?php

declare(strict_types=1);

namespace App\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
readonly class CrudResource
{
    /**
     * @param  array<int, string>|null  $middleware
     * @param  array<int, class-string>  $actions
     * @param  array<int, string>  $exceptActions
     */
    public function __construct(
        public ?string $slug = null,
        public ?string $label = null,
        public ?string $pluralLabel = null,
        public string $icon = 'heroicon-o-rectangle-stack',
        public ?string $group = null,
        public ?int $perPage = null,
        public ?string $defaultSort = null,
        public string $defaultDirection = 'desc',
        public ?string $displayColumn = null,
        public ?array $middleware = null,
        public ?string $service = null,
        public ?string $storeRequest = null,
        public ?string $updateRequest = null,
        public array $actions = [],
        public array $exceptActions = [],
        public bool $searchable = true,
    ) {}
}
