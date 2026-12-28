<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $now = now();

        $admin = $this->upsertUser(
            username: 'admin',
            email: 'admin@onegate.test',
            name: 'Portal Administrator',
            isPortalAdmin: true,
            verifiedAt: $now,
        );

        $budi = $this->upsertUser(
            username: 'budi',
            email: 'budi@onegate.test',
            name: 'Budi Santoso',
            isPortalAdmin: false,
            verifiedAt: $now,
        );

        $projects = [
            [
                'name' => 'Web Kasir',
                'slug' => 'web-kasir',
                'base_url' => 'http://localhost:8001',
                'sso_callback_url' => 'http://localhost:8001/sso/callback',
                'client_key' => 'proj_web_kasir_dev',
                'client_secret' => 'sec_web_kasir_dev_change_in_production',
                'icon' => 'heroicon-o-shopping-bag',
                'description' => 'Aplikasi kasir dan transaksi penjualan (POS).',
            ],
            [
                'name' => 'Web Inventori',
                'slug' => 'web-inventori',
                'base_url' => 'http://localhost:8002',
                'sso_callback_url' => 'http://localhost:8002/sso/callback',
                'client_key' => 'proj_web_inventori_dev',
                'client_secret' => 'sec_web_inventori_dev_change_in_production',
                'icon' => 'heroicon-o-archive-box',
                'description' => 'Sistem manajemen stok barang dan gudang.',
            ],
            [
                'name' => 'Web HR',
                'slug' => 'web-hr',
                'base_url' => 'http://localhost:8003',
                'sso_callback_url' => 'http://localhost:8003/sso/callback',
                'client_key' => 'proj_web_hr_dev',
                'client_secret' => 'sec_web_hr_dev_change_in_production',
                'icon' => 'heroicon-o-user-group',
                'description' => 'Portal kepegawaian, absensi, dan payroll.',
            ],
        ];

        $projectIdsBySlug = [];

        foreach ($projects as $item) {
            $existingId = DB::table('projects')
                ->where('slug', $item['slug'])
                ->value('id');

            if ($existingId !== null) {
                $projectIdsBySlug[$item['slug']] = (string) $existingId;

                continue;
            }

            $projectId = (string) Str::uuid7();
            $projectIdsBySlug[$item['slug']] = $projectId;

            DB::table('projects')->insert([
                'id' => $projectId,
                'name' => $item['name'],
                'slug' => $item['slug'],
                'base_url' => $item['base_url'],
                'sso_callback_url' => $item['sso_callback_url'],
                'client_key' => $item['client_key'],
                'client_secret' => Crypt::encryptString($item['client_secret']),
                'icon' => $item['icon'],
                'description' => $item['description'],
                'is_active' => true,
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $assignments = [
            ['user_id' => $admin->id, 'slug' => 'web-kasir', 'role' => 'superadmin'],
            ['user_id' => $admin->id, 'slug' => 'web-inventori', 'role' => 'superadmin'],
            ['user_id' => $admin->id, 'slug' => 'web-hr', 'role' => 'superadmin'],
            ['user_id' => $budi->id, 'slug' => 'web-kasir', 'role' => 'pm'],
            ['user_id' => $budi->id, 'slug' => 'web-inventori', 'role' => 'staff'],
        ];

        foreach ($assignments as $assignment) {
            $projectId = $projectIdsBySlug[$assignment['slug']] ?? null;
            if ($projectId === null) {
                continue;
            }

            $existing = DB::table('project_user')
                ->where('user_id', $assignment['user_id'])
                ->where('project_id', $projectId)
                ->whereNull('deleted_at')
                ->first();

            if ($existing !== null) {
                if ($existing->role !== $assignment['role']) {
                    DB::table('project_user')
                        ->where('id', $existing->id)
                        ->update([
                            'role' => $assignment['role'],
                            'updated_by' => $admin->id,
                            'updated_at' => $now,
                        ]);
                }

                continue;
            }

            DB::table('project_user')->insert([
                'id' => (string) Str::uuid7(),
                'user_id' => $assignment['user_id'],
                'project_id' => $projectId,
                'role' => $assignment['role'],
                'is_active' => true,
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    protected function upsertUser(
        string $username,
        string $email,
        string $name,
        bool $isPortalAdmin,
        DateTimeInterface $verifiedAt,
    ): User {
        $existing = User::query()
            ->where('username', $username)
            ->orWhere('email', $email)
            ->first();

        if ($existing !== null) {
            $existing->forceFill([
                'name' => $existing->name ?: $name,
                'username' => $existing->username ?: $username,
                'is_active' => $existing->is_active ?? true,
                'is_portal_admin' => $existing->is_portal_admin ?? $isPortalAdmin,
            ])->save();

            return $existing;
        }

        return User::query()->create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'email_verified_at' => $verifiedAt,
            'password' => 'password',
            'is_active' => true,
            'is_portal_admin' => $isPortalAdmin,
        ]);
    }
}
