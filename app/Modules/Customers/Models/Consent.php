<?php

declare(strict_types=1);

namespace App\Modules\Customers\Models;

use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A consent ledger row (S09 3.2): append-only. No updated_at, no
 * edits, no deletes — the last row per (customer_id, kind) decides
 * and Customer.marketing_consent is synced in the same transaction.
 */
final class Consent extends Model
{
    use BelongsToShop;

    public const UPDATED_AT = null;

    /** The ledger has no created_at either — recorded_at IS the moment. */
    public const CREATED_AT = null;

    protected $fillable = [
        'shop_id', 'customer_id', 'kind', 'granted', 'source',
        'invoice_id', 'recorded_by_membership_id', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'customer_id' => 'integer',
            'granted' => 'boolean',
            'invoice_id' => 'integer',
            'recorded_by_membership_id' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Membership, $this>
     */
    public function recordedByMembership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'recorded_by_membership_id');
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new LogicException('Consent rows are append-only (S09 3.2).');
        });

        self::deleting(static function (): never {
            throw new LogicException('Consent rows are append-only (S09 3.2).');
        });
    }
}
