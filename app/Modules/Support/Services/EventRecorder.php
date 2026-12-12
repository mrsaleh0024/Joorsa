<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Jobs\RunEventHandler;
use App\Modules\Support\Models\DomainEvent;
use App\Modules\Support\Tenancy\ShopContext;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LogicException;

/**
 * The only way into the domain event ledger (S05 4.2). Must run
 * inside the same transaction as the state change; handlers are
 * dispatched as independent queue jobs after commit — one failing
 * handler never blocks another.
 */
final class EventRecorder
{
    /** Ledger ceiling per payload (S05 3.2). */
    private const MAX_PAYLOAD_BYTES = 8192;

    public function __construct(
        private readonly ShopContext $context,
        private readonly DomainEventBus $bus,
    ) {}

    /**
     * Record a domain event; shop and actor default to the ambient
     * context and the system respectively.
     *
     * @param  array<string, mixed>  $payload
     */
    public function record(
        EventType $type,
        ?Model $subject = null,
        array $payload = [],
        ?Actor $actor = null,
        ?int $shopId = null,
        ?CarbonInterface $occurredAt = null,
    ): DomainEvent {
        if (DB::transactionLevel() === 0) {
            if (! app()->isProduction()) {
                throw new LogicException('EventRecorder::record must run inside the state-change transaction.');
            }

            // Production keeps flowing but leaves a trace.
            Log::error('support.event_recorded_outside_transaction', [
                'error_id' => (string) Str::ulid(),
                'type' => $type->value,
            ]);
        }

        $actor ??= Actor::system('event_recorder');
        $shopId ??= $this->context->id();

        $event = new DomainEvent([
            'shop_id' => $shopId,
            'type' => $type->value,
            'subject_type' => $subject === null ? null : $this->morphAlias($subject),
            'subject_id' => $subject?->getKey(),
            'actor_type' => $actor->type->value,
            'actor_id' => $actor->id,
            'payload' => PayloadGuard::clean($payload, self::MAX_PAYLOAD_BYTES),
            'occurred_at' => $occurredAt ?? now(),
            'recorded_at' => now(),
        ]);

        $event->save();

        $this->dispatchHandlers($event, $type);

        return $event;
    }

    /**
     * After the transaction commits, each registered handler gets
     * its own independent job on the default queue (S05 4.2.5).
     */
    private function dispatchHandlers(DomainEvent $event, EventType $type): void
    {
        DB::afterCommit(function () use ($event, $type): void {
            foreach ($this->bus->handlersFor($type) as $handler) {
                RunEventHandler::dispatch($event->id, $handler);
            }
        });
    }

    /**
     * subject_type is always a morph alias (S05 4.2.6) — class names
     * never reach the database.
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
