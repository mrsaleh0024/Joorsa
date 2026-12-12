<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Navigation (S04 section 3.2)
    |--------------------------------------------------------------------------
    |
    | Declarative items for the app and admin shells.
    | Support\Navigation\NavigationBuilder::for('app'|'admin') filters
    | (route exists, gate allows) and orders them; a missing route or
    | a denied ability simply hides the item.
    |
    | Route names are the CONTRACT for later sections (S07+); if a
    | section needs a different name it updates this file with it.
    |
    */

    'app' => [
        ['key' => 'today', 'label' => 'nav.today', 'icon' => 'house', 'route' => 'app.today', 'can' => 'opportunities.view', 'slot' => 'tab', 'order' => 10],
        ['key' => 'invoices', 'label' => 'nav.invoices', 'icon' => 'receipt-text', 'route' => 'app.invoices.index', 'can' => 'invoices.view', 'slot' => 'tab', 'order' => 20],
        ['key' => 'new_invoice', 'label' => 'nav.new_invoice', 'icon' => 'plus', 'route' => 'app.invoices.create', 'can' => 'invoices.create', 'slot' => 'primary', 'order' => 10],
        ['key' => 'customers', 'label' => 'nav.customers', 'icon' => 'users', 'route' => 'app.customers.index', 'can' => 'customers.view', 'slot' => 'tab', 'order' => 30],
        ['key' => 'catalog', 'label' => 'nav.catalog', 'icon' => 'package', 'route' => 'app.catalog.index', 'can' => 'catalog.manage', 'slot' => 'more', 'order' => 10],
        ['key' => 'leads', 'label' => 'nav.leads', 'icon' => 'inbox', 'route' => 'app.leads.index', 'can' => 'leads.manage', 'slot' => 'more', 'order' => 20],
        ['key' => 'segments', 'label' => 'nav.segments', 'icon' => 'tag', 'route' => 'app.segments.index', 'can' => 'customers.view', 'slot' => 'more', 'order' => 30],
        ['key' => 'team', 'label' => 'nav.team', 'icon' => 'users', 'route' => 'app.team.index', 'can' => 'team.manage', 'slot' => 'more', 'order' => 40],
        ['key' => 'settings', 'label' => 'nav.settings', 'icon' => 'settings', 'route' => 'app.settings.shop', 'can' => 'shop.settings', 'slot' => 'more', 'order' => 50],
        // No route yet: the help page is hidden until a section builds it.
        ['key' => 'help', 'label' => 'nav.help', 'icon' => 'circle-help', 'route' => 'app.help', 'can' => null, 'slot' => 'more', 'order' => 60],
        ['key' => 'logout', 'label' => 'nav.logout', 'icon' => 'log-out', 'route' => 'auth.logout', 'can' => null, 'slot' => 'more-footer', 'order' => 10, 'method' => 'post'],
    ],

    // S19 fills the admin navigation.
    'admin' => [],

];
