<?php

declare(strict_types=1);

namespace App\Modules\Support\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One row in the append-only domain event ledger (S05 3.2/4.2).
 * Never updated — the database trigger and this model both refuse;
 * deletion belongs to the S19 purge job only.
 *
 * @property int $id
 * @property int|null $shop_id
 * @property string $type
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string $actor_type
 * @property int|null $actor_id
 * @property array<string, mixed> $payload
 * @property CarbonInterface $occurred_at
 * @property CarbonInterface $recorded_at
 */
final class DomainEvent extends Model
{
    public const UPDATED_AT = null;

    public const CREATED_AT = null;

    protected $fillable = [
        'shop_id',
        'type',
        'subject_type',
        'subject_id',
        'actor_type',
        'actor_id',
        'payload',
        'occurred_at',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'subject_id' => 'integer',
            'actor_id' => 'integer',
            'payload' => 'array',
            'occurred_at' => 'datetime',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * The ledger is append-only: model-level UPDATE is refused even
     * before the database trigger gets a chance.
     */
    protected static function booting(): void
    {
        self::updating(static function (): never {
            throw new LogicException('domain_events is append-only.');
        });
    }
}
