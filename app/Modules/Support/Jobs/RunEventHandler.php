<?php

declare(strict_types=1);

namespace App\Modules\Support\Jobs;

use App\Modules\Support\Models\DomainEvent;
use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use LogicException;

/**
 * Runs one registered event handler against one recorded event,
 * inside the shop context the event belongs to (S05 4.2.5).
 * Handlers are idempotent — a retry after a partial failure must
 * stay safe.
 */
final class RunEventHandler implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public readonly int $eventId,
        public readonly string $handlerClass,
    ) {}

    public function handle(ShopContext $context): void
    {
        $event = DomainEvent::query()->find($this->eventId);

        if ($event === null) {
            return; // purged meanwhile; nothing to do
        }

        $handler = app($this->handlerClass);

        if (! method_exists($handler, 'handle')) {
            throw new LogicException("Event handler {$this->handlerClass} needs a handle(DomainEvent) method.");
        }

        $run = static fn (): mixed => $handler->handle($event);

        if ($event->shop_id === null) {
            $run();

            return;
        }

        $context->run((int) $event->shop_id, $run);
    }
}
