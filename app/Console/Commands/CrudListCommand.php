<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Crud\ResourceRegistry;
use Illuminate\Console\Command;

class CrudListCommand extends Command
{
    protected $signature = 'crud:list';

    protected $description = 'Tampilkan daftar seluruh resource Auto-CRUD yang aktif';

    public function handle(ResourceRegistry $registry): int
    {
        $resources = $registry->all();

        if ($resources === []) {
            $this->components->info('Belum ada resource Auto-CRUD aktif. Buat Model + Migration dengan HasCrudResource terlebih dahulu.');

            return self::SUCCESS;
        }

        $prefix = trim((string) config('crud.route.prefix', ''), '/');
        $rows = [];

        foreach ($resources as $def) {
            $url = ($prefix !== '' ? "/{$prefix}" : '')."/{$def->slug}";
            $rows[] = [
                $def->slug,
                class_basename($def->modelClass),
                $def->table,
                $url,
                count($def->formFields()),
                count($def->relations),
                $def->usesUuids ? 'UUID' : 'Int',
                $def->usesSoftDeletes ? 'Ya' : 'Tidak',
            ];
        }

        $this->table(
            ['Slug', 'Model', 'Table', 'URL', 'Form Fields', 'Relations', 'ID', 'SoftDeletes'],
            $rows
        );

        return self::SUCCESS;
    }
}
