<?php

declare(strict_types=1);

namespace App\Modules\Support\Tenancy;

use App\Modules\Support\Tenancy\Exceptions\TenantContextMissing;
use Closure;
use Illuminate\Support\Facades\Log;

/**
 * The ambient shop of the current request or job (S05 4.1).
 *
 * Bound as a scoped singleton so the container forgets it between
 * requests and between queue jobs. Never trust user input here: the
 * session middleware (S08) fills it from the active membership, and
 * system jobs wrap themselves with run() or bypass().
 */
final class ShopContext
{
    private ?int $shopId = null;

    private ?string $bypassReason = null;

    public function id(): ?int
    {
        return $this->shopId;
    }

    /**
     * The current shop id — or TenantContextMissing when none is
     * set; a fail-closed read for every tenant-scoped write.
     */
    public function require(): int
    {
        if ($this->shopId === null) {
            throw new TenantContextMissing;
        }

        return $this->shopId;
    }

    public function set(int $shopId): void
    {
        $this->shopId = $shopId;
    }

    /**
     * Reset both the shop and any active bypass (worker boundary).
     */
    public function clear(): void
    {
        $this->shopId = null;
        $this->bypassReason = null;
    }

    /**
     * Run the callback with the given shop as the ambient context,
     * restoring the previous one afterwards (queue jobs, one-off
     * writes on behalf of a shop).
     */
    public function run(int $shopId, Closure $callback): mixed
    {
        $previous = $this->shopId;

        $this->shopId = $shopId;

        try {
            return $callback();
        } finally {
            $this->shopId = $previous;
        }
    }

    /**
     * Run the callback without the shop scope — Admin panel and
     * system jobs only. Every bypass leaves a structured
     * tenant.scope_bypassed log line with the reason and the caller
     * (S05 N1): unscoped reads must always be attributable.
     */
    public function bypass(string $reason, Closure $callback): mixed
    {
        // Read-only shop lookups (S08 4.1) are routine, not
        // suspicious: they log at debug, everything else at warning.
        Log::log(
            str_starts_with($reason, 'lookup:') ? 'debug' : 'warning',
            'tenant.scope_bypassed',
            [
                'reason' => $reason,
                'caller' => $this->caller(),
            ],
        );

        $previous = $this->bypassReason;

        $this->bypassReason = $reason;

        try {
            return $callback();
        } finally {
            $this->bypassReason = $previous;
        }
    }

    public function isBypassed(): bool
    {
        return $this->bypassReason !== null;
    }

    /**
     * The first frame outside this class, as "file:line" — the code
     * that asked for the bypass.
     */
    private function caller(): string
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 6);

        foreach (array_slice($trace, 1) as $frame) {
            if (($frame['class'] ?? '') !== self::class) {
                return sprintf('%s:%d', $frame['file'] ?? 'unknown', $frame['line'] ?? 0);
            }
        }

        return 'unknown';
    }
}
