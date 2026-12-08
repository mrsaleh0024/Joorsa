<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PaymentNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the registry gate owns shop.settings
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'payment_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
