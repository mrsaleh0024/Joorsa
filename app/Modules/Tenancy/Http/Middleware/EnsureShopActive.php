<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\ShopStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The current shop must be usable (S08 4.1): active continues;
 * blocked answers the shop.blocked page with the seller-visible
 * reason (HTTP 403, JSON SHOP_BLOCKED); archived the same page
 * with its own copy and no reason. The account pages, the shop
 * switcher and the no-shop page are exempt upstream.
 */
final class EnsureShopActive
{
    public function __construct(private readonly CurrentShopContext $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $shop = $this->current->shop();

        if ($shop === null || $shop->status === ShopStatus::Active) {
            return $next($request);
        }

        $blocked = $shop->status === ShopStatus::Blocked;

        if ($request->expectsJson() || $request->header('X-Requested-With') !== null) {
            abort(response()->json([
                'error' => [
                    'code' => 'SHOP_BLOCKED',
                    'message' => $blocked
                        ? __('tenancy.blocked.title')
                        : __('tenancy.blocked.archived'),
                ],
            ], 403));
        }

        return response()
            ->view('modules.tenancy.blocked', [
                'blocked' => $blocked,
                'reason' => $blocked ? $shop->blocked_reason : null,
            ])
            ->setStatusCode(403);
    }
}
