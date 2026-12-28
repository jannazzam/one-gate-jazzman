<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\Crud\RegenerateClientCredentialsAction;
use App\Attributes\CrudField;
use App\Attributes\CrudResource;
use App\Contracts\HasCrudResource;
use App\Enums\FieldType;
use App\Http\Requests\Sso\StoreProjectRequest;
use App\Http\Requests\Sso\UpdateProjectRequest;
use App\Services\Crud\ProjectCrudService;
use App\Support\Crud\Concerns\InteractsWithCrud;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[CrudResource(
    slug: 'projects',
    label: 'Project',
    pluralLabel: 'Master Project',
    icon: 'heroicon-o-squares-2x2',
    group: 'SSO & Aplikasi',
    displayColumn: 'name',
    service: ProjectCrudService::class,
    storeRequest: StoreProjectRequest::class,
    updateRequest: UpdateProjectRequest::class,
    actions: [RegenerateClientCredentialsAction::class],
)]
#[CrudField(column: 'name', label: 'Nama Project', required: true, placeholder: 'Web Kasir', order: 10)]
#[CrudField(
    column: 'slug',
    label: 'Slug',
    required: false,
    placeholder: 'web-kasir',
    help: 'Identifier URL unik. Kosongkan saat tambah baru untuk dibuat otomatis dari nama project.',
    order: 20,
)]
#[CrudField(
    column: 'base_url',
    label: 'Base URL',
    required: true,
    placeholder: 'https://kasir.domain.test',
    order: 30,
)]
#[CrudField(
    column: 'sso_callback_url',
    label: 'SSO Callback URL',
    required: true,
    placeholder: 'https://kasir.domain.test/sso/callback',
    help: 'Endpoint penerima one-time authorization code pada web tujuan.',
    order: 40,
)]
#[CrudField(
    column: 'client_key',
    label: 'Client Key',
    required: false,
    placeholder: 'proj_...',
    help: 'Kosongkan saat tambah baru agar di-generate otomatis oleh sistem.',
    showInIndex: true,
    order: 50,
)]
#[CrudField(
    column: 'client_secret',
    label: 'Client Secret',
    searchable: false,
    sortable: false,
    showInIndex: false,
    showInForm: false,
    showInDetail: false,
    order: 60,
)]
#[CrudField(
    column: 'icon',
    label: 'Ikon (Heroicon)',
    type: FieldType::Text,
    required: false,
    placeholder: 'heroicon-o-shopping-bag',
    help: 'Nama komponen Heroicon (contoh: heroicon-o-shopping-bag). Default: heroicon-o-globe-alt.',
    showInIndex: false,
    order: 70,
)]
#[CrudField(
    column: 'description',
    label: 'Deskripsi',
    type: FieldType::Textarea,
    rows: 3,
    placeholder: 'Ringkasan fungsi web tujuan untuk ditampilkan di halaman login & App Launcher.',
    showInIndex: false,
    order: 80,
)]
#[CrudField(
    column: 'is_active',
    label: 'Status Aktif',
    type: FieldType::Switch,
    help: 'Hanya project aktif yang muncul pada pilihan login SSO dan dapat melakukan exchange code.',
    order: 90,
)]
#[CrudField(column: 'users', showInIndex: false, showInForm: false, showInDetail: false)]
#[Fillable([
    'name',
    'slug',
    'base_url',
    'sso_callback_url',
    'client_key',
    'client_secret',
    'icon',
    'description',
    'is_active',
])]
#[Hidden(['client_secret'])]
class Project extends Model implements HasCrudResource
{
    use HasFactory, HasUuids, InteractsWithCrud, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'client_secret' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    /**
     * User access records associated with this project.
     */
    public function projectUsers(): HasMany
    {
        return $this->hasMany(ProjectUser::class);
    }

    /**
     * Users authorized to access this project.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_user')
            ->wherePivotNull('deleted_at')
            ->withPivot(['id', 'role', 'is_active'])
            ->withTimestamps();
    }
}
