<?php

namespace App\Http\Controllers;

use App\Services\MediaImageService;
use Illuminate\Http\UploadedFile;

abstract class Controller
{
    /**
     * Validate, orient, compress, and store tenant/user media on the configured persistent media disk.
     */
    protected function storeTenantMedia(UploadedFile $file, string $directory, string $profile = 'menu'): string
    {
        return app(MediaImageService::class)->store($file, $directory, $profile);
    }

    /**
     * Atomically store a replacement image before deleting any prior local asset scoped to the tenant.
     */
    protected function replaceTenantMedia(
        ?UploadedFile $newFile,
        ?string $existingUrl,
        string $directory,
        string $profile = 'menu',
        bool $removeRequested = false,
        ?int $scopedTenantId = null
    ): ?string {
        return app(MediaImageService::class)->replace(
            $newFile,
            $existingUrl,
            $directory,
            $profile,
            $removeRequested,
            $scopedTenantId,
        );
    }
}
