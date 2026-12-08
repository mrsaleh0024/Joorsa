<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Rules\StrongEnoughPassword;
use Illuminate\Foundation\Http\FormRequest;

final class PasswordChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The fresh password runs the full policy with the user's own
     * phone and name; the must-differ check lives in the controller
     * (it needs the stored hash).
     *
     * @return array<string, array<int, string|StrongEnoughPassword>>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'current_password' => ['required', 'string'],
            'password' => [
                'required', 'string', 'min:8',
                new StrongEnoughPassword($user?->phone ?? '', $user?->name ?? ''),
            ],
        ];
    }
}
