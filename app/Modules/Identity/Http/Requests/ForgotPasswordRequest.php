<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use Illuminate\Foundation\Http\FormRequest;

final class ForgotPasswordRequest extends FormRequest
{
    use NormalizesInput;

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
            'phone' => ['required', 'ir_mobile'],
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'phone' => 'phone',
            // Uppercase the recovery code; the normalizer also strips
            // separators and unambiguous-letters on the action side.
        ];
    }
}
