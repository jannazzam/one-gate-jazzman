<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Attributes\CrudField;
use App\Attributes\CrudResource;
use App\Contracts\HasCrudResource;
use App\Enums\FieldType;
use App\Http\Requests\Sso\StoreUserRequest;
use App\Http\Requests\Sso\UpdateUserRequest;
use App\Services\Crud\UserCrudService;
use App\Support\Crud\Concerns\InteractsWithCrud;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[CrudResource(
    slug: 'users',
    label: 'Pengguna',
    pluralLabel: 'Manajemen Pengguna',
    icon: 'heroicon-o-users',
    group: 'Kontrol Akses',
    displayColumn: 'name',
    service: UserCrudService::class,
    storeRequest: StoreUserRequest::class,
    updateRequest: UpdateUserRequest::class,
)]
#[CrudField(column: 'name', label: 'Nama Lengkap', required: true, placeholder: 'Budi Santoso', order: 10)]
#[CrudField(
    column: 'username',
    label: 'Username',
    required: true,
    placeholder: 'budi.santoso',
    help: 'Gunakan huruf kecil, angka, titik (.), garis bawah (_), atau tanda hubung (-).',
    order: 20,
)]
#[CrudField(column: 'email', label: 'Email', type: FieldType::Email, required: true, placeholder: 'nama@perusahaan.id', order: 30)]
#[CrudField(
    column: 'password',
    label: 'Kata Sandi',
    type: FieldType::Password,
    placeholder: 'Minimal 8 karakter',
    help: 'Saat mengubah pengguna, kosongkan jika tidak ingin mengganti kata sandi.',
    searchable: false,
    sortable: false,
    showInIndex: false,
    showInForm: true,
    showInDetail: false,
    order: 40,
)]
#[CrudField(
    column: 'is_active',
    label: 'Status Aktif',
    type: FieldType::Switch,
    help: 'Nonaktifkan untuk memblokir login pengguna di Portal dan seluruh aplikasi SSO.',
    order: 50,
)]
#[CrudField(
    column: 'is_portal_admin',
    label: 'Portal Admin',
    type: FieldType::Switch,
    help: 'Aktifkan agar pengguna dapat mengelola Master Project, Pengguna, dan Hak Akses di Portal SSO.',
    showInIndex: true,
    order: 60,
)]
#[CrudField(column: 'projects', showInIndex: false, showInForm: false, showInDetail: false)]
#[Fillable(['name', 'username', 'email', 'password', 'is_active', 'is_portal_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasCrudResource
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, InteractsWithCrud, Notifiable, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(static function (self $user): void {
            if (is_string($user->username) && $user->username !== '') {
                $user->username = Str::lower(trim($user->username));
            }

            if (is_string($user->email) && $user->email !== '') {
                $user->email = Str::lower(trim($user->email));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_portal_admin' => 'boolean',
        ];
    }

    /**
     * Project access assignments owned by this user.
     */
    public function projectAccesses(): HasMany
    {
        return $this->hasMany(ProjectUser::class);
    }

    /**
     * Projects associated with this user through project_user.
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_user')
            ->wherePivotNull('deleted_at')
            ->withPivot(['id', 'role', 'is_active'])
            ->withTimestamps();
    }
}
