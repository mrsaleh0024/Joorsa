<?php

declare(strict_types=1);

namespace App\Modules\Support\Tenancy\Exceptions;

use RuntimeException;

/**
 * Thrown when tenant-scoped work runs without a shop context (and
 * without an explicit bypass) — fail-closed in every environment,
 * production included (S05 4.1). Internal error: the user only sees
 * the error_id of the 500 the central renderer produces.
 */
final class TenantContextMissing extends RuntimeException
{
    public function __construct(string $message = 'No shop context was set for a tenant-scoped operation.')
    {
        parent::__construct($message);
    }
}
