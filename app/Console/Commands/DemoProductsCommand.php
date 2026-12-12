<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Console\Command;

/**
 * Bulk demo products (S10 section 13): joorsa:demo-products
 * --shop=<uid> --count=5000 fills a shop for the performance
 * runs (suggest p95 ≤ 30ms, list ≤ 80ms on five thousand rows).
 * Local/testing only. The rows go in through the REAL
 * CreateProduct action — every price-history row, every event —
 * because a perf dataset must behave like production data; on a
 * big count that's slow by design, so the command prints timing.
 */
final class DemoProductsCommand extends Command
{
    protected $signature = 'joorsa:demo-products
        {--shop= : uid of the target shop}
        {--count=100 : how many products to create}';

    protected $description = 'Create bulk demo products for performance runs (local only)';

    public function handle(): int
    {
        if (! app()->isLocal() && ! app()->environment('testing')) {
            $this->error('This command runs in local/testing environments only.');

            return self::FAILURE;
        }

        $shop = Shop::query()->where('uid', (string) $this->option('shop'))->first();

        if ($shop === null) {
            $this->error('No shop with that uid.');

            return self::FAILURE;
        }

        $count = max(1, (int) $this->option('count'));

        // The console has no ambient shop — the owner lookup runs
        // in a bypass.
        $owner = app(ShopContext::class)->bypass(
            'demo products: owner lookup',
            static fn () => Membership::query()
                ->where('shop_id', $shop->id)
                ->where('role', 'owner')
                ->firstOrFail(),
        );
        $actor = Actor::membership($owner->id, '');

        $create = app(CreateProduct::class);

        $categories = ['لب', 'پوست', 'مو', 'ابزار', 'بهداشت', 'عطر'];

        $started = microtime(true);
        $progress = $this->output->createProgressBar($count);
        $progress->start();

        app(ShopContext::class)->run(
            $shop->id,
            static function () use ($create, $shop, $actor, $count, $categories, $progress): void {
                for ($index = 0; $index < $count; $index++) {
                    $create(
                        $shop->id,
                        [
                            'name' => 'محصول نمونه شماره '.($index + 1),
                            'price' => random_int(10_000, 5_000_000),
                            'category' => $categories[$index % count($categories)],
                        ],
                        ProductSource::Manual,
                        $actor,
                    );

                    if ($index % 100 === 0) {
                        $progress->advance(min(100, $count - $index));
                    }
                }
            },
        );

        $progress->finish();
        $this->newLine();
        $this->info(sprintf('Done %d products in %.1fs.', $count, microtime(true) - $started));

        return self::SUCCESS;
    }
}
