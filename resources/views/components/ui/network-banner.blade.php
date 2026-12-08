{{--
    Connectivity banner (S04 section 4.8): one element, wired by
    lib/network-banner.js. Offline shows «اینترنت قطع است»; reconnect
    confirms for 2s. Never a toast.
--}}
<div
    id="ui-network-banner"
    class="ui-network-banner"
    role="status"
    hidden
    data-load="uiNetworkBanner"
>
    <span class="ui-network-banner__icon" aria-hidden="true">
        <x-icon name="wifi-off" size="20" />
    </span>
    <span data-banner-text>{{ __('ui.layout.offline') }}</span>
</div>
