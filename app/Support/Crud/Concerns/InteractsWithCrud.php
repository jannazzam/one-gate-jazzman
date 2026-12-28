<?php

declare(strict_types=1);

namespace App\Support\Crud\Concerns;

use App\Attributes\CrudResource;
use ReflectionClass;

trait InteractsWithCrud
{
    use HasAuditTrail;

    public function crudDisplayColumn(): ?string
    {
        if (property_exists($this, 'displayColumn') && is_string($this->displayColumn) && $this->displayColumn !== '') {
            return $this->displayColumn;
        }

        $reflection = new ReflectionClass($this);
        $attributes = $reflection->getAttributes(CrudResource::class);

        if ($attributes !== []) {
            $meta = $attributes[0]->newInstance();
            if ($meta->displayColumn !== null && $meta->displayColumn !== '') {
                return $meta->displayColumn;
            }
        }

        return null;
    }

    public function crudDisplayLabel(): string
    {
        $explicit = $this->crudDisplayColumn();
        if ($explicit !== null) {
            $value = $this->getAttribute($explicit);
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        $candidates = (array) config('crud.schema.display_column_candidates', ['name', 'title', 'label', 'code', 'slug', 'email']);
        foreach ($candidates as $candidate) {
            $value = $this->getAttribute($candidate);
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        return (string) ($this->getKey() ?? '');
    }
}
