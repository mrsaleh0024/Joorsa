<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The geo reference data is required by every environment — the
 * seeder always runs (production included) and therefore fails
 * loudly when the real dataset is missing there (S06 4.1.7); in
 * local/CI it falls back to sample.csv.
 */
final class GeoSeeder extends Seeder
{
    public function run(): void
    {
        $exit = $this->command?->callSilently('geo:import') ?? 0;

        if ($exit !== 0) {
            throw new RuntimeException('geo:import failed; the geo reference data is mandatory.');
        }
    }
}
