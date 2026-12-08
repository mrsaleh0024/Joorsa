<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

/**
 * Social handle normalization (S08 4.5): accepts a bare id, an
 *
 * @-prefixed id or a full network URL (with or without www.) and
 * returns the canonical lowercase id — the first path segment.
 * Invalid shapes return null; the caller answers the social_id
 * validation message.
 */
final class SocialHandles
{
    /** @var array<string, string> */
    private const PATTERNS = [
        'instagram' => '/^[a-z0-9._]{1,30}$/',
        'telegram' => '/^[a-z][a-z0-9_]{4,31}$/',
        'bale' => '/^[a-z0-9._]{3,32}$/',
        'eitaa' => '/^[a-z0-9._]{3,32}$/',
    ];

    /** @var array<string, list<string>> */
    private const HOSTS = [
        'instagram' => ['instagram.com'],
        'telegram' => ['t.me', 'telegram.me'],
        'bale' => ['ble.ir'],
        'eitaa' => ['eitaa.com'],
    ];

    public function normalize(string $network, ?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = ltrim($value, '@');

        // A URL: take the first path segment as the handle.
        if (preg_match('#^https?://#i', $value) === 1) {
            $parts = parse_url(mb_strtolower($value));

            $host = (string) ($parts['host'] ?? '');
            $path = trim((string) ($parts['path'] ?? ''), '/');

            $known = in_array($host, self::HOSTS[$network] ?? [], true)
                || (str_starts_with($host, 'www.')
                    && in_array(substr($host, 4), self::HOSTS[$network] ?? [], true));

            if (! $known || $path === '') {
                return null; // a URL, but not this network
            }

            $value = explode('/', $path)[0];
        } elseif (str_contains($value, '/')) {
            // Scheme-less host form: eitaa.com/bartar.
            $segments = explode('/', trim($value, '/'), 2);

            $host = mb_strtolower($segments[0]);

            if (! in_array($host, self::HOSTS[$network] ?? [], true)
                || ! isset($segments[1]) || $segments[1] === '') {
                return null;
            }

            $value = $segments[1];
        }

        $value = mb_strtolower($value);
        $value = preg_replace('/[\/?#@].*$/u', '', $value) ?? $value;

        if ($value === '' || ! preg_match(self::PATTERNS[$network] ?? '/^$/', $value)) {
            return null;
        }

        return $value;
    }
}
