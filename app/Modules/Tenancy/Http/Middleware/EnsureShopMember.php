<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Models\Membership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The current shop (S08 4.1). session('current_shop_id') is only a
 * SUGGESTION — every request re-validates an active membership for
 * that (user, shop) pair against the database; a stale or forged
 * value is dropped and the best membership is picked instead:
 * greatest last_used_at (nulls last), then joined_at. last_used_at
 * is stamped only here and on switch — never on every request.
 *
 * The lookup queries run through ShopContext::bypass('lookup: …')
 * because they legitimately span shops; those bypasses log at
 * debug level (S05 amendment).
 */
final class EnsureShopMember
{
    public function __construct(
        private readonly ShopContext $context,
        private readonly CurrentShopContext $current,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request); // the auth middleware owns guests
        }

        $membership = $this->suggestedMembership($user->id)
            ?? $this->freshestMembership($user->id);

        if ($membership === null) {
            return $this->noShop($request);
        }

        $shop = $this->context->bypass(
            'lookup: current shop',
            fn () => $membership->shop()->first(),
        );

        if ($shop === null) {
            return $this->noShop($request);
        }

        $this->context->set($shop->id);

        $this->current->set($shop, $membership);

        view()->share('currentShop', $shop);
        view()->share('currentMembership', $membership);

        return $next($request);
    }

    /**
     * The session suggestion, validated fresh against the database
     * — never trusted (N1).
     */
    private function suggestedMembership(int $userId): ?Membership
    {
        $shopId = session('current_shop_id');

        if (! is_int($shopId) && ! is_string($shopId)) {
            return null;
        }

        $membership = $this->context->bypass(
            'lookup: suggested membership',
            fn () => Membership::query()
                ->where('user_id', $userId)
                ->where('shop_id', (int) $shopId)
                ->where('status', MembershipStatus::Active->value)
                ->first(),
        );

        if ($membership === null) {
            // A stale/forged suggestion is dropped, not an error.
            session()->forget('current_shop_id');
        }

        return $membership;
    }

    /**
     * The fallback: the most recently used active membership.
     */
    private function freshestMembership(int $userId): ?Membership
    {
        $membership = $this->context->bypass(
            'lookup: freshest membership',
            fn () => Membership::query()
                ->where('user_id', $userId)
                ->where('status', MembershipStatus::Active->value)
                ->orderByRaw('last_used_at DESC NULLS LAST')
                ->orderByDesc('joined_at')
                ->first(),
        );

        if ($membership !== null) {
            $membership->last_used_at = now();
            $membership->save();

            session(['current_shop_id' => $membership->shop_id]);
        }

        return $membership;
    }

    /**
     * No active membership: suspended-only users get the halted
     * message on the same page. JSON answers PERMISSION_DENIED.
     */
    private function noShop(Request $request): Response
    {
        if ($request->expectsJson() || $request->header('X-Requested-With') !== null) {
            abort(response()->json([
                'error' => [
                    'code' => 'PERMISSION_DENIED',
                    'message' => __('errors.PERMISSION_DENIED'),
                ],
            ], 403));
        }

        $suspendedOnly = $this->context->bypass(
            'lookup: suspended membership check',
            fn () => Membership::query()
                ->where('user_id', (int) $request->user()?->id)
                ->where('status', MembershipStatus::Suspended->value)
                ->exists(),
        );

        if ($suspendedOnly) {
            session()->flash('shop.suspended', true);
        }

        return redirect()->route('app.no_shop');
    }
}
