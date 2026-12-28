<?php

declare(strict_types=1);

namespace App\Http\Requests\Sso;

class StoreUserRequest extends UserFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
