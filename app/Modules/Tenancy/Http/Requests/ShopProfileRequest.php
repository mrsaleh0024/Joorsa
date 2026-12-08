<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Support\Enums\SalesProfile;
use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use App\Modules\Tenancy\Support\SocialHandles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ShopProfileRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'sales_profile' => ['required', Rule::enum(SalesProfile::class)],
            'default_margin_percent' => ['nullable', 'integer', 'between:1,99'],
            'instagram_id' => ['nullable', 'string', 'max:100'],
            'telegram_id' => ['nullable', 'string', 'max:100'],
            'bale_id' => ['nullable', 'string', 'max:100'],
            'eitaa_id' => ['nullable', 'string', 'max:100'],
            '_version' => ['nullable', 'string'],
        ];
    }

    /**
     * Social handles are URLs, @ids or bare ids — normalize them to
     * the canonical id shape or fail with social_id.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $handles = new SocialHandles;

            foreach (['instagram', 'telegram', 'bale', 'eitaa'] as $network) {
                $value = trim((string) $this->input($network.'_id'));

                if ($value === '') {
                    continue;
                }

                if ($handles->normalize($network, $value) === null) {
                    $validator->errors()->add($network.'_id', __('validation.social_id'));
                }
            }
        });
    }

    /**
     * @return array{name: string, sales_profile: SalesProfile, default_margin_percent: int|null, instagram_id: ?string, telegram_id: ?string, bale_id: ?string, eitaa_id: ?string}
     */
    public function profileInput(): array
    {
        $handles = new SocialHandles;

        $data = $this->validated();

        return [
            'name' => (string) $data['name'],
            'sales_profile' => $data['sales_profile'],
            'default_margin_percent' => isset($data['default_margin_percent']) ? (int) $data['default_margin_percent'] : null,
            'instagram_id' => $handles->normalize('instagram', $data['instagram_id'] ?? null),
            'telegram_id' => $handles->normalize('telegram', $data['telegram_id'] ?? null),
            'bale_id' => $handles->normalize('bale', $data['bale_id'] ?? null),
            'eitaa_id' => $handles->normalize('eitaa', $data['eitaa_id'] ?? null),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'name' => 'clean',
            'default_margin_percent' => 'digits',
        ];
    }
}
