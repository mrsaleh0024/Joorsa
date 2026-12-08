<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\DTOs\ContactPolicySettings;
use App\Modules\Tenancy\Models\Shop;

/**
 * Save the contact policy (S08 4.7): the four validated values
 * land on shops.contact_policy and the audit entry carries the
 * before/after numbers — meta stays digits-only.
 */
final class UpdateContactPolicy
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(Shop $shop, ContactPolicySettings $settings): void
    {
        $this->inTransaction(function () use ($shop, $settings): null {
            $before = $shop->contactPolicy();

            $shop->contact_policy = $settings;
            $shop->save();

            $membership = app(CurrentShopContext::class)->requireMembership();

            $this->audit->log(
                AuditAction::ShopContactPolicyChanged,
                Actor::membership($membership->id, ''),
                $shop->id,
                $shop,
                null,
                [
                    'before' => $before->toArray(),
                    'after' => $settings->toArray(),
                ],
            );

            return null;
        });
    }
}
