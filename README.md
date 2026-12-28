# Jazzman Workspace — Laravel 13 Default Starter

Starter workspace Laravel **13.47.0** (PHP **8.3.35**) dengan arsitektur **Schema-Driven Auto CRUD**, **UUID Primary Key**, **Audit Trail otomatis**, serta **komponen Blade terpisah** (`<x-form.*>`, `<x-ui.*>`, `<x-layout.app>`) berbasis **Tailwind CSS v4**, **Alpine.js**, dan **Blade Heroicons**.

---

## 1. Setup Cepat Proyek Baru

```powershell
composer install
copy .env.example .env
php artisan key:generate
# Sesuaikan DB_CONNECTION (mysql / pgsql / sqlite) di .env
php artisan migrate
npm install
npm run build
```

Untuk menjalankan server pengembangan (Laravel server + Queue + Vite HMR):
```powershell
composer dev
```

---

## 2. Membuat Modul CRUD Baru (Cukup Model + Migration)

Gunakan shortcut workspace:
```powershell
php artisan crud:make Product
```
Atau buat manual dengan `php artisan make:model Product -m`. Pastikan migrasi dan model mengikuti standar workspace:

**Migration (`database/migrations/..._create_products_table.php`):**
```php
Schema::create('products', function (Blueprint $table) {
    $table->uuidPrimary();
    $table->foreignUuid('category_id')->constrained();
    $table->string('name');
    $table->decimal('price', 12, 2);
    $table->boolean('is_active')->default(true);
    $table->string('thumbnail')->nullable();
    $table->auditable(); // created_by, updated_by, deleted_by, timestamps, softDeletes
});
```

**Model (`app/Models/Product.php`):**
```php
#[Fillable(['category_id', 'name', 'price', 'is_active', 'thumbnail'])]
class Product extends Model implements HasCrudResource
{
    use HasFactory, HasUuids, InteractsWithCrud, SoftDeletes;

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
```

Jalankan `php artisan migrate`, lalu modul `/products` (Index, Search, Filter, Sort, Bulk Delete/Restore, Ekspor CSV, Create, Show + Audit Trail, Edit, Delete) langsung aktif otomatis dan muncul di sidebar.

---

## 3. Daftar Komponen Blade Terpisah

- **Layout & Navigasi**: `<x-layout.app>`, `<x-layout.sidebar>`, `<x-layout.topbar>`, `<x-ui.breadcrumbs>`, `<x-ui.page-header>`
- **UI & Data Display**: `<x-ui.button>`, `<x-ui.card>`, `<x-ui.badge>`, `<x-ui.alert>`, `<x-ui.toast>`, `<x-ui.modal>`, `<x-ui.confirm-dialog>`, `<x-ui.table>` (`th`, `tr`, `td`), `<x-ui.pagination>`, `<x-ui.search-bar>`, `<x-ui.empty-state>`
- **Form Components**: `<x-form.form>`, `<x-form.group>`, `<x-form.label>`, `<x-form.hint>`, `<x-form.error>`, `<x-form.input>`, `<x-form.textarea>`, `<x-form.select>`, `<x-form.checkbox>`, `<x-form.checkbox-group>`, `<x-form.radio-group>`, `<x-form.switch>`, `<x-form.date>`, `<x-form.datetime>`, `<x-form.time>`, `<x-form.file>`, `<x-form.image>`
- **Showcase Lokal (`APP_ENV=local`)**: akses `/_components` untuk pratinjau seluruh komponen.

---

## 4. Portabilitas Multi-Database (MySQL <-> PostgreSQL)

Untuk berpindah ke PostgreSQL, cukup ubah `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=jazzman_workspace
DB_USERNAME=postgres
DB_PASSWORD=secret
```
Aturan agar tetap portabel:
- Gunakan kolom `string` + PHP `BackedEnum` di `casts()` (hindari `$table->enum()` DB).
- Hindari raw SQL spesifik vendor (backtick, `IFNULL`, `DATE_FORMAT`).
- Pencarian di `BaseCrudService` menggunakan `whereLike(..., caseSensitive: false)`.

---

## 5. Eskalasi Logic Custom Kompleks (4 Tingkatan)

1. **Level 1 (Zero-config)**: Cukup Model + Migration.
2. **Level 2 (Attribute Config)**: Gunakan `#[CrudResource(...)]` dan `#[CrudField(...)]` pada Model untuk mengatur label, urutan, filter, tipe komponen, atau `storeRequest` / `updateRequest` custom.
3. **Level 3 (Extension Menengah tanpa Eject)**:
   - Buat `class OrderCrudService extends BaseCrudService` (override `modifyIndexQuery`, `beforeStore`, `afterStore`, `beforeUpdate`, `afterUpdate`, `beforeDelete`, `afterDelete`) dan pasang via `#[CrudResource(service: OrderCrudService::class)]`.
   - Buat custom row/bulk action (`implements CrudAction`) atau buat *selective view override* di `resources/views/crud/custom/{slug}/_form.blade.php`.
4. **Level 4 (Full Escape Hatch)**: Jalankan `php artisan crud:eject NamaModel` untuk menghasilkan Controller, FormRequest, dan Blade views eksplisit, atau tulis route manual di `routes/web.php` (prioritas lebih tinggi dari `routes/crud.php`).

---

## 6. Perintah CLI Workspace

- `php artisan crud:make {Name} [-f] [-s]` — Buat Model & Migration standar UUID + `auditable()`.
- `php artisan crud:list` — Tampilkan daftar seluruh resource CRUD aktif.
- `php artisan crud:check` — Audit kesesuaian Model, UUID, kolom audit, relasi, dan portabilitas migrasi.
- `php artisan crud:eject {Model}` — Eject resource ke Controller, Request, dan View eksplisit.
- `composer check` — Jalankan `config:clear`, `crud:check`, Pint (`--test --no-cache`), dan PHPUnit.

---

## 7. Centralized SSO Portal & Blueprint Client

Workspace ini berfungsi sebagai **Centralized SSO Portal**:
- **Login Portal (`/login`)**: Mendukung `username` atau `email` dengan pemilihan Web / Project tujuan, pre-selection `?project=` / `?client_key=`, serta App Launcher (`/`).
- **Endpoint Handshake SSO**:
  - `GET /sso/authorize` — Otorisasi otomatis bagi sesi portal yang sudah aktif atau arahkan ke `/login`.
  - `GET /sso/launch/{project:slug}` — Peluncur aplikasi dari App Launcher.
  - `GET /sso/logout` — Single Logout terpusat.
  - `POST /api/sso/exchange` — Pertukaran one-time `code` + `client_key` + `client_secret` menjadi payload user (`id` UUID, `name`, `username`, `email`, `role`).
- **Role Standar (`project_user`)**: `superadmin`, `manager`, `pm`, dan `staff`.
- **Blueprint SSO Client (Laravel Netral)**: Lihat paket siap tempel dan panduan integrasi untuk project Laravel existing maupun template baru di [docs/sso-client-blueprint/README.md](docs/sso-client-blueprint/README.md) serta arsitektur lengkap di [SSO_PLAN.md](SSO_PLAN.md).
- **Akun Demo Seeder (`php artisan db:seed`)**:
  - Portal Admin: `username = admin` (`admin@onegate.test`), password `password`
  - Pengguna Demo: `username = budi` (`budi@onegate.test`), password `password`
