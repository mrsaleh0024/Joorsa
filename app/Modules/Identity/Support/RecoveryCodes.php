<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Persian\Normalizer;

/**
 * Recovery codes (S07 4.3): 12 Crockford base32 characters (no
 * I, L, O or U) in three groups of four — XXXX-XXXX-XXXX — 60 bits
 * of randomness per code, 8 codes per generation.
 *
 * Only the HMAC-SHA256 of the normalized code under a key derived
 * from APP_KEY is ever stored; the raw code lives in one encrypted
 * session flash between generation and its single display. Input
 * normalization accepts any casing, dashes/spaces, Persian digits
 * and the visually ambiguous O/I/L in place of 0/1/1.
 */
final class RecoveryCodes
{
    /** Crockford base32 minus the ambiguous letters. */
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /**
     * @return array<int, string>
     */
    public function generate(int $count = 8): array
    {
        $codes = [];

        while (count($codes) < $count) {
            $code = $this->format($this->randomBody());

            if (! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * Uppercase, drop spaces and dashes, Persian digits to Latin,
     * O→0, I/L→1 (Crockford's own transliterations).
     */
    public function normalize(string $input): string
    {
        $normalized = Normalizer::digitsToLatin(
            mb_strtoupper(trim($input)),
        );

        $normalized = str_replace([' ', '-', '–', '_'], '', $normalized);

        return str_replace(['O', 'I', 'L'], ['0', '1', '1'], $normalized);
    }

    /**
     * HMAC-SHA256 of the normalized code under
     * derivedKey = HMAC(APP_KEY, 'recovery-codes').
     */
    public function hash(string $input): string
    {
        return hash_hmac('sha256', $this->normalize($input), $this->derivedKey());
    }

    /**
     * Codes not yet consumed.
     */
    public function remaining(User $user): int
    {
        return $user->recoveryCodes()->whereNull('used_at')->count();
    }

    /**
     * Persist the HMACs of a freshly generated batch.
     *
     * @param  array<int, string>  $codes
     */
    public function store(User $user, array $codes): void
    {
        $rows = array_map(
            fn (string $code): array => ['code_hash' => $this->hash($code)],
            $codes,
        );

        $user->recoveryCodes()->createMany($rows);
    }

    private function derivedKey(): string
    {
        return hash_hmac('sha256', 'recovery-codes', (string) config('app.key'));
    }

    /**
     * @return array<int, string>
     */
    private function randomBody(): array
    {
        $characters = [];

        for ($index = 0; $index < 12; $index++) {
            $characters[] = self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $characters;
    }

    /**
     * @param  array<int, string>  $characters
     */
    private function format(array $characters): string
    {
        $body = implode('', $characters);

        return substr($body, 0, 4).'-'.substr($body, 4, 4).'-'.substr($body, 8, 4);
    }
}
