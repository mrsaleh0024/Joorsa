<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Models\Shop;
use App\Modules\Tenancy\Models\ShopPaymentCard;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Payment cards (S08 4.6): add at most five Luhn-valid unique cards
 * per shop. Card numbers never reach the audit meta or the logs —
 * only the literal field name 'payment_cards'. The audit actor is
 * the current membership.
 */
final class SavePaymentCard
{
    /** @use InTransaction<mixed> */
    use InTransaction;

    public function __construct(private readonly AuditLogger $audit) {}

    public function add(Shop $shop, string $cardNumber, string $holderName, ?string $bankName): ShopPaymentCard
    {
        $cardNumber = $this->digits($cardNumber);

        $this->assertLuhn($cardNumber);

        $count = $shop->paymentCards()->count();

        if ($count >= (int) config('joorsa.payments.max_cards')) {
            throw new BusinessRuleException(ErrorCode::PaymentCardLimit);
        }

        return $this->store($shop, $cardNumber, $holderName, $bankName);
    }

    public function update(ShopPaymentCard $card, string $cardNumber, string $holderName, ?string $bankName): ShopPaymentCard
    {
        $cardNumber = $this->digits($cardNumber);

        $this->assertLuhn($cardNumber);

        try {
            return $this->inTransaction(function () use ($card, $cardNumber, $holderName, $bankName): ShopPaymentCard {
                $card->card_number = $cardNumber;
                $card->holder_name = $holderName;
                $card->bank_name = $bankName;
                $card->save();

                $this->audit($card->shop_id);

                return $card;
            });
        } catch (UniqueConstraintViolationException) {
            // A duplicate of another card of this shop: the same
            // user-facing answer as the unique rule on add.
            throw new BusinessRuleException(ErrorCode::ValidationFailed, field: 'card_number');
        }
    }

    public function remove(ShopPaymentCard $card): void
    {
        $this->inTransaction(function () use ($card): null {
            $card->delete();

            $this->audit($card->shop_id);

            return null;
        });
    }

    /**
     * @param  array<int, string>  $orderedIds  card uids in the new order
     */
    public function reorder(Shop $shop, array $orderedIds): void
    {
        $this->inTransaction(function () use ($shop, $orderedIds): null {
            foreach (array_values($orderedIds) as $index => $uid) {
                ShopPaymentCard::query()
                    ->where('shop_id', $shop->id)
                    ->where('uid', $uid)
                    ->update(['sort_order' => $index]);
            }

            $this->audit($shop->id);

            return null;
        });
    }

    private function store(Shop $shop, string $cardNumber, string $holderName, ?string $bankName): ShopPaymentCard
    {
        try {
            return $this->inTransaction(function () use ($shop, $cardNumber, $holderName, $bankName): ShopPaymentCard {
                $next = (int) ($shop->paymentCards()->max('sort_order') ?? -1) + 1;

                $card = $shop->paymentCards()->create([
                    'card_number' => $cardNumber,
                    'holder_name' => $holderName,
                    'bank_name' => $bankName,
                    'sort_order' => $next,
                ]);

                $this->audit($shop->id);

                return $card;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException(ErrorCode::ValidationFailed, field: 'card_number');
        }
    }

    private function assertLuhn(string $cardNumber): void
    {
        if (strlen($cardNumber) !== 16 || ! $this->luhnValid($cardNumber)) {
            throw new BusinessRuleException(ErrorCode::ValidationFailed, field: 'card_number');
        }
    }

    private function digits(string $value): string
    {
        return Normalizer::digitsToLatin(preg_replace('/[\s-]+/', '', $value) ?? $value);
    }

    private function luhnValid(string $number): bool
    {
        $sum = 0;

        for ($index = 0, $length = strlen($number); $index < $length; $index++) {
            $digit = (int) $number[$length - 1 - $index];

            if ($index % 2 === 1) {
                $digit *= 2;

                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
        }

        return $sum % 10 === 0;
    }

    private function audit(int $shopId): void
    {
        $this->audit->log(
            AuditAction::ShopSettingsChanged,
            Actor::membership(app(CurrentShopContext::class)->requireMembership()->id, ''),
            $shopId,
            null,
            null,
            ['fields' => ['payment_cards']],
        );
    }
}
