<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use App\Modules\Support\Enums\EventType;

/**
 * Which handlers listen to which domain events (S05 4.2.5).
 * Module providers register their handlers at boot; dispatching
 * happens after commit, one independent job per handler.
 */
final class DomainEventBus
{
    /**
     * @var array<string, list<class-string>>
     */
    private array $handlers = [];

    /**
     * Register a handler for the given event types.
     *
     * @param  array<EventType|string>  $types
     */
    public function register(array $types, string $handler): void
    {
        foreach ($types as $type) {
            $key = $type instanceof EventType ? $type->value : (string) $type;

            if (! isset($this->handlers[$key])) {
                $this->handlers[$key] = [];
            }

            if (! in_array($handler, $this->handlers[$key], true)) {
                $this->handlers[$key][] = $handler;
            }
        }
    }

    /**
     * @return list<class-string>
     */
    public function handlersFor(EventType $type): array
    {
        return $this->handlers[$type->value] ?? [];
    }
}
