<?php

declare(strict_types=1);

namespace App\Http\Requests\Sso;

use App\Enums\ProjectRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ProjectUserFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function sharedRules(?string $ignoreId = null): array
    {
        $userUnique = Rule::unique('project_user', 'user_id')
            ->where(fn ($query) => $query
                ->where('project_id', $this->input('project_id'))
                ->whereNull('deleted_at'));

        if ($ignoreId !== null) {
            $userUnique->ignore($ignoreId, 'id');
        }

        return [
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')->whereNull('deleted_at')],
            'user_id' => ['required', 'uuid', Rule::exists('users', 'id')->whereNull('deleted_at'), $userUnique],
            'role' => ['required', Rule::enum(ProjectRole::class)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.unique' => 'Pengguna ini sudah memiliki hak akses pada project yang dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'project_id' => 'Project Tujuan',
            'user_id' => 'Pengguna',
            'role' => 'Role di Project',
            'is_active' => 'Akses Aktif',
        ];
    }
}
