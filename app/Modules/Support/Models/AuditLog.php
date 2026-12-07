<?php

declare(strict_types=1);

namespace App\Modules\Support\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One row in the append-only audit ledger (S05 3.3/4.3) — always
 * written through AuditLogger, never updated; deletion belongs to
 * the S19 purge job.
 *
 * @property int $id
 * @property int|null $shop_id
 * @property string $actor_type
 * @property int|null $actor_id
 * @property string|null $actor_label
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $reason
 * @property string|null $ip_hash
 * @property array<string, mixed> $meta
 * @property CarbonInterface $created_at
 */
final class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'shop_id',
        'actor_type',
        'actor_id',
        'actor_label',
        'action',
        'subject_type',
        'subject_id',
        'reason',
        'ip_hash',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'actor_id' => 'integer',
            'subject_id' => 'integer',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The ledger is append-only: model-level UPDATE is refused even
     * before the database trigger gets a chance.
     */
    protected static function booting(): void
    {
        self::updating(static function (): never {
            throw new LogicException('audit_logs is append-only.');
        });
    }
}
