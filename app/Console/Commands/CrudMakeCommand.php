<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CrudMakeCommand extends Command
{
    protected $signature = 'crud:make
        {name : Nama model (contoh: Product)}
        {--f|factory : Sekaligus buat factory}
        {--s|seeder : Sekaligus buat seeder}
        {--force : Timpa file model jika sudah ada}';

    protected $description = 'Buat Model + Migration standar Jazzman Workspace (UUID, Auditable, SoftDeletes, Auto-CRUD)';

    public function handle(): int
    {
        $rawName = trim((string) $this->argument('name'));
        $className = Str::studly(class_basename($rawName));
        $tableName = Str::snake(Str::pluralStudly($className));

        $modelPath = app_path("Models/{$className}.php");
        if (File::exists($modelPath) && ! $this->option('force')) {
            $this->components->error("Model [app/Models/{$className}.php] sudah ada. Gunakan --force untuk menimpa.");

            return self::FAILURE;
        }

        $modelStub = File::get(base_path('stubs/crud/model.crud.stub'));
        $modelContent = str_replace(
            ['{{ namespace }}', '{{ class }}'],
            ['App\\Models', $className],
            $modelStub
        );

        File::ensureDirectoryExists(dirname($modelPath));
        File::put($modelPath, $modelContent);
        $this->components->info("Model dibuat: app/Models/{$className}.php");

        $timestamp = now()->format('Y_m_d_His');
        $migrationFile = "create_{$tableName}_table.php";
        $migrationPath = database_path("migrations/{$timestamp}_{$migrationFile}");

        $migrationStub = File::get(base_path('stubs/crud/migration.crud.stub'));
        $migrationContent = str_replace('{{ table }}', $tableName, $migrationStub);

        File::ensureDirectoryExists(dirname($migrationPath));
        File::put($migrationPath, $migrationContent);
        $this->components->info("Migrasi dibuat: database/migrations/{$timestamp}_{$migrationFile}");

        if ($this->option('factory')) {
            $this->call('make:factory', ['name' => "{$className}Factory", '--model' => $className]);
        }

        if ($this->option('seeder')) {
            $this->call('make:seeder', ['name' => "{$className}Seeder"]);
        }

        $this->newLine();
        $this->components->bulletList([
            "Tambahkan kolom bisnis pada database/migrations/{$timestamp}_{$migrationFile}",
            "Daftarkan kolom fillable pada #[Fillable([...])] di app/Models/{$className}.php",
            'Jalankan: php artisan migrate',
        ]);

        return self::SUCCESS;
    }
}
