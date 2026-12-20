<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaImageService
{
    private const MAX_DIMENSION_PX = 6500;
    private const MAX_PIXELS = 36_000_000;

    /**
     * Profile quality & dimension limits: target sizes, never storing raw camera bloat.
     *
     * @var array<string, array{max_w: int, max_h: int, quality: int, thumb_w: int, preserve_alpha: bool}>
     */
    private const PROFILES = [
        'logo' => ['max_w' => 512, 'max_h' => 512, 'quality' => 86, 'thumb_w' => 256, 'preserve_alpha' => true],
        'cover' => ['max_w' => 1600, 'max_h' => 1600, 'quality' => 82, 'thumb_w' => 480, 'preserve_alpha' => false],
        'gallery' => ['max_w' => 1600, 'max_h' => 1600, 'quality' => 82, 'thumb_w' => 480, 'preserve_alpha' => false],
        'menu' => ['max_w' => 1000, 'max_h' => 1000, 'quality' => 82, 'thumb_w' => 360, 'preserve_alpha' => false],
        'category' => ['max_w' => 1000, 'max_h' => 1000, 'quality' => 82, 'thumb_w' => 360, 'preserve_alpha' => false],
        'branch' => ['max_w' => 1000, 'max_h' => 1000, 'quality' => 82, 'thumb_w' => 360, 'preserve_alpha' => false],
        'offer' => ['max_w' => 1000, 'max_h' => 1000, 'quality' => 82, 'thumb_w' => 360, 'preserve_alpha' => false],
        'artwork' => ['max_w' => 1000, 'max_h' => 1000, 'quality' => 84, 'thumb_w' => 360, 'preserve_alpha' => true],
        'avatar' => ['max_w' => 512, 'max_h' => 512, 'quality' => 84, 'thumb_w' => 192, 'preserve_alpha' => false],
    ];

    /**
     * Validate, re-encode, orient, compress, generate thumbnail, and store a tenant/user image cleanly.
     */
    public function store(UploadedFile $file, string $directory, string $profile = 'menu'): string
    {
        $diskName = (string) config('taploop.media_disk', 'public');
        $disk = Storage::disk($diskName);
        $cleanDir = trim($directory, '/');
        $spec = self::PROFILES[$profile] ?? self::PROFILES['menu'];

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw ValidationException::withMessages(['media' => 'Uploaded file could not be read cleanly. Please retry.']);
        }

        $info = @getimagesize($realPath);
        if (! $info || empty($info[0]) || empty($info[1])) {
            throw ValidationException::withMessages(['media' => 'Unsupported or corrupted image file. Please upload a valid JPEG, PNG, or WebP image.']);
        }

        [$width, $height, $imageType] = $info;
        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (! in_array($imageType, $allowedTypes, true)) {
            throw ValidationException::withMessages(['media' => 'Unsupported image format. Please use JPEG, PNG, or WebP.']);
        }

        if ($width > self::MAX_DIMENSION_PX || $height > self::MAX_DIMENSION_PX || ($width * $height) > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['media' => 'Image resolution exceeds safe limits (max 6500px). Please crop or resize first.']);
        }

        if (! extension_loaded('gd')) {
            $path = $file->store($cleanDir, $diskName);

            return $this->toPublicUrl($diskName, (string) $path);
        }

        $source = $this->createGdResource($realPath, $imageType);
        if (! $source) {
            throw ValidationException::withMessages(['media' => 'Image could not be decoded safely. Please try exporting as JPEG or PNG.']);
        }

        if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $source = $this->applyExifOrientation($source, $realPath);
            $width = imagesx($source);
            $height = imagesy($source);
        }

        $hasAlpha = ($imageType === IMAGETYPE_PNG || $imageType === IMAGETYPE_WEBP);
        $keepAlpha = $spec['preserve_alpha'] && $hasAlpha;
        $resized = $this->resizeFit($source, $width, $height, $spec['max_w'], $spec['max_h'], $keepAlpha);

        if ($resized !== $source) {
            imagedestroy($source);
        }

        $uuid = (string) Str::uuid();
        $supportsWebp = function_exists('imagewebp');
        $ext = $supportsWebp ? 'webp' : ($keepAlpha ? 'png' : 'jpg');
        $mainRelPath = "{$cleanDir}/{$uuid}.{$ext}";

        $binary = $this->encodeResource($resized, $ext, $spec['quality']);
        if ($binary === null) {
            imagedestroy($resized);
            $path = $file->store($cleanDir, $diskName);

            return $this->toPublicUrl($diskName, (string) $path);
        }

        $disk->put($mainRelPath, $binary, ['visibility' => 'public']);

        // Generate fast thumbnail cleanly beside main image
        if ($spec['thumb_w'] > 0 && imagesx($resized) > $spec['thumb_w']) {
            $thumb = $this->resizeFit($resized, imagesx($resized), imagesy($resized), $spec['thumb_w'], $spec['thumb_w'], $keepAlpha);
            $thumbBinary = $this->encodeResource($thumb, $ext, max(72, $spec['quality'] - 6));
            if ($thumb !== $resized) {
                imagedestroy($thumb);
            }
            if ($thumbBinary !== null) {
                $disk->put("{$cleanDir}/{$uuid}-thumb.{$ext}", $thumbBinary, ['visibility' => 'public']);
            }
        }

        imagedestroy($resized);

        return $this->toPublicUrl($diskName, $mainRelPath);
    }

    /**
     * Store replacement FIRST, then delete prior local tenant file only when safely replaced or cleared.
     */
    public function replace(
        ?UploadedFile $newFile,
        ?string $existingUrl,
        string $directory,
        string $profile = 'menu',
        bool $removeRequested = false,
        ?int $scopedTenantId = null
    ): ?string {
        if ($newFile !== null) {
            $storedUrl = $this->store($newFile, $directory, $profile);
            $this->deleteIfOwnedLocal($existingUrl, $scopedTenantId);

            return $storedUrl;
        }

        if ($removeRequested) {
            $this->deleteIfOwnedLocal($existingUrl, $scopedTenantId);

            return null;
        }

        return $existingUrl;
    }

    public function deleteIfOwnedLocal(?string $url, ?int $scopedTenantId = null): void
    {
        if (! $url || ! str_starts_with($url, '/storage/')) {
            return;
        }

        $rel = ltrim(substr($url, strlen('/storage/')), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return;
        }

        if ($scopedTenantId !== null && ! str_starts_with($rel, "tenants/{$scopedTenantId}/")) {
            return;
        }

        $diskName = (string) config('taploop.media_disk', 'public');
        $disk = Storage::disk($diskName);
        if ($disk->exists($rel)) {
            $disk->delete($rel);
        }

        $dot = strrpos($rel, '.');
        if ($dot !== false) {
            $thumbRel = substr($rel, 0, $dot) . '-thumb' . substr($rel, $dot);
            if ($disk->exists($thumbRel)) {
                $disk->delete($thumbRel);
            }
        }
    }

    private function toPublicUrl(string $diskName, string $relativePath): string
    {
        $clean = ltrim($relativePath, '/');
        if ($diskName === 'public') {
            return '/storage/' . $clean;
        }

        return Storage::disk($diskName)->url($clean);
    }

    private function createGdResource(string $path, int $imageType): ?\GdImage
    {
        return match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path) ?: null,
            IMAGETYPE_PNG => @imagecreatefrompng($path) ?: null,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? (@imagecreatefromwebp($path) ?: null) : null,
            default => null,
        };
    }

    private function applyExifOrientation(\GdImage $img, string $path): \GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => null,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($img);

            return $rotated;
        }

        return $img;
    }

    private function resizeFit(\GdImage $src, int $srcW, int $srcH, int $maxW, int $maxH, bool $keepAlpha): \GdImage
    {
        $scale = min(1.0, $maxW / max(1, $srcW), $maxH / max(1, $srcH));
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));

        $canvas = imagecreatetruecolor($dstW, $dstH);
        if ($keepAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $transparent);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $white);
        }

        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        return $canvas;
    }

    private function encodeResource(\GdImage $img, string $ext, int $quality): ?string
    {
        ob_start();
        $ok = match ($ext) {
            'webp' => imagewebp($img, null, $quality),
            'png' => imagepng($img, null, 7),
            'jpg' => imagejpeg($img, null, $quality),
            default => false,
        };
        $data = ob_get_clean();

        return ($ok && is_string($data) && $data !== '') ? $data : null;
    }
}
