<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Requests;

final class CustomerStoreRequest extends CustomerFormRequest
{
    public function authorize(): bool
    {
        return true; // the registry gate owns customers.edit
    }

    /**
     * @return array<int, mixed>
     */
    protected function phoneRules(): array
    {
        return ['required', 'ir_mobile'];
    }
}
