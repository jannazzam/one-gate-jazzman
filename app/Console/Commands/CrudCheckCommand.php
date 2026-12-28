<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Crud\ResourceRegistry;
use App\Support\Crud\SchemaIntrospector;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

class CrudCheckCommand extends Command
{
    protected $signature = 'crud:check';

    protected $description = 'Audit kesesuaian Model CRUD, UUID, kolom audit, relasi, dan portabilitas migrasi';

    public function handle(ResourceRegistry $registry, SchemaIntrospector $introspector): int
    {
        $errors = [];
        $warnings = [];

        foreach ($registry->modelClasses() as $modelClass) {
            /** @var Model $model */
            $model = new $modelClass;
            $table = $model->getTable();
            $schema = $model->getConnection()->getSchemaBuilder();

            if (! $schema->hasTable($table)) {
                $errors[] = "Model [{$modelClass}] merujuk tabel [{$table}] yang belum dimigrasi.";

                continue;
            }

            if ($model->getFillable() === []) {
                $warnings[] = "Model [{$modelClass}] belum mendefinisikan #[Fillable] atau \$fillable.";
            }

            $def = $introspector->introspect($modelClass);

            if (! $def->usesUuids) {
                $warnings[] = "Model [{$modelClass}] belum menggunakan trait HasUuids.";
            }

            if (! $def->usesAuditTrail) {
                $warnings[] = "Model [{$modelClass}] belum menggunakan trait HasAuditTrail/InteractsWithCrud.";
            }

            foreach (['created_by', 'updated_by', 'created_at', 'updated_at'] as $auditCol) {
                if (! isset($def->fields[$auditCol])) {
                    $warnings[] = "Tabel [{$table}] belum memiliki kolom audit standar [{$auditCol}] (gunakan \$table->auditable()).";
                }
            }

            $auditCols = (array) config('crud.audit.columns', []);
            foreach ($schema->getForeignKeys($table) as $fk) {
                $fkCols = $fk['columns'] ?? [];
                if (count($fkCols) !== 1) {
                    continue;
                }

                $fkCol = (string) $fkCols[0];
                if (in_array($fkCol, $auditCols, true) || isset($def->relations[$fkCol])) {
                    continue;
                }

                $expectedMethod = Str::camel(Str::beforeLast($fkCol, '_id'));
                $warnings[] = "Tabel [{$table}] memiliki FK [{$fkCol}], tetapi method relasi BelongsTo [{$expectedMethod}()] belum ditemukan di [{$modelClass}].";
            }
        }

        $migrationPath = database_path('migrations');
        if (File::isDirectory($migrationPath)) {
            $finder = (new Finder)->files()->in($migrationPath)->name('*.php');
            foreach ($finder as $file) {
                $content = $file->getContents();
                $name = $file->getFilename();

                if (str_contains($content, '->enum(')) {
                    $warnings[] = "Migrasi [{$name}] menggunakan ->enum(). Untuk portabilitas MySQL/PostgreSQL, disarankan kolom string + PHP BackedEnum.";
                }

                if (preg_match('/DB::statement\s*\(.*(`|IFNULL|DATE_FORMAT)/i', $content) === 1) {
                    $warnings[] = "Migrasi [{$name}] mengandung raw SQL spesifik vendor (backtick/IFNULL/DATE_FORMAT).";
                }
            }
        }

        foreach ($warnings as $warning) {
            $this->components->warn($warning);
        }

        foreach ($errors as $error) {
            $this->components->error($error);
        }

        if ($errors === [] && $warnings === []) {
            $this->components->info('Seluruh Model CRUD dan migrasi memenuhi standar Jazzman Workspace.');
        } elseif ($errors === []) {
            $this->components->info('Audit selesai tanpa error fatal (periksa peringatan di atas bila diperlukan).');
        }

        return $errors === [] ? self::SUCCESS : self::FAILURE;
    }
}
