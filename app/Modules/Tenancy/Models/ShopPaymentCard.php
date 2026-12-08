<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;

/**
 * A payment card (S08 3.4): 16 digits, Luhn-valid, unique per
 * shop, at most five. Card numbers never reach logs or audit meta.
 *
 * @property int $id
 * @property string $uid
 * @property int $shop_id
 * @property string $card_number
 * @property string $holder_name
 * @property string|null $bank_name
 * @property int $sort_order
 */
final class ShopPaymentCard extends Model
{
    use BelongsToShop, HasUid;

    protected $fillable = [
        'shop_id', 'card_number', 'holder_name', 'bank_name', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Groups of four for display: 6037-9975-1234-5678.
     */
    public function formattedNumber(): string
    {
        return implode('-', str_split($this->card_number, 4));
    }

    /**
     * Persian digits for display.
     */
    public function persianNumber(): string
    {
        return Normalizer::faNumber($this->formattedNumber());
    }
}
