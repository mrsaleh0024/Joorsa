<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\DTOs;

/**
 * The payment methods snapshot (S08 4.6) — what an invoice copies
 * at share time (S12): the ordered cards plus the free-text note.
 */
final class PaymentMethodsSnapshot
{
    /**
     * @param  array<int, array{card_number: string, holder_name: string, bank_name: ?string}>  $cards
     */
    public function __construct(
        public readonly array $cards,
        public readonly ?string $note,
    ) {}
}
