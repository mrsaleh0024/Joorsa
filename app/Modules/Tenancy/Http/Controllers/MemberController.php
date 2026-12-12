<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\ManageMember;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Http\Requests\MemberUpdateRequest;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Editing a member's role and permissions, suspending,
 * reactivating and removing (S08 4.10) — every mutation goes
 * through the MembershipPolicy guards and takes effect on the
 * member's next request.
 */
final class MemberController
{
    public function __construct(private readonly ManageMember $manage) {}

    public function edit(Membership $membership): Response
    {
        return response()
            ->view('modules.tenancy.team.edit', [
                'member' => $membership,
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function update(MemberUpdateRequest $request, Membership $membership): RedirectResponse
    {
        Gate::authorize('update', $membership);

        $data = $request->validated();

        $role = MembershipRole::from((string) $data['role']);

        $permissions = isset($data['permissions'])
            ? array_values((array) $data['permissions'])
            : null;

        ($this->manage)->changeRole($membership, $role, $permissions);

        toast('success', __('tenancy.toast.member_updated'));

        return redirect()->route('app.team.index');
    }

    public function suspend(Membership $membership): RedirectResponse
    {
        Gate::authorize('suspend', $membership);

        ($this->manage)->suspend($membership);

        toast('success', __('tenancy.toast.member_updated'));

        return redirect()->route('app.team.index');
    }

    public function reactivate(Membership $membership): RedirectResponse
    {
        Gate::authorize('suspend', $membership); // the same guard: team.manage

        ($this->manage)->reactivate($membership);

        toast('success', __('tenancy.toast.member_updated'));

        return redirect()->route('app.team.index');
    }

    public function destroy(Membership $membership): RedirectResponse
    {
        Gate::authorize('remove', $membership);

        ($this->manage)->remove($membership);

        toast('success', __('tenancy.toast.member_removed'));

        return redirect()->route('app.team.index');
    }
}
