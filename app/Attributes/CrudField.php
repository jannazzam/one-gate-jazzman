<?php

declare(strict_types=1);

namespace App\Attributes;

use App\Enums\FieldType;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
readonly class CrudField
{
    /**
     * @param  array<int, mixed>|string|null  $rules
     * @param  array<int, mixed>|string|null  $storeRules
     * @param  array<int, mixed>|string|null  $updateRules
     * @param  array<string|int, string>|class-string|null  $options
     */
    public function __construct(
        public string $column,
        public ?string $label = null,
        public ?FieldType $type = null,
        public ?string $placeholder = null,
        public ?string $help = null,
        public array|string|null $rules = null,
        public array|string|null $storeRules = null,
        public array|string|null $updateRules = null,
        public array|string|null $options = null,
        public ?string $component = null,
        public ?bool $searchable = null,
        public ?bool $sortable = null,
        public ?bool $filterable = null,
        public ?bool $showInIndex = null,
        public ?bool $showInForm = null,
        public ?bool $showInDetail = null,
        public ?bool $required = null,
        public ?int $order = null,
        public ?string $step = null,
        public ?int $rows = null,
        public ?string $disk = null,
        public ?string $directory = null,
    ) {}
}
