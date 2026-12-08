<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\ProductUnit;
use App\Modules\Support\Http\Requests\Concerns\NormalizesInput;
use App\Modules\Support\Money\Money;
use App\Modules\Support\Persian\Normalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The product form (S10 4.1): name (2–120, clean), price as money
 * (Persian digits and ٬ accepted, 1 … 999,999,999,999), one of
 * five units, optional category ≤ 40.
 */
final class ProductRequest extends FormRequest
{
    use NormalizesInput;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'price' => ['required', 'integer', 'min:1', 'max:'.Money::MAX],
            'unit' => ['required', Rule::enum(ProductUnit::class)],
            'category' => ['nullable', 'string', 'max:40'],
            '_version' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function normalizes(): array
    {
        return [
            'name' => 'clean',
            'category' => 'clean',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        // The price rides the money pipeline: Persian digits and
        // thousands separators become the plain integer.
        $this->merge([
            'price' => Money::parse($this->input('price')),
        ]);

        $validator->after(function (Validator $validator): void {
            $category = (string) $this->input('category', '');

            if ($category !== '' && mb_strlen(Normalizer::normalizeText($category)) > 40) {
                $validator->errors()->add('category', __('validation.category_length'));
            }
        });
    }

    public function authorize(): bool
    {
        return true; // the registry gate owns catalog.manage
    }

    /**
     * @return array{name: string, price: int, unit: ProductUnit, category: ?string}
     */
    public function productData(): array
    {
        $data = $this->validated();

        return [
            'name' => (string) $data['name'],
            'price' => (int) $data['price'],
            'unit' => ProductUnit::from($data['unit']),
            'category' => isset($data['category']) && $data['category'] !== '' ? (string) $data['category'] : null,
        ];
    }
}
