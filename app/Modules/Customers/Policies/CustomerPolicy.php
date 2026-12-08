<?php

declare(strict_types=1);

namespace App\Modules\Customers\Policies;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Policies\ShopOwnedPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Customer policy (S09 section 5): every model ability needs the
 * registry permission AND current-shop ownership — another shop's
 * uid answers 404 (denyAsNotFound), never a 403 that confirms it
 * exists. The permission half rides the registry gate for
 * view/update/archive.
 */
final class CustomerPolicy extends ShopOwnedPolicy
{
    public function view(mixed $user, Customer $customer): Response
    {
        return $this->guard($customer, 'customers.view');
    }

    public function update(mixed $user, Customer $customer): Response
    {
        return $this->guard($customer, 'customers.edit');
    }

    public function archive(mixed $user, Customer $customer): Response
    {
        return $this->guard($customer, 'customers.edit');
    }

    private function guard(Customer $customer, string $permission): Response
    {
        if (! $this->owns($customer)) {
            return Response::denyAsNotFound(); // another shop's uid: 404
        }

        return Gate::allows($permission)
            ? Response::allow()
            : Response::deny();
    }
}
