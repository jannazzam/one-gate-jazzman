# Blueprint Integrasi SSO Client (Laravel Netral)

Folder ini berisi blueprint **SSO Client yang netral terhadap starter/template apa pun**. Cocok untuk project Laravel yang sudah berjalan (Breeze, Jetstream, UI Auth, starter custom, maupun tabel `users` standar dengan `email` & `password` dan primary key `BIGINT` auto-increment atau `UUID`).

---

## 1. Struktur File Blueprint

Salin file yang diperlukan ke repository web client Anda:

```text
docs/sso-client-blueprint/
├── .env.sso.example
├── config/sso_client.php
├── database/migrations/2026_12_28_000001_add_sso_columns_to_users_table.php   # Opsional
├── app/Http/Controllers/Auth/SsoClientController.php
├── app/Http/Middleware/EnsureSsoRole.php
├── app/Models/Concerns/HasSsoRole.php                                         # Opsional
└── routes/sso_client.php
```

---

## 2. Langkah Integrasi (Tanpa Mengubah Struktur Template Lama)

### Langkah 1 — Salin File Inti
Salin file berikut ke project client:
1. `config/sso_client.php`
2. `app/Http/Controllers/Auth/SsoClientController.php`
3. `app/Http/Middleware/EnsureSsoRole.php`
4. `routes/sso_client.php`

*(Opsional)*:
- Jika Anda ingin menyimpan `sso_id` dan `role` di tabel `users` database (bukan hanya di session), salin juga `database/migrations/2026_12_28_000001_add_sso_columns_to_users_table.php` lalu jalankan `php artisan migrate`.
- Jika tabel `users` client Anda hanya punya kolom standar (`id`, `name`, `email`, `password`) dan tidak ingin mengubah struktur tabel `users`, **migrasi tidak wajib dijalankan** — `SsoClientController` otomatis mencocokkan user berdasarkan `email` dan menyimpan `role` ke session (`session('sso.role')`).

### Langkah 2 — Konfigurasi `.env` Web Client
Tambahkan konfigurasi dari `.env.sso.example` ke `.env` project client (nilai `client_key` dan `client_secret` disalin dari halaman **Detail Project -> Integrasi SSO Client** di Portal SSO):

```env
SSO_PORTAL_URL=http://localhost:8000
SSO_PROJECT_SLUG=web-kasir
SSO_CLIENT_KEY=proj_web_kasir_dev
SSO_CLIENT_SECRET=sec_web_kasir_dev_change_in_production
SSO_CALLBACK_URL="${APP_URL}/sso/callback"

SSO_MATCH_USER_BY=email
SSO_REDIRECT_AFTER_LOGIN=/
SSO_SINGLE_LOGOUT=true
```

> **Login Client Tetap Berbasis `email` & `password` Standar:**
> Pada mode default `SSO_MATCH_USER_BY=email`, akun lokal dicari berdasarkan `email`. Bila user belum ada di database client, sistem membuat baris baru dengan `email` dari Portal serta `password` acak ter-hash (untuk memenuhi constraint kolom `password` bawaan Laravel), tanpa memerlukan kolom `username` ataupun primary key `UUID`.

### Langkah 3 — Daftarkan Middleware Alias `sso.role`
**Untuk Laravel 11 / 12 / 13 (`bootstrap/app.php`):**
```php
use App\Http\Middleware\EnsureSsoRole;
use Illuminate\Foundation\Configuration\Middleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'sso.role' => EnsureSsoRole::class,
    ]);
})
```

*(Untuk Laravel 10 ke bawah, cukup tambahkan `'sso.role' => \App\Http\Middleware\EnsureSsoRole::class` pada `$middlewareAliases` di `app/Http/Kernel.php`.)*

### Langkah 4 — Muat `routes/sso_client.php` di `routes/web.php`
Pada `routes/web.php` project client, muat `sso_client.php` dan nonaktifkan atau hapus route login/register lokal lama agar middleware `auth` langsung mengarahkan guest ke Portal SSO:

```php
require __DIR__.'/sso_client.php';
```

> Route `login` (`GET /login`), `sso.callback` (`GET /sso/callback`), dan `logout` (`POST /logout`) sudah disediakan di `routes/sso_client.php` sehingga tombol logout maupun middleware `auth` bawaan Laravel langsung bekerja tanpa mengubah komponen layout yang sudah ada.

---

## 3. Strategi Sinkronisasi User (`SSO_MATCH_USER_BY`)

`SsoClientController` mendukung 3 mode sinkronisasi yang dapat diatur lewat `.env` (`SSO_MATCH_USER_BY`):

| Mode | Kapan Dipakai | Perilaku |
| :--- | :--- | :--- |
| **`email`** *(Default)* | Project Laravel existing dengan PK `id` auto-increment (`bigint`) dan kolom standar `email` & `password`. | Mencari & menyinkronkan user berdasarkan `email`. Kolom `sso_id`, `role`, atau `username` hanya diisi bila kolom tersebut memang ada di tabel `users`. |
| **`sso_id`** | Project existing dengan PK `bigint`, tetapi ingin tetap terhubung walau `email` user diubah di Portal. | Mencari berdasarkan kolom `sso_id` (UUID Portal), fallback ke `email` saat login pertama. Memerlukan kolom `sso_id` dari migrasi opsional. |
| **`uuid`** | Project baru yang primary key `users.id`-nya bertipe `UUID` (mis. memakai trait `HasUuids`). | Menyamakan `users.id` lokal dengan UUID dari Portal saat membuat user baru. |

---

## 4. Menggunakan Role SSO di Aplikasi Client

Portal mengirim salah satu role standar (`superadmin`, `manager`, `pm`, `staff`). Anda dapat memakainya di project client melalui:
- Session langsung: `session('sso.role')`
- Middleware route:
  ```php
  Route::middleware(['auth', 'sso.role:superadmin,manager'])->group(function (): void {
      // Route khusus Superadmin dan Manager
  });
  ```
- *(Opsional)* Tambahkan `use App\Models\Concerns\HasSsoRole;` pada model `User` existing Anda untuk memanggil `$user->ssoRole()` atau `$user->hasSsoRole('superadmin', 'pm')`.

---

## 5. Catatan Opsional Tambahan

- **Jika Project Kebetulan Memakai Jazzman Workspace**: Set `CRUD_AUTH_ENABLED=true`, `CRUD_AUTH_ROUTES=false`, `SSO_MATCH_USER_BY=uuid`, dan muat `sso_client.php` di cabang `else` pada `routes/web.php` agar `created_by` / `updated_by` di `AuditableObserver` memakai UUID Portal yang sama.
- **Docker / Reverse Proxy**: Jika URL publik Portal berbeda dengan jaringan internal container, isi `SSO_PORTAL_URL` dengan URL browser publik dan `SSO_PORTAL_INTERNAL_URL` dengan URL internal untuk panggilan server-to-server `/api/sso/exchange`.
