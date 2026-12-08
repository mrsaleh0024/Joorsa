<?php

declare(strict_types=1);

namespace App\Modules\Geo\Http\Requests;

use App\Modules\Geo\Rules\ActiveProvince;
use Illuminate\Foundation\Http\FormRequest;

/**
 * GET /geo/cities query (S06 4.4): province_id is required and must
 * be an active province; q is an optional ≤40-character search.
 */
final class GeoCityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public reference data, no PII
    }

    /**
     * @return array<string, array<int, string|ActiveProvince>>
     */
    public function rules(): array
    {
        return [
            'province_id' => ['required', 'integer', 'min:1', new ActiveProvince],
            'q' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * Show the province error under the province field the client
     * depends on, not under a bare parameter name.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'province_id' => __('geo.province.label'),
            'q' => __('geo.city.label'),
        ];
    }
}
