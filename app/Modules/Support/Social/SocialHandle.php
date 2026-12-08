<?php

declare(strict_types=1);

namespace App\Modules\Support\Social;

/**
 * Social handle normalization, shared by shops (S08 4.5) and
 * customers (S09): accepts a bare id, an @-prefixed id or a full
 * network URL (with or without www., scheme or not) and returns the
 * canonical lowercase id — the first path segment. Invalid shapes
 * return null; the caller answers the social_id validation message.
 */
final class SocialHandle
{
    /** The handle pattern of each network. */
    private function pattern(SocialNetwork $network): string
    {
        return match ($network) {
            SocialNetwork::Instagram => '/^[a-z0-9._]{1,30}$/',
            SocialNetwork::Telegram => '/^[a-z][a-z0-9_]{4,31}$/',
            SocialNetwork::Bale, SocialNetwork::Eitaa => '/^[a-z0-9._]{3,32}$/',
        };
    }

    /** @return list<string> */
    private function hosts(SocialNetwork $network): array
    {
        return match ($network) {
            SocialNetwork::Instagram => ['instagram.com'],
            SocialNetwork::Telegram => ['t.me', 'telegram.me'],
            SocialNetwork::Bale => ['ble.ir'],
            SocialNetwork::Eitaa => ['eitaa.com'],
        };
    }

    public function normalize(SocialNetwork $network, ?string $value): ?string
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

            if (! $this->knownHost($network, $host) || $path === '') {
                return null; // a URL, but not this network
            }

            $value = explode('/', $path)[0];
        } elseif (str_contains($value, '/')) {
            // Scheme-less host form: eitaa.com/bartar.
            $segments = explode('/', trim($value, '/'), 2);

            if (! $this->knownHost($network, mb_strtolower($segments[0]))
                || ! isset($segments[1]) || $segments[1] === '') {
                return null;
            }

            $value = $segments[1];
        }

        $value = mb_strtolower($value);
        $value = preg_replace('/[\/?#@].*$/u', '', $value) ?? $value;

        if ($value === '' || ! preg_match($this->pattern($network), $value)) {
            return null;
        }

        return $value;
    }

    public function isValid(SocialNetwork $network, ?string $value): bool
    {
        return $this->normalize($network, $value) !== null;
    }

    /**
     * The canonical public profile URL of a handle.
     */
    public function url(SocialNetwork $network, string $handle): string
    {
        return match ($network) {
            SocialNetwork::Instagram => 'https://instagram.com/'.$handle,
            SocialNetwork::Telegram => 'https://t.me/'.$handle,
            SocialNetwork::Bale => 'https://ble.ir/'.$handle,
            SocialNetwork::Eitaa => 'https://eitaa.com/'.$handle,
        };
    }

    private function knownHost(SocialNetwork $network, string $host): bool
    {
        return in_array($host, $this->hosts($network), true)
            || (str_starts_with($host, 'www.')
                && in_array(substr($host, 4), $this->hosts($network), true));
    }
}
