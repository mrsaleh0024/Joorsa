<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Enums\SalesProfile;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Support\Services\OptimisticLock;
use App\Modules\Support\Social\SocialHandle;
use App\Modules\Support\Social\SocialNetwork;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Models\Shop;

/**
 * Save the shop profile (S08 4.5): name, sales profile, margin and
 * the four social handles (normalized to canonical ids). Optimistic
 * lock via _version; audited as shop.settings_changed with the
 * changed FIELD NAMES only — never the values.
 */
final class UpdateShopProfile
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{name?: string, sales_profile?: SalesProfile, default_margin_percent?: int|null, instagram_id?: ?string, telegram_id?: ?string, bale_id?: ?string, eitaa_id?: ?string}  $input
     */
    public function __invoke(Shop $shop, array $input, ?string $clientVersion): void
    {
        OptimisticLock::assertFresh($shop, $clientVersion);

        $this->inTransaction(function () use ($shop, $input): null {
            $changed = [];

            $fields = [
                'name' => isset($input['name'])
                    ? Normalizer::clean($input['name'])
                    : null,
                'sales_profile' => $input['sales_profile'] ?? null,
                'default_margin_percent' => array_key_exists('default_margin_percent', $input)
                    ? $input['default_margin_percent']
                    : null,
            ];

            foreach ($fields as $field => $value) {
                if ($value !== null && $shop->getAttribute($field) !== $value) {
                    $shop->setAttribute($field, $value);
                    $changed[] = $field;
                }
            }

            $handles = new SocialHandle;

            foreach (SocialNetwork::cases() as $networkEnum) {
                $key = $networkEnum->value.'_id';

                if (! array_key_exists($key, $input)) {
                    continue;
                }

                $normalized = $handles->normalize($networkEnum, $input[$key]);

                if ($shop->getAttribute($key) !== $normalized) {
                    $shop->setAttribute($key, $normalized);
                    $changed[] = $key;
                }
            }

            if ($changed === []) {
                return null;
            }

            $shop->save();

            $this->audit->log(
                AuditAction::ShopSettingsChanged,
                Actor::membership(app(CurrentShopContext::class)->requireMembership()->id, ''),
                $shop->id,
                $shop,
                null,
                ['fields' => array_values(array_unique($changed))],
            );

            return null;
        });
    }
}
