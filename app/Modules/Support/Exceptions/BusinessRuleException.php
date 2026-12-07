<?php

declare(strict_types=1);

namespace App\Modules\Support\Exceptions;

use App\Modules\Support\Enums\ErrorCode;
use RuntimeException;

/**
 * A user-facing business failure (S05 4.5.2): stable code, optional
 * field for the form, params for the lang message and optional meta
 * for the JSON contract (e.g. the customer uid behind
 * CUSTOMER_PHONE_EXISTS). The message is built from lang/fa/errors.
 */
final class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<string, string|int|float>  $params
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        public readonly ?string $field = null,
        public readonly array $params = [],
        public readonly array $meta = [],
    ) {
        parent::__construct($this->resolveMessage());
    }

    private function resolveMessage(): string
    {
        return (string) __('errors.'.$this->errorCode->value, $this->params);
    }
}
