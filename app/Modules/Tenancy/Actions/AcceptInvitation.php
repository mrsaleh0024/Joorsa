<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Identity\Actions\CreateUserAccount;
use App\Modules\Identity\DTOs\CreatedAccount;
use App\Modules\Identity\Models\User;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Services\EventRecorder;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Accept an invitation on POST /join/{token} (S08 4.9): inside one
 * transaction the invitation is re-checked and locked, the user is
 * created (new phone, with the S07 password rules) or authenticated
 * (existing phone), the membership is created from the invitation's
 * role/permissions, accepted_at/accepted_user_id are stamped and
 * member.joined is recorded. Two concurrent accepts: only one wins
 * the row lock. Returns the account (new users get their recovery
 * codes) — the controller handles login + session.
 */
final class AcceptInvitation
{
    /** @use InTransaction<array{membership: Membership, account: ?CreatedAccount, user: User}> */
    use InTransaction;

    public function __construct(
        private readonly ShopContext $context,
        private readonly EventRecorder $events,
        private readonly CreateUserAccount $createUserAccount,
    ) {}

    /**
     * @return array{membership: Membership, account: ?CreatedAccount, user: User}
     */
    public function __invoke(Invitation $invitation, string $password): array
    {
        return $this->inTransaction(function () use ($invitation, $password): array {
            // Re-check under the row lock: expired/revoked/accepted
            // invitations never change anything.
            $row = DB::table('invitations')
                ->where('id', $invitation->id)
                ->lockForUpdate()
                ->first();

            if ($row === null || $row->accepted_at !== null || $row->revoked_at !== null) {
                throw new BusinessRuleException(ErrorCode::LinkUnavailable);
            }

            if (now()->isAfter(Carbon::parse($row->expires_at))) {
                throw new BusinessRuleException(ErrorCode::InvitationExpired);
            }

            /** @var User|null $user */
            $user = User::query()->where('phone', $row->phone)->first();

            $account = null;

            if ($user === null) {
                // The name is pre-filled from the invitation.
                $account = ($this->createUserAccount)(
                    (string) $row->invited_name,
                    (string) $row->phone,
                    $password,
                );

                $user = $account->user;
            } else {
                if (! Hash::check($password, $user->password)) {
                    throw new BusinessRuleException(ErrorCode::Unauthenticated, meta: ['reason' => 'password']);
                }

                if ($user->isBlocked()) {
                    throw new BusinessRuleException(ErrorCode::Unauthenticated, meta: ['reason' => 'blocked']);
                }
            }

            $membership = $this->context->bypass(
                'provision: accepted membership',
                function () use ($row, $user): Membership {
                    // The raw row carries permissions as a JSON
                    // string — decode before the array cast stores
                    // it double-encoded.
                    $membership = new Membership([
                        'shop_id' => $row->shop_id,
                        'user_id' => $user->id,
                        'role' => $row->role,
                        'permissions' => json_decode((string) ($row->permissions ?? '[]'), true) ?: [],
                        'status' => MembershipStatus::Active->value,
                        'joined_at' => now(),
                        'last_used_at' => now(),
                        'created_by_membership_id' => $row->created_by_membership_id,
                    ]);
                    $membership->save();

                    return $membership;
                },
            );

            DB::table('invitations')
                ->where('id', $invitation->id)
                ->update(['accepted_at' => now(), 'accepted_user_id' => $user->id]);

            $this->events->record(
                EventType::MemberJoined,
                $membership,
                ['membership_id' => $membership->id, 'role' => $row->role, 'via' => 'invitation'],
                Actor::user($user->id, ''),
                (int) $row->shop_id,
            );

            return ['membership' => $membership, 'account' => $account, 'user' => $user];
        });
    }
}
