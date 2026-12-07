<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Models\AuditLog;
use App\Modules\Support\Models\DomainEvent;
use App\Modules\Support\Money\Money;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Support\Services\EventRecorder;
use App\Modules\Support\Tenancy\ShopContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Manual inspection of the S05 infrastructure — local/testing
 * only, console output only, nothing persists: the sample event and
 * audit entry are written inside a transaction that is rolled back
 * (S05 section 13).
 */
final class DemoSupportCommand extends Command
{
    protected $signature = 'joorsa:demo-support';

    protected $description = 'Show the S05 helpers and a sample event/audit entry (local only, no persistence)';

    public function handle(ShopContext $context, EventRecorder $recorder, AuditLogger $audit): int
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            $this->error('This command only runs in local and testing environments.');

            return self::FAILURE;
        }

        $now = CarbonImmutable::now();

        $this->components->twoColumnDetail('Phone', implode(' | ', [
            Phone::normalize('۰۹۱۲۳۴۵۶۷۸۹') ?? '—',
            Phone::normalize('+98 912 345 6789') ?? '—',
            Phone::mask('09123456789'),
        ]));

        $this->components->twoColumnDetail('Text', Normalizer::normalizeText('  كتاب‌هاي  مَن  ۱۲۳  '));
        $this->components->twoColumnDetail('fa_number', Normalizer::faNumber('1,234.5'));

        $this->components->twoColumnDetail('Money', implode(' | ', [
            Money::format(120000),
            Money::compact(8400000),
            Money::compact(1200000000),
        ]));

        $this->components->twoColumnDetail('Jalali', implode(' | ', [
            jdate($now),
            jdatetime($now),
            jrelative($now->subHours(2)),
        ]));

        $eventId = null;

        // A sample event and audit entry on a temporary shop — the
        // transaction is rolled back, so nothing survives.
        $context->run(999, function () use ($recorder, $audit, $now, &$eventId): void {
            DB::beginTransaction();

            $event = $recorder->record(
                EventType::InvoiceShared,
                null,
                ['invoice_id' => 1, 'total' => 120000],
                Actor::membership(7, 'نمونه'),
                999,
                $now,
            );

            $entry = $audit->log(
                AuditAction::AuthLogin,
                Actor::membership(7, 'نمونه'),
                999,
            );

            $eventId = $event->id;

            $this->components->twoColumnDetail('Event', sprintf(
                '%s (payload: %s)',
                $event->type,
                json_encode($event->payload, JSON_UNESCAPED_UNICODE),
            ));

            $this->components->twoColumnDetail('Audit', sprintf('%s by membership #%d', $entry->action, (int) $entry->actor_id));

            DB::rollBack();
        });

        $persisted = DomainEvent::query()->whereKey($eventId ?? 0)->exists()
            || AuditLog::query()->where('action', 'auth.login')->where('actor_id', 7)->exists();

        $this->components->twoColumnDetail('Rolled back', $persisted ? 'no (unexpected!)' : 'yes — nothing persisted');

        return $persisted ? self::FAILURE : self::SUCCESS;
    }
}
