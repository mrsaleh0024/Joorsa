<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Http\Response;

/**
 * The team page (S08 4.10/6): the members list (phones masked for
 * everyone but the member themself) plus the open invitations with
 * their computed states.
 */
final class TeamController
{
    public function __construct(private readonly ShopContext $context) {}

    public function index(): Response
    {
        $current = app(CurrentShopContext::class);
        $shop = $current->requireShop();

        $members = $this->context->bypass(
            'lookup: team members',
            fn () => Membership::query()
                ->where('shop_id', $shop->id)
                ->with('user:id,name,phone,last_login_at')
                ->orderByDesc('role')
                ->get(),
        );

        $invitations = $this->context->bypass(
            'lookup: open invitations',
            fn () => Invitation::query()
                ->where('shop_id', $shop->id)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->orderByDesc('id')
                ->get(),
        );

        return response()
            ->view('modules.tenancy.team.index', [
                'members' => $members,
                'invitations' => $invitations,
                'viewerId' => $current->requireMembership()->user_id,
            ])
            ->header('Cache-Control', 'no-store');
    }
}
