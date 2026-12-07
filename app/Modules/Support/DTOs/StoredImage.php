<?php

declare(strict_types=1);

namespace App\Modules\Support\DTOs;

/**
 * A stored private image: the path inside the private disk plus
 * the recorded facts (dimensions and size for the UI).
 */
final class StoredImage
{
    public function __construct(
        public readonly string $path,
        public readonly string $mime,
        public readonly int $width,
        public readonly int $height,
        public readonly int $bytes,
    ) {}
}
