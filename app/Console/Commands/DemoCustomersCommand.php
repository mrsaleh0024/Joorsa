<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bulk demo customers (S09 4.5/13): `joorsa:demo-customers
 * --shop=<uid> --count=20000` fills a shop for the performance
 * runs — the spec's p95 budget (search ≤ 150ms, list ≤ 80ms on
 * twenty thousand rows). Local/testing only; refuses elsewhere.
 * Rows go in through chunked inserts (uids, hashes and search_text
 * computed exactly like the model would), NOT through the actions
 * — twenty thousand ledger events would drown the point.
 */
final class DemoCustomersCommand extends Command
{
    protected $signature = 'joorsa:demo-customers
        {--shop= : uid of the target shop}
        {--count=1000 : how many customers to create}';

    protected $description = 'Create bulk demo customers for performance runs (local only)';

    public function handle(): int
    {
        if (! app()->isLocal() && ! app()->environment('testing')) {
            $this->error('This command runs in local/testing environments only.');

            return self::FAILURE;
        }

        $uid = (string) $this->option('shop');

        $shop = Shop::query()->where('uid', $uid)->first();

        if ($shop === null) {
            $this->error('No shop with that uid.');

            return self::FAILURE;
        }

        $count = max(1, (int) $this->option('count'));

        $firstNames = ['نیلوفر', 'سارا', 'مریم', 'علی', 'رضا', 'فاطمه', 'مینا', 'کیان', 'پریسا', 'لیلا', 'مهدی', 'نرگس', 'آرش', 'شیرین', 'الهام'];
        $lastNames = ['مرادی', 'احمدی', 'کریمی', 'رضایی', 'محمدی', 'نادری', 'قاسمی', 'صادقی', 'اکبری', 'زمانی', 'شریفی', 'فرهادی'];
        $tags = [['VIP'], ['عمده'], ['خرید مجدد'], [], ['VIP', 'عمده']];

        $started = microtime(true);
        $progress = $this->output->createProgressBar($count);
        $progress->start();

        // No wrapping transaction: a random-phone collision aborts
        // a Postgres transaction wholesale, while a per-chunk
        // insert simply skips the colliding chunk.
        (static function () use ($shop, $count, $firstNames, $lastNames, $tags, $progress): void {
            $chunk = [];

            for ($index = 0; $index < $count; $index++) {
                $phone = '0912'.str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT);

                $name = random_int(0, 9) < 8
                    ? $firstNames[array_rand($firstNames)].' '.$lastNames[array_rand($lastNames)]
                    : null;

                $tagSet = $tags[array_rand($tags)];

                $chunk[] = [
                    'uid' => strtolower((string) Str::ulid()),
                    'shop_id' => $shop->id,
                    'phone' => $phone,
                    'phone_hash' => Phone::hash($phone),
                    'name' => $name,
                    'tags' => json_encode($tagSet, JSON_THROW_ON_ERROR),
                    'search_text' => Normalizer::searchText($name, ...$tagSet),
                    'contact_status' => 'allowed',
                    'marketing_consent' => random_int(0, 4) === 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($chunk) >= 500) {
                    try {
                        DB::table('customers')->insert($chunk);
                    } catch (UniqueConstraintViolationException) {
                        // A random phone collided — skip the chunk.
                    }

                    $chunk = [];
                }

                if ($index % 500 === 0) {
                    $progress->advance(min(500, $count - $index));
                }
            }

            if ($chunk !== []) {
                try {
                    DB::table('customers')->insert($chunk);
                } catch (UniqueConstraintViolationException) {
                    // skip the colliding tail
                }
            }

            $progress->finish();
        })();

        $this->newLine();
        $this->info(sprintf('Done in %.1fs.', microtime(true) - $started));

        return self::SUCCESS;
    }
}
