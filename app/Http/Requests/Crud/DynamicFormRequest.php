<?php

declare(strict_types=1);

namespace App\Http\Requests\Crud;

use App\Enums\FieldType;
use App\Support\Crud\Data\FieldDefinition;
use App\Support\Crud\Data\ResourceDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DynamicFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function validateRequest(Request $request, ResourceDefinition $definition, ?Model $record = null): array
    {
        $isUpdate = $record !== null;
        $customRequestClass = $isUpdate ? $definition->updateRequestClass : $definition->storeRequestClass;

        if ($customRequestClass !== null && class_exists($customRequestClass) && is_subclass_of($customRequestClass, FormRequest::class)) {
            /** @var FormRequest $customRequest */
            $customRequest = app($customRequestClass);

            return $customRequest->validated();
        }

        $rules = $this->rulesFor($definition, $isUpdate, $record?->getKey());
        $attributes = $this->attributesFor($definition);

        return Validator::make($request->all(), $rules, [], $attributes)->validate();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rulesFor(ResourceDefinition $definition, bool $isUpdate = false, string|int|null $recordId = null): array
    {
        $rules = [];

        foreach ($definition->formFields() as $field) {
            if ($field->relation !== null && $field->relation->type === 'belongsToMany') {
                $rules[$field->name] = ['nullable', 'array'];
                $itemRules = $field->storeRules;
                $itemRules[] = "exists:{$field->relation->relatedTable},{$field->relation->ownerKey}";
                $rules["{$field->name}.*"] = $itemRules;

                continue;
            }

            $fieldRules = array_merge(
                $field->rules,
                $isUpdate ? $field->updateRules : $field->storeRules,
            );

            if ($isUpdate && ($field->type === FieldType::Password || $field->hasFileUpload())) {
                $fieldRules = $this->makeOptionalOnUpdate($fieldRules);
            }

            if ($field->unique) {
                $fieldRules[] = Rule::unique($definition->table, $field->name)
                    ->ignore($recordId, $definition->primaryKey);
            }

            $rules[$field->name] = $fieldRules;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributesFor(ResourceDefinition $definition): array
    {
        return array_map(
            static fn (FieldDefinition $field): string => $field->label,
            $definition->formFields()
        );
    }

    /**
     * @param  array<int, mixed>  $rules
     * @return array<int, mixed>
     */
    protected function makeOptionalOnUpdate(array $rules): array
    {
        $filtered = array_values(array_filter(
            $rules,
            static fn (mixed $rule): bool => $rule !== 'required'
        ));

        if (! in_array('nullable', $filtered, true)) {
            array_unshift($filtered, 'nullable');
        }

        return $filtered;
    }
}
