<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use App\Modules\Support\DTOs\ReencodedImage;
use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Exceptions\BusinessRuleException;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Server-side re-encoding of uploaded images (S05 4.9): the real
 * type is detected from the bytes (finfo + getimagesizefromstring,
 * never the client's Content-Type or file extension), the pixel
 * ceiling is enforced before decoding (decompression bombs never
 * reach GD), the image is downsized to max_side and re-encoded —
 * which strips every piece of metadata (EXIF included). EXIF
 * orientation is deliberately not applied: the client uploader
 * (S04) fixes orientation before sending.
 */
final class ImageReencoder
{
    /** Decompression-bomb ceiling (S05 4.9.3). */
    private const MAX_PIXELS = 40_000_000;

    private const DEFAULT_MAX_SIDE = 1600;

    private const DEFAULT_QUALITY = 82;

    /** Real (sniffed) MIME types we accept, with their GD encoders. */
    private const MIME_TYPES = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
    ];

    /**
     * @param  array{max_kb?: int, max_side?: int, format?: string, quality?: int}  $options
     */
    public function reencode(UploadedFile|string $input, array $options = []): ReencodedImage
    {
        $maxKb = (int) ($options['max_kb'] ?? config('joorsa.upload.max_kb'));
        $maxSide = (int) ($options['max_side'] ?? self::DEFAULT_MAX_SIDE);
        $format = (string) ($options['format'] ?? 'jpeg');
        $quality = (int) ($options['quality'] ?? self::DEFAULT_QUALITY);

        $binary = $this->read($input);

        // 1. Size ceiling on the raw bytes.
        if (strlen($binary) > $maxKb * 1024) {
            throw new BusinessRuleException(
                ErrorCode::UploadTooLarge,
                params: ['max' => (int) ceil($maxKb / 1024)],
            );
        }

        // 2. Real type from the bytes, not from the client.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->buffer($binary);

        if (! isset(self::MIME_TYPES[$mime])) {
            throw new BusinessRuleException(ErrorCode::UploadType);
        }

        $info = @getimagesizefromstring($binary);

        if ($info === false || $info[2] !== self::MIME_TYPES[$mime]) {
            throw new BusinessRuleException(ErrorCode::UploadType);
        }

        // 3. Pixel ceiling before decoding.
        [$width, $height] = $info;

        if ($width * $height > self::MAX_PIXELS) {
            throw new BusinessRuleException(
                ErrorCode::UploadTooLarge,
                params: ['max' => (int) ceil($maxKb / 1024)],
            );
        }

        // 4. Decode, resize, flatten, encode — re-encoding drops all
        // metadata by construction.
        $source = @imagecreatefromstring($binary);

        if ($source === false) {
            throw new BusinessRuleException(ErrorCode::UploadType);
        }

        [$resized, $resizedWidth, $resizedHeight] = $this->resize($source, $width, $height, $maxSide, $format);

        $encoded = $this->encode($resized, $format, $quality);

        imagedestroy($source);
        imagedestroy($resized);

        return new ReencodedImage(
            $encoded,
            $this->formatMime($format),
            $resizedWidth,
            $resizedHeight,
            strlen($encoded),
        );
    }

    private function read(UploadedFile|string $input): string
    {
        if ($input instanceof UploadedFile) {
            return (string) file_get_contents($input->getPathname());
        }

        return $input;
    }

    /**
     * Resize to max_side preserving the aspect ratio; a JPEG target
     * gets transparency flattened onto white first — GD would
     * otherwise blend alpha into the target during resampling.
     *
     * @return array{0: GdImage, 1: int, 2: int}
     */
    private function resize(GdImage $source, int $width, int $height, int $maxSide, string $format): array
    {
        if ($format === 'jpeg' && $this->hasAlpha($source)) {
            $source = $this->flatten($source, $width, $height);
        }

        $scale = min(1.0, $maxSide / max($width, $height));

        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($target === false) {
            throw new BusinessRuleException(ErrorCode::UploadType);
        }

        if ($format === 'jpeg') {
            // Fully opaque pixels at this point; white guard for
            // sources without an alpha channel reported.
            $white = imagecolorallocate($target, 255, 255, 255);
            imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, (int) $white);
        } else {
            imagealphablending($target, false);
            imagesavealpha($target, true);
        }

        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return [$target, $targetWidth, $targetHeight];
    }

    /**
     * Composite the image over a white opaque canvas so JPEG output
     * never turns transparent areas black.
     */
    private function flatten(GdImage $source, int $width, int $height): GdImage
    {
        $flat = imagecreatetruecolor($width, $height);

        if ($flat === false) {
            throw new BusinessRuleException(ErrorCode::UploadType);
        }

        $white = imagecolorallocate($flat, 255, 255, 255);
        imagefilledrectangle($flat, 0, 0, $width, $height, (int) $white);
        imagealphablending($flat, true);
        imagecopy($flat, $source, 0, 0, 0, 0, $width, $height);

        return $flat;
    }

    private function hasAlpha(GdImage $image): bool
    {
        return imageistruecolor($image) && imagecolortransparent($image) < 0
            ? $this->scansAlpha($image)
            : true; // palette transparency: flatten unconditionally
    }

    private function scansAlpha(GdImage $image): bool
    {
        // Sampling a coarse grid is enough — full scans would defeat
        // the pixel ceiling on the very images it protects.
        $width = imagesx($image);
        $height = imagesy($image);
        $stepX = max(1, (int) ($width / 64));
        $stepY = max(1, (int) ($height / 64));

        for ($x = 0; $x < $width; $x += $stepX) {
            for ($y = 0; $y < $height; $y += $stepY) {
                $rgba = imagecolorsforindex($image, imagecolorat($image, $x, $y));

                if ($rgba['alpha'] !== 0) {
                    return true;
                }
            }
        }

        return false;
    }

    private function encode(GdImage $image, string $format, int $quality): string
    {
        ob_start();

        $ok = match ($format) {
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, $quality),
            default => imagejpeg($image, null, $quality),
        };

        $encoded = (string) ob_get_clean();

        if ($ok === false || $encoded === '') {
            throw new BusinessRuleException(ErrorCode::UploadType);
        }

        return $encoded;
    }

    private function formatMime(string $format): string
    {
        return match ($format) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
