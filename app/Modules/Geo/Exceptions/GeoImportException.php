<?php

declare(strict_types=1);

namespace App\Modules\Geo\Exceptions;

use RuntimeException;

/**
 * A geo import refused by validation (S06 4.1.2): the whole run is
 * transactional — nothing changed when this is thrown.
 */
final class GeoImportException extends RuntimeException
{
    /**
     * @param  array<int, string>  $problems
     */
    public static function validation(array $problems): self
    {
        return new self('فایل داده جغرافیایی رد شد:'."\n".'- '.implode("\n".'- ', $problems));
    }

    public static function unreadable(string $path): self
    {
        return new self("فایل داده جغرافیایی خوانا نیست: {$path}");
    }
}
