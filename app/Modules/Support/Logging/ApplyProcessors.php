<?php

declare(strict_types=1);

namespace App\Modules\Support\Logging;

use Illuminate\Log\Logger;

/**
 * Log channel tap (S05 4.6): the single/daily file drivers do not
 * read the "processors" channel key, so the channel config taps
 * this class to push the PII scrubber and the request correlation
 * context onto every Monolog instance it is applied to.
 */
final class ApplyProcessors
{
    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(new RequestContext);
        $logger->pushProcessor(new PiiScrubber);
    }
}
