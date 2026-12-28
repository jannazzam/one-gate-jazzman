<?php

declare(strict_types=1);

namespace App\Support\Crud\Data;

use App\Enums\FieldType;

readonly class FieldDefinition
{
    /**
     * @param  array<string|int, string>  $options
     * @param  class-string|null  $enumClass
     * @param  array<int, mixed>  $rules
     * @param  array<int, mixed>  $storeRules
     * @param  array<int, mixed>  $updateRules
     */
    public function __construct(
        public string $name,
        public string $label,
        public FieldType $type,
        public string $dbType,
        public string $component,
        public bool $nullable = false,
        public bool $required = false,
        public bool $unique = false,
        public bool $isPrimary = false,
        public bool $isUuid = false,
        public bool $isFillable = false,
        public bool $isHidden = false,
        public bool $isAudit = false,
        public bool $searchable = false,
        public bool $sortable = false,
        public bool $filterable = false,
        public bool $showInIndex = false,
        public bool $showInForm = false,
        public bool $showInDetail = false,
        public int $order = 100,
        public ?int $maxLength = null,
        public ?string $placeholder = null,
        public ?string $help = null,
        public ?string $step = null,
        public ?int $rows = null,
        public mixed $defaultValue = null,
        public array $options = [],
        public ?string $enumClass = null,
        public ?RelationDefinition $relation = null,
        public array $rules = [],
        public array $storeRules = [],
        public array $updateRules = [],
        public ?string $disk = null,
        public ?string $directory = null,
    ) {}

    public function hasFileUpload(): bool
    {
        return $this->type->isFileUpload();
    }
}
