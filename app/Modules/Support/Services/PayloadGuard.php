<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

/**
 * Structurally keeps PII out of event payloads and audit meta
 * (S05 4.2.3): only scalar values and arrays of them survive,
 * forbidden keys never do, and nothing above the byte ceiling.
 *
 * Outside production a violation is a LogicException — the bug
 * fails fast. In production the offending key is stripped and
 * logged, because the ledger must keep flowing.
 */
final class PayloadGuard
{
    /**
     * Key names that never carry identity/sensitive data into the
     * ledgers, matched case-insensitively.
     */
    private const FORBIDDEN_KEYS = [
        'phone', 'mobile', 'address', 'postal_code', 'name', 'password',
        'token', 'api_key', 'card_number', 'national_id', 'email',
    ];

    /**
     * Clean a payload in place semantics: returns the safe subset.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function clean(array $payload, int $maxBytes): array
    {
        $cleaned = self::scrub($payload);

        $encoded = json_encode($cleaned, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (strlen($encoded) > $maxBytes) {
            throw new LogicException(sprintf(
                'Payload of %d bytes exceeds the %d byte limit.',
                strlen($encoded),
                $maxBytes,
            ));
        }

        return $cleaned;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private static function scrub(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $value = self::scrub($value);
            } elseif (! is_scalar($value) && $value !== null) {
                self::violation((string) $key, 'non-scalar value');

                continue;
            }

            if (self::isForbidden((string) $key)) {
                self::violation((string) $key, 'forbidden key');

                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }

    private static function isForbidden(string $key): bool
    {
        return in_array(mb_strtolower($key), self::FORBIDDEN_KEYS, true);
    }

    /**
     * Non-production: a programming error, fail loudly. Production:
     * strip the key, keep the ledger flowing, leave a trail.
     */
    private static function violation(string $key, string $kind): void
    {
        if (! app()->isProduction()) {
            throw new LogicException(sprintf('Payload %s "%s" is not allowed.', $kind, $key));
        }

        try {
            Log::warning('support.payload_violation_stripped', [
                'key' => $key,
                'kind' => $kind,
            ]);
        } catch (Throwable) {
            // Logging must never break the ledger.
        }
    }
}
