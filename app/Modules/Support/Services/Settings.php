<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use App\Modules\Support\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use LogicException;
use Throwable;

/**
 * Platform settings (S05 4.4): key/value rows behind a Redis cache
 * that only ever holds the raw database value (encrypted text
 * included) — decryption happens at read time. set/forget flush the
 * cache key; with Redis down everything falls back to the database:
 * slower, never broken.
 */
final class Settings
{
    private const CACHE_PREFIX = 'settings:';

    private const KEY_PATTERN = '/^[a-z0-9_.]+$/';

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->raw($key);

        if ($row === null) {
            return $default;
        }

        return $row['is_encrypted']
            ? Crypt::decryptString($row['value'])
            : $row['value'];
    }

    public function getString(string $key, ?string $default = null): ?string
    {
        $value = $this->get($key);

        return is_string($value) ? $value : $default;
    }

    public function getInt(string $key, ?int $default = null): ?int
    {
        $value = $this->get($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function getBool(string $key, ?bool $default = null): ?bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return in_array($value, [true, 1, '1', 'true'], true);
    }

    /**
     * @param  array<string, mixed>|null  $default
     * @return array<string, mixed>|null
     */
    public function getJson(string $key, ?array $default = null): ?array
    {
        $value = $this->get($key);

        if (! is_string($value)) {
            return $default;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * @param  array<string, mixed>|scalar  $value
     */
    public function set(string $key, mixed $value, bool $encrypted = false, ?string $by = null): void
    {
        $this->assertKey($key);

        $stored = match (true) {
            $encrypted => Crypt::encryptString((string) $value),
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            is_bool($value) => $value ? '1' : '0',
            default => (string) $value,
        };

        Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $stored,
                'is_encrypted' => $encrypted,
                'updated_by' => $by,
            ],
        );

        $this->flush($key);
    }

    public function forget(string $key): void
    {
        Setting::query()->where('key', $key)->delete();

        $this->flush($key);
    }

    /**
     * Masked display of a stored value: eight bullets plus the last
     * four characters (S05 4.4) — encrypted values never surface.
     */
    public function masked(string $key): ?string
    {
        $value = $this->getString($key);

        if ($value === null) {
            return null;
        }

        return "\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}".mb_substr($value, -4);
    }

    /**
     * The raw database row, through the cache; a cache outage is a
     * slowdown, not a failure (S05 section 7).
     *
     * @return array{value: string, is_encrypted: bool}|null
     */
    private function raw(string $key): ?array
    {
        try {
            $row = Cache::get(self::CACHE_PREFIX.$key);

            if (is_array($row)) {
                return $row;
            }

            $row = $this->fromDatabase($key);

            if ($row !== null) {
                Cache::forever(self::CACHE_PREFIX.$key, $row);
            }

            return $row;
        } catch (Throwable) {
            return $this->fromDatabase($key);
        }
    }

    /**
     * @return array{value: string, is_encrypted: bool}|null
     */
    private function fromDatabase(string $key): ?array
    {
        $setting = Setting::query()->where('key', $key)->first();

        if ($setting === null) {
            return null;
        }

        return [
            'value' => (string) $setting->value,
            'is_encrypted' => (bool) $setting->is_encrypted,
        ];
    }

    private function flush(string $key): void
    {
        try {
            Cache::forget(self::CACHE_PREFIX.$key);
        } catch (Throwable) {
            // The database is already updated; a dead cache heals
            // itself on the next set or forget.
        }
    }

    private function assertKey(string $key): void
    {
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw new LogicException(sprintf('Setting key "%s" must match ^[a-z0-9_.]+$', $key));
        }
    }
}
