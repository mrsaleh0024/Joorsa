<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The /join/{token} form (S08 4.9): one password field — new users
 * pick a fresh one under the full S07 policy; existing users
 * authenticate and the policy is checked by the action's hash
 * comparison instead (a strict rule here would leak which one is
 * the case).
 */
final class JoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public form
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }
}
