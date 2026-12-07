<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\App;
use LogicException;

/**
 * The only way into the audit ledger (S05 4.3). Support/admin
 * actions require a reason; IP addresses are stored hashed only;
 * meta passes the same PayloadGuard as event payloads.
 */
final class AuditLogger
{
    /** Meta ceiling per entry (S05 3.3). */
    private const MAX_META_BYTES = 4096;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(
        AuditAction $action,
        Actor $actor,
        ?int $shopId = null,
        ?Model $subject = null,
        ?string $reason = null,
        array $meta = [],
    ): AuditLog {
        if ($action->requiresReason() && ($reason === null || trim($reason) === '')) {
            throw new LogicException(sprintf('Audit action %s requires a reason.', $action->value));
        }

        $entry = new AuditLog([
            'shop_id' => $shopId,
            'actor_type' => $actor->type->value,
            'actor_id' => $actor->id,
            'actor_label' => $actor->label === '' ? null : $actor->label,
            'action' => $action->value,
            'subject_type' => $subject === null ? null : $this->morphAlias($subject),
            'subject_id' => $subject?->getKey(),
            'reason' => $reason,
            'ip_hash' => $this->ipHash(),
            'meta' => PayloadGuard::clean($meta, self::MAX_META_BYTES),
        ]);

        $entry->save();

        return $entry;
    }

    /**
     * HMAC-SHA256 of the request IP with APP_KEY; null in jobs and
     * console commands, where no request exists.
     */
    private function ipHash(): ?string
    {
        if (App::runningInConsole()) {
            return null;
        }

        $ip = request()->ip();

        if ($ip === null || $ip === '') {
            return null;
        }

        return hash_hmac('sha256', $ip, (string) config('app.key'));
    }

    /**
     * Subjects are morph aliases, never class names (S05 4.2.6).
     */
    private function morphAlias(Model $subject): string
    {
        $alias = Relation::getMorphAlias($subject::class);

        if ($alias === $subject::class) {
            throw new LogicException(sprintf(
                'Model %s needs a morph alias registered in its module provider.',
                $subject::class,
            ));
        }

        return $alias;
    }
}
