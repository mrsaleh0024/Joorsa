<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    use NormalizesInput;

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'phone' => 'phone',
        ];
    }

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
            // The phone normalizes to 09xxxxxxxxx first, so the
            // limiter key and the lookup see the canonical shape
            // whichever digit script the user typed (S07 4.2).
            'phone' => ['required', 'ir_mobile'],
            // The password is NEVER trimmed or normalized.
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
