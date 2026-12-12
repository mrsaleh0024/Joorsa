@php
    /*
     | The current-shop chip and the switch sheet (S08 4.11/6):
     | shows the current shop with its logo; tapping it opens the
     | sheet with every ACTIVE membership — the current one marked,
     | blocked ones dimmed but still switchable (so the member can
     | see the reason and leave). Renders nothing when the user
     | holds no membership at all.
     */
    $current = $currentShop ?? null;
    $shops = $switchableShops ?? null;
    $hasOptions = is_array($shops) && count($shops) > 1;
@endphp

@if($current !== null || (is_array($shops) && count($shops) > 0))
    <div class="px-1 pb-4">
        @if($hasOptions)
            <button type="button" class="flex w-full items-center gap-3 rounded-field border border-line bg-surface p-3 text-start transition duration-120 hover:bg-subtle" command="show-modal" commandfor="shop-switch-sheet">
                @if($current?->logo_path !== null)
                    <img src="{{ $current->logoUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-field object-contain" />
                @else
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-field bg-subtle">
                        <x-icon name="store" size="20" class="text-ink-2" />
                    </span>
                @endif
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-body font-medium text-ink">{{ $current?->name ?? __('tenancy.switch.title') }}</span>
                    <span class="block text-caption text-ink-2">{{ __('tenancy.roles.'.($currentMembership?->role->value ?? 'viewer')) }}</span>
                </span>
                <x-icon name="refresh-cw" size="18" class="shrink-0 text-ink-2" />
            </button>
        @elseif($current !== null)
            <div class="flex items-center gap-3 rounded-field border border-line bg-surface p-3">
                @if($current->logo_path !== null)
                    <img src="{{ $current->logoUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-field object-contain" />
                @else
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-field bg-subtle">
                        <x-icon name="store" size="20" class="text-ink-2" />
                    </span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-body font-medium text-ink">{{ $current->name }}</span>
                    <span class="block text-caption text-ink-2">{{ __('tenancy.roles.'.$currentMembership->role->value) }}</span>
                </span>
            </div>
        @endif
    </div>

    @if(is_array($shops) && count($shops) > 0)
        <x-ui.dialog id="shop-switch-sheet" :title="__('tenancy.switch.title')" variant="sheet">
            <ul class="flex flex-col gap-2">
                @foreach($shops as $shop)
                    <li>
                        @if($shop['current'])
                            <div class="flex items-center gap-3 rounded-field border-2 border-action bg-action-subtle p-3" aria-current="true">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-field bg-surface">
                                    <x-icon name="check" size="20" class="text-action" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-body font-medium text-ink">{{ $shop['name'] }}</span>
                                    <span class="block text-caption text-ink-2">{{ __('tenancy.roles.'.$shop['role']) }} · {{ __('tenancy.switch.current') }}</span>
                                </span>
                            </div>
                        @else
                            <form method="POST" action="{{ route('app.shops.switch') }}">
                                @csrf
                                <input type="hidden" name="shop_uid" value="{{ $shop['uid'] }}" />
                                <button type="submit" class="flex w-full items-center gap-3 rounded-field border border-line bg-surface p-3 text-start transition duration-120 hover:bg-subtle @unless($shop['usable']) opacity-60 @endunless">
                                    @if($shop['logo_url'] !== null)
                                        <img src="{{ $shop['logo_url'] }}" alt="" class="h-10 w-10 shrink-0 rounded-field object-contain" />
                                    @else
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-field bg-subtle">
                                            <x-icon name="store" size="20" class="text-ink-2" />
                                        </span>
                                    @endif
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-body font-medium text-ink">{{ $shop['name'] }}</span>
                                        <span class="block text-caption text-ink-2">{{ __('tenancy.roles.'.$shop['role']) }}</span>
                                    </span>
                                    <x-icon name="chevron-left" size="18" class="shrink-0 text-ink-2" />
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.dialog>
    @endif
@endif
