<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use App\Modules\Support\DTOs\ReencodedImage;
use App\Modules\Support\DTOs\StoredImage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Storage of private images (S05 4.9): payment proofs and shop
 * logos live on the private disk under random ULID names; the
 * delivering route stays in charge of access checks (S08/S14) —
 * this store only refuses to make guessing easy and serves bytes
 * with private, nosniff, inline headers.
 */
final class PrivateImageStore
{
    private const DISK = 'private';

    public function put(ReencodedImage $image, string $directory): StoredImage
    {
        $path = trim($directory, '/').'/'
            .strtolower((string) Str::ulid())
            .'.'.$image->extension();

        $this->disk()->put($path, $image->binary);

        return new StoredImage($path, $image->mime, $image->width, $image->height, $image->bytes);
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }

    /**
     * Stream a stored image; the caller has already authorized the
     * path (the invoice it belongs to, the shop it belongs to).
     */
    public function response(string $path): Response
    {
        if (! $this->disk()->exists($path)) {
            throw new NotFoundHttpException;
        }

        return $this->disk()->response($path, null, [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
        ]);
    }

    private function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = app('filesystem')->disk(self::DISK);

        return $disk;
    }
}
