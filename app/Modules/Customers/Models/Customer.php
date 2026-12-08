<?php

declare(strict_types=1);

namespace App\Modules\Customers\Models;

use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Province;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use App\Modules\Tenancy\Models\Membership;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A shop's customer (S09 3.1). Phone, its cross-shop identity hash
 * and the recipient phone are $hidden — they never reach
 * toArray()/JSON; views read them through the CustomerPresenter,
 * which masks without customers.view_phone. search_text holds
 * everything EXCEPT phone digits and address, rebuilt on every
 * write. "Delete" is archive (archived_at); the number stays
 * reserved through the (shop_id, phone) unique index.
 *
 * @property int $id
 * @property string $uid
 * @property int $shop_id
 * @property string $phone
 * @property string $phone_hash
 * @property string|null $name
 * @property string|null $recipient_phone
 * @property int|null $province_id
 * @property int|null $city_id
 * @property string|null $address
 * @property string|null $postal_code
 * @property string|null $instagram_id
 * @property string|null $telegram_id
 * @property string|null $bale_id
 * @property string|null $eitaa_id
 * @property array<int, string> $tags
 * @property string|null $note
 * @property string|null $source_label
 * @property string $contact_status
 * @property CarbonInterface|null $contact_status_changed_at
 * @property bool $marketing_consent
 * @property CarbonInterface|null $phone_suspect_at
 * @property string $search_text
 * @property CarbonInterface|null $archived_at
 * @property int|null $created_by_membership_id
 */
final class Customer extends Model
{
    use BelongsToShop, HasUid;

    /**
     * Phone fields never serialize — the presenter is the only
     * sanctioned reader (S09 4.3).
     */
    protected $hidden = [
        'phone',
        'phone_hash',
        'recipient_phone',
    ];

    protected $fillable = [
        'shop_id', 'phone', 'phone_hash', 'name', 'recipient_phone',
        'province_id', 'city_id', 'address', 'postal_code',
        'instagram_id', 'telegram_id', 'bale_id', 'eitaa_id',
        'tags', 'note', 'source_label', 'contact_status',
        'contact_status_changed_at', 'marketing_consent',
        'phone_verified_at', 'phone_suspect_at', 'search_text',
        'archived_at', 'created_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'province_id' => 'integer',
            'city_id' => 'integer',
            'tags' => 'array',
            'contact_status_changed_at' => 'datetime',
            'marketing_consent' => 'boolean',
            'phone_verified_at' => 'datetime',
            'phone_suspect_at' => 'datetime',
            'archived_at' => 'datetime',
            'created_by_membership_id' => 'integer',
        ];
    }

    /**
     * The default customer universe of every later module (S09
     * 4.6/14.4): archived customers leave lists, search, segments,
     * opportunities and new invoices.
     */
    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull($query->getModel()->qualifyColumn('archived_at'));
    }

    /**
     * @return BelongsTo<Province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * @return BelongsTo<Membership, $this>
     */
    public function createdByMembership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'created_by_membership_id');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isDoNotContact(): bool
    {
        return $this->contact_status === 'do_not_contact';
    }

    /**
     * Rebuild search_text (S09 4.1): name, tags, city and province
     * names, social ids, source — never the phone, never the
     * address. Called on every write path.
     */
    public function rebuildSearchText(): void
    {
        $city = $this->city_id !== null
            ? City::query()->whereKey($this->city_id)->value('name')
            : null;

        $province = $this->province_id !== null
            ? Province::query()->whereKey($this->province_id)->value('name')
            : null;

        $this->search_text = Normalizer::searchText(
            $this->name,
            ...array_merge(
                $this->tags ?? [],
                [$city, $province, $this->instagram_id, $this->telegram_id,
                    $this->bale_id, $this->eitaa_id, $this->source_label],
            ),
        );
    }
}
