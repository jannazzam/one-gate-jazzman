<?php

declare(strict_types=1);

namespace App\Http\Requests\Sso;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class ProjectFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if (is_string($this->input('slug')) && trim((string) $this->input('slug')) !== '') {
            $merged['slug'] = Str::slug((string) $this->input('slug'));
        }

        if (is_string($this->input('base_url'))) {
            $merged['base_url'] = rtrim(trim((string) $this->input('base_url')), '/');
        }

        if (is_string($this->input('sso_callback_url'))) {
            $merged['sso_callback_url'] = trim((string) $this->input('sso_callback_url'));
        }

        if (is_string($this->input('client_key'))) {
            $merged['client_key'] = trim((string) $this->input('client_key'));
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
        $slugUnique = Rule::unique('projects', 'slug');
        $clientKeyUnique = Rule::unique('projects', 'client_key');

        if ($ignoreId !== null) {
            $slugUnique->ignore($ignoreId, 'id');
            $clientKeyUnique->ignore($ignoreId, 'id');
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [$ignoreId === null ? 'nullable' : 'required', 'string', 'max:100', 'alpha_dash', $slugUnique],
            'base_url' => ['required', 'url:http,https', 'max:255'],
            'sso_callback_url' => [
                'required',
                'url:http,https',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! config('sso.enforce_callback_host_match', true)) {
                        return;
                    }

                    $baseParts = parse_url((string) $this->input('base_url'));
                    $callbackParts = parse_url((string) $value);

                    $baseHost = strtolower((string) ($baseParts['host'] ?? ''));
                    $callbackHost = strtolower((string) ($callbackParts['host'] ?? ''));
                    $baseScheme = strtolower((string) ($baseParts['scheme'] ?? ''));
                    $callbackScheme = strtolower((string) ($callbackParts['scheme'] ?? ''));
                    $basePort = $baseParts['port'] ?? null;
                    $callbackPort = $callbackParts['port'] ?? null;

                    if ($baseHost !== '' && ($baseHost !== $callbackHost || $baseScheme !== $callbackScheme || $basePort !== $callbackPort)) {
                        $fail('SSO Callback URL harus memiliki skema, host, dan port yang sama dengan Base URL.');
                    }
                },
            ],
            'client_key' => [$ignoreId === null ? 'nullable' : 'required', 'string', 'max:100', 'alpha_dash', $clientKeyUnique],
            'icon' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama Project',
            'slug' => 'Slug',
            'base_url' => 'Base URL',
            'sso_callback_url' => 'SSO Callback URL',
            'client_key' => 'Client Key',
            'icon' => 'Ikon',
            'description' => 'Deskripsi',
            'is_active' => 'Status Aktif',
        ];
    }
}
