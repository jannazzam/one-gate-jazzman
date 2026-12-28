<?php

declare(strict_types=1);

namespace App\Http\Requests\Sso;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class UserFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if (is_string($this->input('username'))) {
            $merged['username'] = Str::lower(trim((string) $this->input('username')));
        }

        if (is_string($this->input('email'))) {
            $merged['email'] = Str::lower(trim((string) $this->input('email')));
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function sharedRules(?string $ignoreId = null): array
    {
        $usernameUnique = Rule::unique('users', 'username');
        $emailUnique = Rule::unique('users', 'email');

        if ($ignoreId !== null) {
            $usernameUnique->ignore($ignoreId, 'id');
            $emailUnique->ignore($ignoreId, 'id');
        }

        $isSelf = $ignoreId !== null && (string) Auth::id() === $ignoreId;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[a-z0-9._-]+$/', $usernameUnique],
            'email' => ['required', 'email:rfc', 'max:255', $emailUnique],
            'password' => $ignoreId === null ? ['required', 'string', 'min:8'] : ['nullable', 'string', 'min:8'],
            'is_active' => [
                'boolean',
                static function (string $attribute, mixed $value, Closure $fail) use ($isSelf): void {
                    if ($isSelf && ! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $fail('Anda tidak dapat menonaktifkan akun Anda sendiri.');
                    }
                },
            ],
            'is_portal_admin' => [
                'boolean',
                static function (string $attribute, mixed $value, Closure $fail) use ($isSelf): void {
                    if ($isSelf && ! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $fail('Anda tidak dapat mencabut hak akses Portal Admin dari akun Anda sendiri.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama Lengkap',
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Kata Sandi',
            'is_active' => 'Status Aktif',
            'is_portal_admin' => 'Portal Admin',
        ];
    }
}
