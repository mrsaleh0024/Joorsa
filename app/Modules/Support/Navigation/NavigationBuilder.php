<?php

declare(strict_types=1);

namespace App\Modules\Support\Navigation;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Builds the navigation of a shell from config/navigation.php
 * (S04 section 3.2).
 *
 * Every item must point at an existing route and pass its gate (null
 * can = every member); anything else is silently dropped so shells
 * never render dead links. The result is grouped by slot
 * (tab / primary / more / more-footer) and sorted by order.
 */
final class NavigationBuilder
{
    /**
     * @return array<string, list<array{key: string, label: string, icon: string, route: string, url: string, active: string, method: string}>>
     */
    public static function for(string $context): array
    {
        $visible = collect((array) config("navigation.{$context}", []))
            ->sortBy('order', SORT_NUMERIC)
            ->values()
            ->filter(fn (array $item): bool => Route::has((string) $item['route']))
            ->filter(fn (array $item): bool => $item['can'] === null || $item['can'] === '' || Gate::allows((string) $item['can']));

        $shape = fn (array $item): array => [
            'key' => (string) $item['key'],
            // Labels live in lang/fa/ui.php under nav.* (S04 3.2).
            'label' => __('ui.'.$item['label']),
            'icon' => (string) $item['icon'],
            'route' => (string) $item['route'],
            'url' => route((string) $item['route']),
            // Active-by-default: this route and everything under it.
            'active' => (string) ($item['active'] ?? $item['route'].'*'),
            'method' => (string) ($item['method'] ?? 'get'),
        ];

        return [
            'tab' => $visible->where('slot', 'tab')->map($shape)->values()->all(),
            'primary' => $visible->where('slot', 'primary')->map($shape)->values()->all(),
            'more' => $visible->where('slot', 'more')->map($shape)->values()->all(),
            'more-footer' => $visible->where('slot', 'more-footer')->map($shape)->values()->all(),
        ];
    }
}
