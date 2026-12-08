<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use App\Modules\Tenancy\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class InviteMemberRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return true; // the action applies the 4.3 guards
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'invited_name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['required', 'ir_mobile'],
            'role' => ['required', Rule::in(['manager', 'sales', 'packer', 'viewer', 'custom'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_map(static fn (Permission $p): string => $p->value, Permission::cases()))],
        ];
    }

    /**
     * custom needs at least one permission; the server completes
     * dependencies (4.2) on top.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('role') === 'custom'
                && ($this->input('permissions') === null || $this->input('permissions') === [])) {
                $validator->errors()->add('permissions', __('validation.permissions_required'));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'phone' => 'phone',
            'invited_name' => 'clean',
        ];
    }
}
