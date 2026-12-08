<?php

declare(strict_types=1);

namespace App\Modules\Geo\DTOs;

/**
 * One city parsed from the import file. The key is the importer's
 * match key: the source code when present, otherwise normalized
 * name + county.
 */
final class ImportCity
{
    public function __construct(
        public string $key,
        public ?string $sourceCode,
        public string $name,
        public string $normalized,
        public ?string $county,
        public string $slug = '',
        public int $sortOrder = 0,
    ) {}
}
