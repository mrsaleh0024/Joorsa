<?php

declare(strict_types=1);

namespace App\Modules\Support\Logging;

use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Correlation context on every log line (S05 4.6.3): request_id
 * (ULID), shop_id (from ShopContext), user_id and route. No PII —
 * the raw IP never appears, only the audit ledger keeps its hash.
 */
final class RequestContext implements ProcessorInterface
{
    private static ?string $requestId = null;

    public function __invoke(LogRecord $record): LogRecord
    {
        $extra = $record->extra;

        $extra['request_id'] = self::requestId();

        $shopId = app(ShopContext::class)->id();
        $extra['shop_id'] = $shopId;

        $extra['user_id'] = $this->userId();
        $extra['route'] = $this->route();

        return $record->with(extra: $extra);
    }

    /**
     * One ULID per process: under PHP-FPM every request is a fresh
     * process, so all lines of one request share the id; queue
     * workers get a new id per job through the scoped reset.
     */
    private static function requestId(): string
    {
        return self::$requestId ??= (string) Str::ulid();
    }

    private function userId(): ?int
    {
        $id = app()->bound('auth') ? app('auth')->id() : null;

        return is_numeric($id) ? (int) $id : null;
    }

    private function route(): ?string
    {
        $request = $this->request();

        if ($request === null) {
            return null; // queue workers and console commands
        }

        return $request->route()?->getName()
            ?? $request->route()?->getDomain().$request->getPathInfo();
    }

    private function request(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        try {
            return app('request');
        } catch (\Throwable) {
            return null;
        }
    }
}
