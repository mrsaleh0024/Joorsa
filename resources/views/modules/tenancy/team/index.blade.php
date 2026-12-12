@php
    /*
     | The team page (S08 4.10/6): the members list — phone masked
     | for everyone but the member themself — and the open
     | invitations with their computed states and expiry.
     */
    $maskPhone = static function (?string $phone): string {
        return $phone === null ? '' : mb_substr($phone, 0, 4).'••••'.mb_substr($phone, -4);
    };
@endphp

@extends('layouts.app')

@section('title', __('tenancy.team.title'))

@section('app_body')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-title font-bold text-primary">{{ __('tenancy.team.title') }}</h1>
            <x-ui.button :href="route('app.team.invite')" icon="plus">{{ __('tenancy.team.invite') }}</x-ui.button>
        </div>

        <section>
            <h2 class="mb-3 text-small font-medium text-ink-2">{{ __('tenancy.team.members') }}</h2>

            @if($members->isEmpty())
                <div class="rounded-card border border-line bg-surface p-6 text-center">
                    <p class="text-body text-ink-2">{{ __('tenancy.team.empty') }}</p>
                    <div class="mt-4">
                        <x-ui.button :href="route('app.team.invite')" icon="plus">{{ __('tenancy.team.invite') }}</x-ui.button>
                    </div>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($members as $member)
                        <div class="rounded-card border border-line bg-surface p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-body font-medium text-ink">
                                        {{ $member->user->name }}
                                        @if($member->user_id === $viewerId)
                                            <span class="text-small text-ink-2">(شما)</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-small text-ink-2" dir="ltr">
                                        {{ $member->user_id === $viewerId ? $member->user->phone : $maskPhone($member->user->phone) }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-3">
                                    <div class="text-end">
                                        <x-ui.badge tone="action">{{ __('tenancy.roles.'.$member->role->value) }}</x-ui.badge>
                                        <div class="mt-1">
                                            <x-ui.badge tone="{{ $member->isSuspended() ? 'warning' : 'success' }}" icon="{{ $member->isSuspended() ? 'hourglass' : 'check' }}">
                                                {{ __('tenancy.team.status.'.$member->status->value) }}
                                            </x-ui.badge>
                                        </div>
                                    </div>

                                    @if(! $member->isOwner())
                                        <div class="flex items-center gap-1">
                                            <x-ui.button :href="route('app.team.edit', $member)" variant="ghost" icon="pencil-line" aria-label="{{ __('tenancy.team.member.edit') }}" />
                                            @if($member->isSuspended())
                                                <form method="POST" action="{{ route('app.team.reactivate', $member) }}">
                                                    @csrf
                                                    <x-ui.button type="submit" variant="ghost" icon="refresh-cw" aria-label="{{ __('tenancy.team.member.reactivate') }}" />
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('app.team.suspend', $member) }}" data-confirm-title="{{ __('tenancy.team.member.suspend_title', ['name' => $member->user->name]) }}" data-confirm-body="{{ __('tenancy.team.member.suspend_body') }}" data-confirm-tone="warning">
                                                    @csrf
                                                    <x-ui.button type="submit" variant="ghost" icon="hourglass" aria-label="{{ __('tenancy.team.member.suspend') }}" />
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('app.team.destroy', $member) }}" data-confirm-title="{{ __('tenancy.team.member.remove_title', ['name' => $member->user->name]) }}" data-confirm-body="{{ __('tenancy.team.member.remove_body') }}" data-confirm-tone="danger">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="ghost" icon="circle-x" tone="danger" aria-label="{{ __('tenancy.team.member.remove') }}" />
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if($invitations->isNotEmpty())
            <section>
                <h2 class="mb-3 text-small font-medium text-ink-2">{{ __('tenancy.team.pending') }}</h2>

                <div class="space-y-3">
                    @foreach($invitations as $invitation)
                        <div class="flex items-center justify-between gap-3 rounded-card border border-line bg-surface p-4">
                            <div>
                                <p class="text-body text-ink">{{ $invitation->invited_name }}</p>
                                <p class="mt-1 text-small text-ink-2" dir="ltr">{{ $maskPhone($invitation->phone) }}</p>
                                <p class="mt-1 text-caption text-ink-2">
                                    {{ __('tenancy.roles.'.$invitation->role->value) }}
                                    ·
                                    {{ __('tenancy.team.invite.expires', ['time' => jrelative($invitation->expires_at)]) }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1">
                                <form method="POST" action="{{ route('app.team.invitations.resend', $invitation) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="ghost" icon="refresh-cw" aria-label="{{ __('tenancy.team.invite.resend') }}" />
                                </form>
                                <form method="POST" action="{{ route('app.team.invitations.destroy', $invitation) }}" data-confirm-title="{{ __('tenancy.team.invite.revoke_title') }}" data-confirm-body="{{ __('tenancy.team.invite.revoke_body') }}" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="ghost" icon="circle-x" tone="danger" aria-label="{{ __('tenancy.team.invite.revoke') }}" />
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
