<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use Illuminate\Support\Facades\Vite;
use InvalidArgumentException;

/**
 * Resolves the optimized brand images produced by scripts/build-brand.mjs.
 *
 * The build script trims transparent padding and writes the exact pixel
 * dimensions of every output to resources/images/brand/brand.json, so the
 * logo component can render explicit width/height attributes (no CLS)
 * and a matching srcset (1x and 1.5x widths) with hashed Vite URLs.
 */
final class BrandAssets
{
    /**
     * Logo variants and their source files (1x, 1.5x).
     *
     * @var array<string, array{string, string}>
     */
    private const VARIANTS = [
        'horizontal' => ['logo-horizontal-color-240.webp', 'logo-horizontal-color-360.webp'],
        'dark' => ['logo-horizontal-dark-240.webp', 'logo-horizontal-dark-360.webp'],
        'symbol' => ['symbol-96.webp', 'symbol-192.webp'],
    ];

    /** @var array<string, array{width: int, height: int}>|null */
    private static ?array $manifest = null;

    /** @var array<string, string> */
    private static array $urls = [];

    /**
     * @var array<string, array{src: string, srcset: string, width: int, height: int}>
     */
    private static array $logos = [];

    /**
     * Resolve a logo variant at the given display height.
     *
     * @param  string  $variant  one of: horizontal, dark, symbol
     * @param  int  $height  display height in CSS pixels
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    public static function logo(string $variant, int $height): array
    {
        $key = $variant.'-'.$height;

        if (isset(self::$logos[$key])) {
            return self::$logos[$key];
        }

        $files = self::VARIANTS[$variant]
            ?? throw new InvalidArgumentException("Unknown brand logo variant [{$variant}].");

        $manifest = self::manifest();

        $base = $manifest[$files[0]]
            ?? throw new InvalidArgumentException("Brand manifest is missing [{$files[0]}]; run npm run build:brand.");

        $width = (int) round($height * ($base['width'] / max($base['height'], 1)));

        return self::$logos[$key] = [
            'src' => self::url($files[0]),
            'srcset' => sprintf(
                '%s %dw, %s %dw',
                self::url($files[0]),
                $base['width'],
                self::url($files[1]),
                $manifest[$files[1]]['width'],
            ),
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Hashed Vite URL for a brand image (dev server URL when hot).
     */
    private static function url(string $file): string
    {
        return self::$urls[$file] ??= Vite::asset('resources/images/brand/'.$file);
    }

    /**
     * @return array<string, array{width: int, height: int}>
     */
    private static function manifest(): array
    {
        if (self::$manifest === null) {
            $path = resource_path('images/brand/brand.json');

            self::$manifest = is_file($path)
                ? (array) json_decode((string) file_get_contents($path), true)
                : [];
        }

        return self::$manifest;
    }
}
