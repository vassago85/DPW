<?php

namespace App\Domain\Audit;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Store photo bytes on the private photos disk and return the metadata
 * a photos row needs. Data stays in South Africa on MinIO.
 */
final class PhotoFileStore
{
    /**
     * @return array{storage_key: string, sha256: string, width: int, height: int, mime: string, bytes: int}
     */
    public function put(string $bytes, string $extension = 'jpg'): array
    {
        $extension = strtolower($extension) ?: 'jpg';
        $key = 'photos/'.Str::uuid().'.'.$extension;
        $this->disk()->put($key, $bytes);

        $size = @getimagesizefromstring($bytes);

        return [
            'storage_key' => $key,
            'sha256' => hash('sha256', $bytes),
            'width' => is_array($size) ? (int) $size[0] : 1,
            'height' => is_array($size) ? (int) $size[1] : 1,
            'mime' => is_array($size) ? (string) $size['mime'] : 'image/jpeg',
            'bytes' => strlen($bytes),
        ];
    }

    public function copy(string $fromKey, string $extension = 'jpg'): ?array
    {
        $disk = $this->disk();
        if (! $disk->exists($fromKey)) {
            return null;
        }

        $bytes = $disk->get($fromKey);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return $this->put($bytes, $extension);
    }

    /**
     * Production stores photos on the private MinIO bucket. Local Laragon
     * often has no MinIO keys, so APP_ENV=local falls back to the local
     * disk. Tests fake s3-photos and stay on that disk.
     */
    private function disk(): Filesystem
    {
        $key = (string) config('filesystems.disks.s3-photos.key');
        if (app()->environment('local') && $key === '') {
            return Storage::disk('local');
        }

        return Storage::disk('s3-photos');
    }
}
