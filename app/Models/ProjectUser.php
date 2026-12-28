<?php

declare(strict_types=1);

namespace App\Models;

use App\Attributes\CrudField;
use App\Attributes\CrudResource;
use App\Contracts\HasCrudResource;
use App\Enums\FieldType;
use App\Enums\ProjectRole;
use App\Http\Requests\Sso\StoreProjectUserRequest;
use App\Http\Requests\Sso\UpdateProjectUserRequest;
use App\Services\Crud\ProjectUserCrudService;
use App\Support\Crud\Concerns\InteractsWithCrud;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[CrudResource(
    slug: 'project-users',
    label: 'Akses Project',
    pluralLabel: 'Hak Akses Project',
    icon: 'heroicon-o-key',
    group: 'SSO & Aplikasi',
    displayColumn: 'role',
    service: ProjectUserCrudService::class,
    storeRequest: StoreProjectUserRequest::class,
    updateRequest: UpdateProjectUserRequest::class,
)]
#[CrudField(column: 'project_id', label: 'Project Tujuan', required: true, order: 10)]
#[CrudField(column: 'user_id', label: 'Pengguna', required: true, order: 20)]
#[CrudField(
    column: 'role',
    label: 'Role di Project',
    type: FieldType::Select,
    options: ProjectRole::class,
    required: true,
    help: 'Role yang dikirim ke aplikasi tujuan melalui endpoint /api/sso/exchange.',
    order: 30,
)]
#[CrudField(
    column: 'is_active',
    label: 'Akses Aktif',
    type: FieldType::Switch,
    help: 'Nonaktifkan untuk mencabut akses pengguna ke project ini tanpa menghapus histori.',
    order: 40,
)]
#[Fillable(['user_id', 'project_id', 'role', 'is_active'])]
class ProjectUser extends Model implements HasCrudResource
{
    use HasFactory, HasUuids, InteractsWithCrud, SoftDeletes;

    protected $table = 'project_user';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => ProjectRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * User granted access by this assignment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Target project granted to the user.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function crudDisplayLabel(): string
    {
        $userName = $this->relationLoaded('user') ? $this->user?->name : $this->user()->value('name');
        $projectName = $this->relationLoaded('project') ? $this->project?->name : $this->project()->value('name');
        $roleLabel = $this->role instanceof ProjectRole ? $this->role->label() : (string) $this->role;

        if ($userName !== null && $projectName !== null) {
            return "{$userName} @ {$projectName} ({$roleLabel})";
        }

        return $roleLabel !== '' ? $roleLabel : (string) $this->getKey();
    }
}
