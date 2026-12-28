<?php

declare(strict_types=1);

namespace App\Support\Crud\Data;

readonly class RelationDefinition
{
    /**
     * @param  class-string  $relatedModel
     */
    public function __construct(
        public string $method,
        public string $foreignKey,
        public string $relatedModel,
        public string $relatedTable,
        public string $ownerKey = 'id',
        public string $displayColumn = 'name',
        public string $type = 'belongsTo',
    ) {}
}
