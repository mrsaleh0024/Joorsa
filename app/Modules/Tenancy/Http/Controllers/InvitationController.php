<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\InviteMember;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Http\Requests\InviteMemberRequest;
use App\Modules\Tenancy\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;

/**
 * Invitation creation and one-time link display (S08 4.8): the
 * raw token lives in one encrypted session flash — a refresh on
 * the link page redirects back to the team without an error.
 */
final class InvitationController
{
    public function __construct(private readonly InviteMember $invite) {}

    public function create(): Response
    {
        return response()
            ->view('modules.tenancy.team.invite')
            ->header('Cache-Control', 'no-store');
    }

    public function store(InviteMemberRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $role = MembershipRole::from((string) $data['role']);

        $permissions = isset($data['permissions'])
            ? array_values((array) $data['permissions'])
            : null;

        $result = ($this->invite)(
            (string) $data['invited_name'],
            (string) $data['phone'],
            $role,
            $role === MembershipRole::Custom ? ($permissions ?? []) : $permissions,
        );

        $request->session()->flash(
            'invitation.pending',
            Crypt::encryptString(json_encode(['token' => $result['token'], 'id' => $result['invitation_id']]) ?: ''),
        );

        return redirect()->route('app.team.invite.link');
    }

    /**
     * The single display of the raw link; pull() destroys it.
     */
    public function link(Request $request): Response|RedirectResponse
    {
        $cipher = $request->session()->pull('invitation.pending');

        if (! is_string($cipher) || $cipher === '') {
            return redirect()->route('app.team.index');
        }

        $payload = json_decode((string) Crypt::decryptString($cipher), true);

        if (! is_array($payload) || ! isset($payload['token'])) {
            return redirect()->route('app.team.index');
        }

        $current = app(CurrentShopContext::class);
        $shop = $current->requireShop();
        $member = $current->requireMembership();

        $link = rtrim((string) config('app.url'), '/').'/join/'.$payload['token'];

        // The ready-to-send message (lang) with no server-side PII
        // beyond what the inviter typed themselves.
        $invitation = Invitation::query()->find($payload['id']);

        return response()
            ->view('modules.tenancy.team.link', [
                'link' => $link,
                'message' => __('tenancy.team.invite.message', [
                    'name' => $invitation->invited_name,
                    'shop' => $shop->name,
                    'link' => $link,
                ]),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function resend(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('resend', $invitation);

        // A fresh token replaces the revoked previous one.
        $invitation->revoked_at = now();
        $invitation->save();

        $member = app(CurrentShopContext::class)->requireMembership();

        $result = ($this->invite)(
            $invitation->invited_name,
            $invitation->phone,
            $invitation->role,
            $invitation->role === MembershipRole::Custom ? ($invitation->permissions ?? []) : null,
        );

        $request->session()->flash(
            'invitation.pending',
            Crypt::encryptString(json_encode(['token' => $result['token'], 'id' => $result['invitation_id']]) ?: ''),
        );

        return redirect()->route('app.team.invite.link');
    }

    public function destroy(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('revoke', $invitation);

        $invitation->revoked_at = now();
        $invitation->save();

        toast('success', __('tenancy.toast.invite_revoked'));

        return redirect()->route('app.team.index');
    }
}
