<?php

namespace App\Http\Controllers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{
    /**
     * Store uploaded tenant branding/menu assets on the configured persistent media disk
     * (local Railway volume via `public`, or S3/R2 object storage via `s3`).
     */
    protected function storeTenantMedia(UploadedFile $file, string $directory): string
    {
        $disk = (string) config('taploop.media_disk', 'public');
        $path = $file->store($directory, $disk);

        if ($disk === 'public') {
            return '/storage/' . ltrim((string) $path, '/');
        }

        return Storage::disk($disk)->url((string) $path);
    }
}
