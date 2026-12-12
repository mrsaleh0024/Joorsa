<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class MemberUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller runs the MembershipPolicy guards
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['manager', 'sales', 'packer', 'viewer', 'custom'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_map(static fn (Permission $p): string => $p->value, Permission::cases()))],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('role') === 'custom'
                && ($this->input('permissions') === null || $this->input('permissions') === [])) {
                $validator->errors()->add('permissions', __('validation.permissions_required'));
            }
        });
    }
}
