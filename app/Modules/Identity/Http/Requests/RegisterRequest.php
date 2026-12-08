<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Rules\StrongEnoughPassword;
use App\Modules\Support\Enums\SalesProfile;
use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class RegisterRequest extends FormRequest
{
    use NormalizesInput;

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'phone' => 'phone',
            'name' => 'clean',
            'shop_name' => 'clean',
            'margin_percent' => 'digits',
        ];
    }

    public function authorize(): bool
    {
        return true; // public form
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['required', 'ir_mobile', Rule::unique('users', 'phone')],
            'password' => [
                'required', 'string', 'min:8',
                new StrongEnoughPassword((string) $this->input('phone'), (string) $this->input('name')),
            ],
            'shop_name' => ['required', 'string', 'min:2', 'max:60'],
            'sales_profile' => ['required', Rule::enum(SalesProfile::class)],
            'margin_percent' => ['nullable', 'integer', 'between:1,99'],
        ];
    }

    /**
     * The duplicate phone carries the register-specific message
     * with its login/recovery hints (S07 4.1-5) — the existence
     * leak is deliberate and throttled.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.unique' => __('auth.register.phone_taken'),
        ];
    }

    /**
     * The honeypot (S07 4.1-6): a filled company field or a _ts
     * token outside the 3-second/2-hour window is a bot; the
     * answer is a generic 422 without any explanation, on _form so
     * nothing points at the trap.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (trim((string) $this->input('company')) !== '') {
                $validator->errors()->add('_form', __('auth.error'));
            }

            $issuedAt = $this->decryptTimestamp();

            if ($issuedAt === null) {
                $validator->errors()->add('_form', __('auth.error'));

                return;
            }

            $age = now()->getTimestamp() - $issuedAt;

            if ($age < (int) config('joorsa.auth.honeypot_min_seconds') || $age > 7200) {
                $validator->errors()->add('_form', __('auth.error'));
            }
        });
    }

    /**
     * The form issues _ts as an encrypted unix timestamp; anything
     * that fails to decrypt or parse is a forged form.
     */
    private function decryptTimestamp(): ?int
    {
        $cipher = (string) $this->input('_ts');

        if ($cipher === '') {
            return null;
        }

        try {
            $plain = Crypt::decryptString($cipher);

            return is_numeric($plain) ? (int) $plain : null;
        } catch (DecryptException) {
            return null;
        }
    }
}
