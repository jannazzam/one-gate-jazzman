<?php

declare(strict_types=1);

namespace App\Http\Requests\Sso;

class UpdateProjectUserRequest extends ProjectUserFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $recordId = $this->route('record');

        return $this->sharedRules(is_string($recordId) ? $recordId : null);
    }
}
