<?php

declare(strict_types=1);

/**
 * S10 performance run (section 10/11): on a bulk-populated shop,
 * the p95 of the invoice suggestions (≤ 30ms) and the catalog list
 * (≤ 80ms) on 5,000 products, plus the EXPLAIN check that the
 * GIN/compound indexes do the work. Usage: php scripts/perf-s10.php
 * [shop_uid].
 */

use App\Modules\Catalog\Queries\ProductListQuery;
use App\Modules\Catalog\Queries\ProductSuggestQuery;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Default: the shop with the most products (the bulk one).
$uid = $argv[1] ?? null;

$shop = $uid !== null
    ? Shop::query()->where('uid', $uid)->first()
    : Shop::query()
        ->join('products', 'products.shop_id', '=', 'shops.id')
        ->groupBy('shops.id')
        ->orderByDesc(DB::raw('count(*)'))
        ->select('shops.*')
        ->first();

if ($shop === null) {
    fwrite(STDERR, "no shop\n");
    exit(1);
}

echo 'shop: ', $shop->name, ' — ', DB::table('products')->where('shop_id', $shop->id)->count(), " products\n";

app(ShopContext::class)->set($shop->id);

$percentile = static function (array $samples, float $p): float {
    sort($samples);

    return $samples[(int) floor((count($samples) - 1) * $p)];
};

// --- suggest ---
$suggest = app(ProductSuggestQuery::class);

// Warm the popular cache outside the measurement.
$suggest->suggest($shop->id, '');

$suggestSamples = [];

// Realistic typing: progressive prefixes of varying lengths plus
// the occasional full name — the keystrokes a seller makes while
// an invoice line's input fills.
$terms = ['م', 'مح', 'محص', 'محصول', 'محصول ن', 'نمونه', 'نمونه ش', 'شماره', 'شماره ۱', 'رژ', 'رژ لب', 'کرم', 'سرم', 'م اس'];

for ($index = 0; $index < 30; $index++) {
    $term = $terms[$index % count($terms)];

    $start = hrtime(true);
    $suggest->suggest($shop->id, $term);
    $suggestSamples[] = (hrtime(true) - $start) / 1e6;
}

$emptySamples = [];

for ($index = 0; $index < 30; $index++) {
    $start = hrtime(true);
    $suggest->suggest($shop->id, '');
    $emptySamples[] = (hrtime(true) - $start) / 1e6;
}

printf(
    "suggest typed p95=%.1fms (budget 30ms) | top(cache) p95=%.1fms\n",
    $percentile($suggestSamples, 0.95),
    $percentile($emptySamples, 0.95),
);

// --- list ---
$listSamples = [];

for ($index = 0; $index < 30; $index++) {
    $start = hrtime(true);
    app(ProductListQuery::class)->list($shop->id, ['search' => 'محصول', 'category' => '']);
    $listSamples[] = (hrtime(true) - $start) / 1e6;
}

printf(
    "list    p50=%.1fms p95=%.1fms (budget 80ms)\n",
    $percentile($listSamples, 0.50),
    $percentile($listSamples, 0.95),
);

// --- EXPLAIN ---
$threshold = (string) config('joorsa.catalog.similarity_threshold');

$explain = DB::selectOne("
    explain (format json) select id from products
    where shop_id = ? and is_active and (
        normalized_name ilike '%محصول%' or word_similarity('محصول', search_text) >= {$threshold}
    )
    order by last_used_at desc nulls last, id desc
    limit 40
", [$shop->id]);

$scanTypes = [];
$walk = static function (array $node) use (&$walk, &$scanTypes): void {
    if (str_contains($node['Node Type'] ?? '', 'Scan')) {
        $scanTypes[] = $node['Node Type'].($node['Index Name'] ?? '');
    }

    foreach ($node['Plans'] ?? [] as $child) {
        $walk($child);
    }
};
$walk(json_decode($explain->{'QUERY PLAN'}, true)[0]['Plan']);

echo 'suggest scans: ', implode(', ', $scanTypes), "\n";

$okSuggest = $percentile($suggestSamples, 0.95) <= 30.0;
$okList = $percentile($listSamples, 0.95) <= 80.0;

echo ($okSuggest && $okList) ? "PERF PASS\n" : "PERF FAIL\n";
exit($okSuggest && $okList ? 0 : 1);
