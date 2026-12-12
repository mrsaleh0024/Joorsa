<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Models\Shop;

/**
 * The free-text payment note (S08 4.6): up to 500 characters of
 * "how else can they pay me" — links, accounts, anything. Audited
 * by field name only.
 */
final class UpdatePaymentNote
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(Shop $shop, ?string $note): void
    {
        $this->inTransaction(function () use ($shop, $note): null {
            $note = trim((string) $note);

            if ($shop->payment_note === $note) {
                return null; // nothing changed, no audit noise
            }

            $shop->payment_note = $note === '' ? null : $note;
            $shop->save();

            $membership = app(CurrentShopContext::class)->requireMembership();

            $this->audit->log(
                AuditAction::ShopSettingsChanged,
                Actor::membership($membership->id, ''),
                $shop->id,
                $shop,
                null,
                ['fields' => ['payment_note']],
            );

            return null;
        });
    }
}
