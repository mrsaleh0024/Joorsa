<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Exceptions\BusinessRuleException;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Optimistic locking (S05 4.5.7): the version is the model's
 * updated_at formatted as 'U.u' (microsecond precision); forms send
 * it back in _version. A stale version means someone else saved
 * first — CONFLICT, the user reloads and retries.
 */
final class OptimisticLock
{
    public static function assertFresh(Model $model, ?string $clientVersion): void
    {
        if ($clientVersion === null) {
            return; // first write, nothing to compare
        }

        if (self::version($model) !== $clientVersion) {
            throw new BusinessRuleException(ErrorCode::Conflict);
        }
    }

    /**
     * The version string a form should embed for the next submit.
     */
    public static function version(Model $model): ?string
    {
        $updatedAt = $model->getAttribute('updated_at');

        return $updatedAt instanceof CarbonInterface
            ? $updatedAt->format('U.u')
            : null;
    }
}
