<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\Permission;

/**
 * Permission dependencies (S08 4.2): the server completes missing
 * prerequisites at assignment time, and the invite UI pre-checks
 * them automatically.
 */
final class PermissionDependencies
{
    /**
     * @var array<string, array<int, string>>
     */
    private const MAP = [
        Permission::InvoicesCreate->value => [Permission::InvoicesView->value],
        Permission::InvoicesSend->value => [Permission::InvoicesView->value],
        Permission::InvoicesCancel->value => [Permission::InvoicesView->value],
        Permission::PaymentsConfirm->value => [Permission::InvoicesView->value],
        Permission::OrdersShip->value => [Permission::InvoicesView->value],
        Permission::CustomersEdit->value => [Permission::CustomersView->value],
        Permission::CustomersViewPhone->value => [Permission::CustomersView->value],
        Permission::CustomersImport->value => [Permission::CustomersView->value],
        Permission::CustomersExport->value => [Permission::CustomersView->value],
        Permission::OpportunitiesHandle->value => [Permission::OpportunitiesView->value],
        Permission::OutreachUse->value => [Permission::CustomersViewPhone->value],
    ];

    /**
     * Complete a permission selection with every dependency,
     * transitively — the server's single source of truth.
     *
     * @param  array<int, string>  $keys
     * @return array<int, string>
     */
    public static function complete(array $keys): array
    {
        $resolved = [];

        $stack = array_values(array_unique($keys));

        while ($stack !== []) {
            $key = array_shift($stack);

            if (in_array($key, $resolved, true)) {
                continue;
            }

            $resolved[] = $key;

            foreach (self::MAP[$key] ?? [] as $dependency) {
                if (! in_array($dependency, $resolved, true)) {
                    $stack[] = $dependency;
                }
            }
        }

        return array_values(array_unique($resolved));
    }

    /**
     * The fixed dependency edges, for the UI's auto-tick logic.
     *
     * @return array<string, array<int, string>>
     */
    public static function map(): array
    {
        return self::MAP;
    }
}
