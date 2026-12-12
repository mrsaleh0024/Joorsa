<?php

declare(strict_types=1);

namespace App\Modules\Geo\DTOs;

/**
 * One province parsed from the import file, with its cities.
 * Mutations (slug, order, adopted source code) happen while the
 * importer merges and normalizes the file rows.
 */
final class ImportProvince
{
    /**
     * @param  array<int, ImportCity>  $cities
     */
    public function __construct(
        public string $key,
        public ?string $sourceCode,
        public string $name,
        public string $normalized,
        public string $slug = '',
        public int $sortOrder = 0,
        public array $cities = [],
    ) {}
}
