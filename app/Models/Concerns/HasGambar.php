<?php

namespace App\Models\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

trait HasGambar
{
    public function gambarUrl(): ?string
    {
        if (! $this->gambar) {
            return null;
        }

        return asset($this->gambar);
    }

    public static function storeUploadedImage(?UploadedFile $file, string $folder, ?string $currentPath = null): ?string
    {
        if (! $file) {
            return $currentPath;
        }

        $targetDir = public_path("uploads/{$folder}");
        File::ensureDirectoryExists($targetDir);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = Str::uuid()->toString() . '.' . $ext;
        $file->move($targetDir, $filename);

        self::removeStoredFile($currentPath);

        return "uploads/{$folder}/{$filename}";
    }

    public static function removeStoredFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            $fullPath = public_path($path);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }
}
