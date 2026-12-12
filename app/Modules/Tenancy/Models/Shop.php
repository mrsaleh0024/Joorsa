<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Modules\Support\Enums\SalesProfile;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use App\Modules\Tenancy\Casts\ContactPolicyCast;
use App\Modules\Tenancy\DTOs\ContactPolicySettings;
use App\Modules\Tenancy\Enums\ShopStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The tenant itself (S08 3.1). The shop is global — it carries no
 * shop_id and never passes through the shop scope; its children
 * (memberships, invitations, cards, …) are the scoped rows.
 *
 * @property int $id
 * @property string $uid
 * @property string $name
 * @property ShopStatus $status
 * @property string|null $blocked_reason
 * @property CarbonInterface|null $blocked_at
 * @property CarbonInterface|null $archived_at
 * @property CarbonInterface|null $verified_at
 * @property string $referral_code
 * @property SalesProfile $sales_profile
 * @property int|null $default_margin_percent
 * @property string|null $logo_path
 * @property CarbonInterface|null $logo_updated_at
 * @property string|null $instagram_id
 * @property string|null $telegram_id
 * @property string|null $bale_id
 * @property string|null $eitaa_id
 * @property string|null $payment_note
 * @property ContactPolicySettings $contact_policy
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
final class Shop extends Model
{
    use HasUid;

    protected $fillable = [
        'name', 'status', 'blocked_reason', 'blocked_at', 'archived_at',
        'verified_at', 'referral_code', 'sales_profile',
        'default_margin_percent', 'logo_path', 'logo_updated_at',
        'instagram_id', 'telegram_id', 'bale_id', 'eitaa_id',
        'payment_note', 'contact_policy',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShopStatus::class,
            'blocked_at' => 'datetime',
            'archived_at' => 'datetime',
            'verified_at' => 'datetime',
            'sales_profile' => SalesProfile::class,
            'logo_updated_at' => 'datetime',
            'contact_policy' => ContactPolicyCast::class,
        ];
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * @return HasMany<ShopPaymentCard, $this>
     */
    public function paymentCards(): HasMany
    {
        return $this->hasMany(ShopPaymentCard::class)->orderBy('sort_order');
    }

    public function contactPolicy(): ContactPolicySettings
    {
        return $this->contact_policy ?? ContactPolicySettings::defaults();
    }

    /**
     * The public logo URL (S08 4.5): versioned by logo_updated_at
     * so a new logo busts every cache.
     */
    public function logoUrl(): ?string
    {
        if ($this->logo_path === null) {
            return null;
        }

        $stamp = $this->logo_updated_at ?? $this->updated_at;
        $version = $stamp->getTimestamp();

        return route('public.shop.logo', ['shop' => $this->uid]).'?v='.$version;
    }

    /**
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        $links = [];

        if ($this->instagram_id !== null) {
            $links['instagram'] = 'https://instagram.com/'.$this->instagram_id;
        }

        if ($this->telegram_id !== null) {
            $links['telegram'] = 'https://t.me/'.$this->telegram_id;
        }

        if ($this->bale_id !== null) {
            $links['bale'] = 'https://ble.ir/'.$this->bale_id;
        }

        if ($this->eitaa_id !== null) {
            $links['eitaa'] = 'https://eitaa.com/'.$this->eitaa_id;
        }

        return $links;
    }
}
