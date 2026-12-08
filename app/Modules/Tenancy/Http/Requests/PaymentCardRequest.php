<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use Illuminate\Foundation\Http\FormRequest;

final class PaymentCardRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return true; // the registry gate owns shop.settings
    }

    /**
     * Luhn and the five-card limit live in the action; here only
     * the shapes.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'card_number' => ['required', 'string', 'max:25'],
            'holder_name' => ['required', 'string', 'min:2', 'max:60'],
            'bank_name' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'card_number' => 'digits',
            'holder_name' => 'clean',
        ];
    }
}
