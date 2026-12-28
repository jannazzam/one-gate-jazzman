<?php

declare(strict_types=1);

namespace App\Http\Requests\Sso;

use Illuminate\Foundation\Http\FormRequest;

class ExchangeSsoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:16', 'max:255'],
            'client_key' => ['required', 'string', 'max:100'],
            'client_secret' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'Authorization Code',
            'client_key' => 'Client Key',
            'client_secret' => 'Client Secret',
        ];
    }
}
