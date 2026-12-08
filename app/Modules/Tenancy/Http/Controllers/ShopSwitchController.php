<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * POST /app/shops/switch (S08 4.11): validates an ACTIVE
 * membership of the current user in the target shop — any shop
 * status, so a member can land on the blocked page and decide —
 * then stamps current_shop_id and last_used_at and redirects to
 * the smart home.
 */
final class ShopSwitchController
{
    public function __construct(private readonly ShopContext $context) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_uid' => ['required', 'string', 'size:26'],
        ]);

        $userId = (int) $request->user()?->id;

        $membership = $this->context->bypass(
            'lookup: switch shop',
            fn () => Membership::query()
                ->where('user_id', $userId)
                ->where('status', MembershipStatus::Active->value)
                ->whereIn('shop_id', Shop::query()->select('id')->where('uid', (string) $data['shop_uid']))
                ->first(),
        );

        if ($membership === null) {
            abort(404);
        }

        $membership->last_used_at = now();
        $membership->save();

        session(['current_shop_id' => $membership->shop_id]);

        return redirect()->route('app.home');
    }
}
