<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Queries;

use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\DTOs\PaymentMethodsSnapshot;
use App\Modules\Tenancy\Models\Shop;
use App\Modules\Tenancy\Models\ShopPaymentCard;

/**
 * The payment methods read side (S08 4.6): the ordered cards plus
 * the note — this is what the invoice snapshot (S12) copies.
 */
final class PaymentMethodsQuery
{
    public function __construct(private readonly ShopContext $context) {}

    public function snapshot(int $shopId): PaymentMethodsSnapshot
    {
        $cards = $this->context->bypass(
            'lookup: payment snapshot',
            fn () => ShopPaymentCard::query()
                ->where('shop_id', $shopId)
                ->orderBy('sort_order')
                ->get()
                ->map(static fn (ShopPaymentCard $card): array => [
                    'card_number' => $card->card_number,
                    'holder_name' => $card->holder_name,
                    'bank_name' => $card->bank_name,
                ])
                ->values()
                ->all(),
        );

        $note = $this->context->bypass(
            'lookup: payment note',
            fn () => Shop::query()
                ->where('id', $shopId)
                ->value('payment_note'),
        );

        return new PaymentMethodsSnapshot(cards: $cards, note: $note);
    }
}
