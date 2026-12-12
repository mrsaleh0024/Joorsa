<?php

declare(strict_types=1);

namespace App\Modules\Support\Rules;

use App\Modules\Support\Tenancy\ShopContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Uniqueness inside the current shop (S05 4.1.7):
 *
 *     new UniqueInShop('customers', 'phone')
 *     new UniqueInShop('customers', 'phone', ignoreId: $customer->id)
 *
 * Uniqueness is always scoped to the shop of the request; inside an
 * explicit bypass the check covers all shops (Admin platform-wide
 * lookups).
 */
final class UniqueInShop implements ValidationRule
{
    public function __construct(
        private readonly string $table,
        private readonly string $column,
        private readonly ?int $ignoreId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return; // required/nullable rules own emptiness
        }

        $context = app(ShopContext::class);

        $query = DB::table($this->table)->where($this->column, $value);

        if ($context->isBypassed()) {
            // Admin/system: uniqueness across the whole platform.
        } else {
            $query->where('shop_id', $context->require());
        }

        if ($this->ignoreId !== null) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if (! $query->exists()) {
            return;
        }

        $fail(__('validation.unique', ['attribute' => $this->label($attribute)]));
    }

    /**
     * Prefer the human field label from lang/fa attributes.
     */
    private function label(string $attribute): string
    {
        $key = "validation.attributes.{$attribute}";

        $label = __($key);

        return is_string($label) && $label !== $key ? $label : $attribute;
    }
}
