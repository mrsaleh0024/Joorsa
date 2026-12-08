<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Requests;

use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Geo\Rules\ActiveProvince;
use App\Modules\Geo\Rules\CityInProvince;
use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;
use App\Modules\Support\Social\SocialHandle;
use App\Modules\Support\Social\SocialNetwork;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * The shared customer form rules (S09 4.1). Two behaviors the
 * subclasses own: the phone requirement (create vs update) and the
 * mask — a role without customers.view_phone never sees or sends
 * phone fields, and the server DROPS them here even if a doctored
 * request carries them.
 */
abstract class CustomerFormRequest extends FormRequest
{
    use NormalizesInput;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $this->canSeePhone = Gate::allows('customers.view_phone');

        return [
            'phone' => $this->phoneRules(),
            'name' => ['nullable', 'string', 'min:2', 'max:80'],
            'recipient_phone' => ['nullable', 'ir_mobile'],
            'province_id' => ['nullable', 'integer', new ActiveProvince],
            'city_id' => ['nullable', 'integer', new CityInProvince((int) $this->input('province_id'), $this->keepCityId())],
            'address' => ['nullable', 'string', 'max:500'],
            'postal_code' => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'instagram_id' => ['nullable', 'string', 'max:100'],
            'telegram_id' => ['nullable', 'string', 'max:100'],
            'bale_id' => ['nullable', 'string', 'max:100'],
            'eitaa_id' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'array', 'max:'.config('joorsa.customers.tags_max')],
            'tags.*' => ['string'],
            'note' => ['nullable', 'string', 'max:1000'],
            'source_label' => ['nullable', 'string', 'max:60'],
            'marketing_consent' => ['nullable', 'boolean'],
            '_version' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'phone' => 'phone',
            'recipient_phone' => 'phone',
            'name' => 'clean',
            'note' => 'text',
            'source_label' => 'clean',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->canSeePhone = Gate::allows('customers.view_phone');

        // The recipient may not mirror the customer's own number —
        // the stored one on edits, the input one on create.
        $validator->after(function (Validator $validator): void {
            $recipient = $this->input('recipient_phone');

            if ($recipient === null || $recipient === '') {
                return;
            }

            $phone = $this->input('phone') ?? $this->route('customer')?->phone;

            if ($phone !== null && $phone === $recipient) {
                $validator->errors()->add('recipient_phone', __('validation.recipient_same'));
            }
        });

        // Social handles: any accepted shape, one message.
        $validator->after(function (Validator $validator): void {
            $handles = new SocialHandle;

            foreach (SocialNetwork::cases() as $network) {
                $value = trim((string) $this->input($network->value.'_id'));

                if ($value === '') {
                    continue;
                }

                if ($handles->normalize($network, $value) === null) {
                    $validator->errors()->add($network->value.'_id', __('validation.social_id'));
                }
            }
        });

        // Geo: both or neither — the province and city rules
        // themselves live in the rules() array.
        $validator->after(function (Validator $validator): void {
            $provinceId = $this->input('province_id');
            $cityId = $this->input('city_id');

            if (($cityId !== null && $cityId !== '') && ($provinceId === null || $provinceId === '')) {
                $validator->errors()->add('city_id', __('validation.geo_pair'));
            }
        });

        // Tags: canonical shape, no commas, sane length, deduped.
        // Only when the request actually carries them — an absent
        // tags field never touches the stored ones.
        $validator->after(function (Validator $validator): void {
            if (! $this->has('tags')) {
                return;
            }

            $tags = (array) $this->input('tags', []);

            if (count($tags) > (int) config('joorsa.customers.tags_max')) {
                $validator->errors()->add('tags', __('validation.tags_max'));

                return;
            }

            $seen = [];

            foreach ($tags as $tag) {
                $clean = Normalizer::normalizeText((string) $tag);

                if ($clean === '') {
                    continue;
                }

                if (mb_strlen($clean) > (int) config('joorsa.customers.tag_length')) {
                    $validator->errors()->add('tags', __('validation.tag_length'));

                    return;
                }

                if (str_contains($tag, ',')) {
                    $validator->errors()->add('tags', __('validation.tag_chars'));

                    return;
                }

                $seen[$clean] = true; // VIP and "vip " collapse to one
            }

            $this->normalizedTags = array_keys($seen);
        });
    }

    /**
     * The validated fields as CustomerData input — phone fields only
     * for roles that may see them; a masked role sends nothing the
     * server would apply.
     */
    public function customerData(): CustomerData
    {
        // A masked role cannot even send phone fields: drop them
        // before validation, whatever the request carried.
        if (! $this->canSeePhone) {
            $this->merge(['phone' => null, 'recipient_phone' => null]);
        }

        $data = $this->validated();
        $fields = [];

        if ($this->canSeePhone) {
            foreach (['phone', 'recipient_phone'] as $field) {
                if (array_key_exists($field, $data)) {
                    $fields[$field] = $data[$field];
                }
            }
        }

        foreach ([
            'name', 'province_id', 'city_id', 'address', 'postal_code',
            'note', 'source_label', 'marketing_consent',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[$field] = $data[$field];
            }
        }

        $handles = new SocialHandle;

        foreach (SocialNetwork::cases() as $network) {
            $key = $network->value.'_id';

            if (array_key_exists($key, $data)) {
                $fields[$key] = $handles->normalize($network, $data[$key]);
            }
        }

        if ($this->has('tags')) {
            $fields['tags'] = $this->normalizedTags ?? [];
        }

        return CustomerData::fromArray($fields);
    }

    /**
     * @return array<int, mixed>
     */
    abstract protected function phoneRules(): array;

    protected bool $canSeePhone = false;

    /** @var array<int, string>|null */
    protected ?array $normalizedTags = null;

    /**
     * The edit form keeps its saved city even if the reference data
     * deactivated it since (S06 4.5).
     */
    protected function keepCityId(): ?int
    {
        return null;
    }
}
