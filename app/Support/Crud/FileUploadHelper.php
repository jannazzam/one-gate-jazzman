<?php

declare(strict_types=1);

namespace App\Support\Crud;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileUploadHelper
{
    public static function upload(UploadedFile $file, string $subDirectory = '', ?string $disk = null): string
    {
        $disk ??= self::defaultDisk();
        $baseDir = trim((string) config('crud.upload.directory', 'crud-uploads'), '/');
        $subDirectory = trim($subDirectory, '/');
        $path = $subDirectory !== '' ? "{$baseDir}/{$subDirectory}" : $baseDir;

        return (string) $file->store($path, $disk);
    }

    public static function replace(?UploadedFile $newFile, ?string $oldPath, string $subDirectory = '', ?string $disk = null): ?string
    {
        if (! $newFile instanceof UploadedFile) {
            return $oldPath;
        }

        $storedPath = self::upload($newFile, $subDirectory, $disk);
        self::delete($oldPath, $disk);

        return $storedPath;
    }

    public static function delete(?string $path, ?string $disk = null): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $disk ??= self::defaultDisk();

        if (! Storage::disk($disk)->exists($path)) {
            return false;
        }

        return Storage::disk($disk)->delete($path);
    }

    public static function url(?string $path, ?string $disk = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return Storage::disk($disk ?? self::defaultDisk())->url($path);
    }

    protected static function defaultDisk(): string
    {
        return (string) config('crud.upload.disk', 'public');
    }
}
