<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use App\Modules\Tenancy\DTOs\ContactPolicySettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class ContactPolicyRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return true; // the registry gate owns shop.settings
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'daily_cap' => ['required', 'integer', 'between:1,200'],
            'min_gap_days' => ['required', 'integer', 'between:0,90'],
            'hours_start' => ['required', 'integer', 'between:0,23'],
            'hours_end' => ['required', 'integer', 'between:1,24'],
        ];
    }

    /**
     * Overnight windows are not supported (S08 3.1).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $start = (int) $this->input('hours_start');
            $end = (int) $this->input('hours_end');

            if ($start >= $end) {
                $validator->errors()->add('hours_start', __('validation.contact_hours'));
            }
        });
    }

    public function policyInput(): ContactPolicySettings
    {
        $data = $this->validated();

        return new ContactPolicySettings(
            dailyCap: (int) $data['daily_cap'],
            minGapDays: (int) $data['min_gap_days'],
            hoursStart: (int) $data['hours_start'],
            hoursEnd: (int) $data['hours_end'],
        );
    }

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'daily_cap' => 'digits',
            'min_gap_days' => 'digits',
            'hours_start' => 'digits',
            'hours_end' => 'digits',
        ];
    }
}
