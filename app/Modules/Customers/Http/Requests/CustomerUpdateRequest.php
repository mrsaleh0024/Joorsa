<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Requests;

/**
 * The edit form (S09 4.1/4.3): a role without customers.view_phone
 * never sees the phone fields, so nothing arrives — and anything
 * a doctored request carries is dropped by the base class. The
 * phone is therefore nullable here; only the edit+view_phone
 * combination can change it.
 */
final class CustomerUpdateRequest extends CustomerFormRequest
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
        return ['nullable', 'ir_mobile'];
    }

    protected function keepCityId(): ?int
    {
        return $this->route('customer')?->city_id;
    }
}
