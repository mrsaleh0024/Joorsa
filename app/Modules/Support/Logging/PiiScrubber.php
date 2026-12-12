<?php

declare(strict_types=1);

namespace App\Modules\Support\Logging;

use App\Modules\Support\Persian\Normalizer;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * PII scrubber on every log channel (S05 4.6): Iranian mobile
 * numbers (any accepted shape, Persian digits included) become
 *
 * 09**•••****, e-mails become ***@***, runs of 13–19 digits become
 * [card] (bind values inside QueryException messages included),
 * and forbidden context keys are redacted outright — because the
 * raw value may be a PII string of any shape.
 */
final class PiiScrubber implements ProcessorInterface
{
    /** Keys whose values never reach the logs, case-insensitive. */
    private const REDACTED_KEYS = [
        'phone', 'mobile', 'address', 'postal_code', 'name', 'password',
        'token', 'api_key', 'card_number', 'national_id', 'email',
        'authorization', 'cookie',
    ];

    /**
     * Iranian mobile in any accepted shape: 09…, +98…, 0098…, 98…
     * with Persian/Arabic digits and separators.
     */
    private const MOBILE_PATTERN = '/(?:0098|\+?98|0)[\s\-().]?9(?:[\s\-().]?\d){9}/';

    private const EMAIL_PATTERN = '/[^\s@]+@[^\s@]+\.[^\s@]+/';

    private const CARD_PATTERN = '/\b\d{13,19}\b/';

    private const MOBILE_MASK = '09**•••****';

    public function __invoke(LogRecord $record): LogRecord
    {
        $context = $this->scrubContext($record->context);

        $message = $this->scrubText($record->message);

        if ($message === $record->message && $context === $record->context) {
            return $record;
        }

        return $record->with(message: $message, context: $context);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function scrubContext(array $context): array
    {
        foreach ($context as $key => $value) {
            if ($this->isRedactedKey((string) $key)) {
                $context[$key] = '[redacted]';

                continue;
            }

            if (is_string($value)) {
                $context[$key] = $this->scrubText($value);

                continue;
            }

            if (is_array($value)) {
                $context[$key] = $this->scrubContext($value);
            }
        }

        return $context;
    }

    /**
     * Mask the message text itself and every string inside it.
     */
    private function scrubText(string $text): string
    {
        if ($text === '') {
            return $text;
        }

        // Normalize digits first so Persian/Arabic shapes match the
        // patterns; the scrubbed text keeps Latin digits only in the
        // masked literals we insert.
        $latin = Normalizer::digitsToLatin($text);

        $scrubbed = (string) preg_replace(self::EMAIL_PATTERN, '***@***', $latin);

        // Mobiles before cards: a mobile is never a card, but a
        // 13+ digit run could swallow a masked mobile otherwise.
        $scrubbed = (string) preg_replace_callback(
            self::MOBILE_PATTERN,
            static fn (array $m): string => PiiScrubber::MOBILE_MASK,
            $scrubbed,
        );

        return (string) preg_replace(self::CARD_PATTERN, '[card]', $scrubbed);
    }

    private function isRedactedKey(string $key): bool
    {
        return in_array(mb_strtolower($key), self::REDACTED_KEYS, true);
    }
}
