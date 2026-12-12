<?php

declare(strict_types=1);

namespace App\Modules\Support\DTOs;

/**
 * A re-encoded image fresh out of ImageReencoder: safe bytes plus
 * the facts the caller needs to persist and display it.
 */
final class ReencodedImage
{
    public function __construct(
        public readonly string $binary,
        public readonly string $mime,
        public readonly int $width,
        public readonly int $height,
        public readonly int $bytes,
    ) {}

    public function extension(): string
    {
        return match ($this->mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }
}
