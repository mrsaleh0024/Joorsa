<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Actions\AcceptInvitation;
use App\Modules\Tenancy\Http\Requests\JoinRequest;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Queries\ShopQueries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

/**
 * The public join flow (S08 4.9): GET finds the invitation by the
 * token hash — revoked/accepted/unknown answer LINK_UNAVAILABLE,
 * expired INVITATION_EXPIRED — and shows one form: existing users
 * type their password, new users pick one. POST runs the
 * transactional accept, logs in, regenerates, stamps
 * current_shop_id; brand-new users see their recovery codes first.
 * A logged-in user with a DIFFERENT phone is told so, with the
 * logout button.
 */
final class JoinController
{
    public function __construct(
        private readonly AcceptInvitation $accept,
        private readonly ShopQueries $shops,
        private readonly ShopContext $context,
    ) {}

    public function show(string $token): Response
    {
        $invitation = $this->findByToken($token);

        // Expired: 409; revoked/accepted/unknown: a plain 404 that
        // confirms nothing (S08 4.9).
        if ($invitation !== null && ! $invitation->isPending() && $invitation->state() === 'expired') {
            abort(response()->view('errors.409', [], 409));
        }

        if ($invitation === null || ! $invitation->isPending()) {
            abort(404);
        }

        $shop = $this->shops->forInvitation($invitation->shop_id);

        if ($shop === null) {
            throw new BusinessRuleException(ErrorCode::LinkUnavailable);
        }

        // Public route, no shop context — the tenant lookups go
        // through a logged bypass (S05/S08).
        $inviter = $this->context->bypass(
            'lookup: invitation inviter',
            fn () => Membership::query()
                ->where('id', $invitation->created_by_membership_id)
                ->first(),
        );

        $existingUser = Auth::user() !== null && Auth::user()->phone === $invitation->phone
            ? Auth::user()
            : null;

        $otherAccount = Auth::check() && Auth::user()->phone !== $invitation->phone;

        return response()
            ->view('modules.tenancy.join', [
                'invitation' => $invitation,
                'shopName' => $shop->name,
                'shopLogoUrl' => $shop->logoUrl(),
                'inviterName' => $inviter?->user->name ?? '',
                'roleLabel' => __('tenancy.roles.'.$invitation->role->value),
                'existingUser' => $existingUser !== null,
                'otherAccount' => $otherAccount,
                'prefilledName' => $invitation->invited_name,
            ])
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex');
    }

    public function accept(JoinRequest $request, string $token): RedirectResponse
    {
        $invitation = $this->findByToken($token);

        if ($invitation !== null && ! $invitation->isPending() && $invitation->state() === 'expired') {
            abort(response()->view('errors.409', [], 409));
        }

        if ($invitation === null || ! $invitation->isPending()) {
            abort(404);
        }

        $result = ($this->accept)($invitation, (string) $request->validated('password'));

        Auth::login($result['user'], true);

        $request->session()->regenerate();

        session(['current_shop_id' => $result['membership']->shop_id]);

        if ($result['account'] !== null) {
            $request->session()->flash(
                'recovery_codes.pending',
                Crypt::encryptString(json_encode($result['account']->recoveryCodes) ?: ''),
            );

            return redirect()->route('app.account.recovery.new');
        }

        return redirect()->route('app.home');
    }

    private function findByToken(string $token): ?Invitation
    {
        if (! preg_match('/^[A-Za-z0-9_-]{40,50}$/', $token)) {
            return null;
        }

        return $this->context->bypass(
            'lookup: invitation by token',
            fn () => Invitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->first(),
        );
    }
}
