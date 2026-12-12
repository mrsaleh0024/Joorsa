<?php

declare(strict_types=1);

/**
 * S09 performance run (section 11): on the bulk-populated shop,
 * the p95 of the fuzzy search (≤ 150ms) and the keyset list (≤
 * 80ms), plus the EXPLAIN check that the GIN/partial indexes do
 * the work. Usage: php scripts/perf-s09.php [shop_uid].
 */

use App\Modules\Customers\Queries\CustomerListQuery;
use App\Modules\Customers\Queries\CustomerSearchQuery;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$uid = $argv[1] ?? null;

// Default: the shop with the most customers (the bulk one).
$shop = $uid !== null
    ? Shop::query()->where('uid', $uid)->first()
    : Shop::query()
        ->join('customers', 'customers.shop_id', '=', 'shops.id')
        ->groupBy('shops.id')
        ->orderByDesc(DB::raw('count(*)'))
        ->select('shops.*')
        ->first();

if ($shop === null) {
    fwrite(STDERR, "no shop\n");
    exit(1);
}

echo 'shop: ', $shop->name, ' — ', DB::table('customers')->where('shop_id', $shop->id)->count(), " customers\n";

app(ShopContext::class)->set($shop->id);

$percentile = static function (array $samples, float $p): float {
    sort($samples);

    return $samples[(int) floor((count($samples) - 1) * $p)];
};

$run = static function (callable $fn, int $times = 30): array {
    $samples = [];

    for ($index = 0; $index < $times; $index++) {
        $start = hrtime(true);
        $fn();
        $samples[] = (hrtime(true) - $start) / 1e6;
    }

    return $samples;
};

// --- search ---
$terms = ['نیلوفر', 'سارا', 'علی', '141001', '0912145', 'مرادی'];

$searchSamples = $run(function () use ($shop) {
    app(CustomerSearchQuery::class)->search($shop->id, 'نیلوفر');
});

foreach ($terms as $term) {
    $run(fn () => app(CustomerSearchQuery::class)->search($shop->id, $term), 10);
}

printf(
    "search p50=%.1fms p95=%.1fms (budget 150ms)\n",
    $percentile($searchSamples, 0.50),
    $percentile($searchSamples, 0.95),
);

// --- list ---
$listSamples = $run(function () use ($shop) {
    app(CustomerListQuery::class)->list($shop->id, ['status' => 'all']);
});

printf(
    "list   p50=%.1fms p95=%.1fms (budget 80ms)\n",
    $percentile($listSamples, 0.50),
    $percentile($listSamples, 0.95),
);

// --- EXPLAIN ---
$like = 'نیلوفر';
$threshold = (string) config('joorsa.customers.similarity_threshold');

$explain = DB::selectOne("
    explain (format json) select id from customers
    where shop_id = ?
      and (search_text ilike ? or word_similarity(?, search_text) >= {$threshold})
      and archived_at is null
    order by created_at desc, id desc
    limit 51
", [$shop->id, '%'.$like.'%', $like]);

$nodes = json_decode($explain->{'QUERY PLAN'}, true)[0]['Plan'];

$scanTypes = [];
$walk = static function (array $node) use (&$walk, &$scanTypes): void {
    if (str_contains($node['Node Type'] ?? '', 'Scan')) {
        $scanTypes[] = $node['Node Type'].($node['Index Name'] ?? '');
    }

    foreach ($node['Plans'] ?? [] as $child) {
        $walk($child);
    }
};
$walk($nodes);

echo 'search scans: ', implode(', ', $scanTypes), "\n";

$explainList = DB::selectOne('
    explain (format json) select id from customers
    where shop_id = ? and archived_at is null
    order by created_at desc, id desc
    limit 30
', [$shop->id]);

$scanTypes = [];
$walk(json_decode($explainList->{'QUERY PLAN'}, true)[0]['Plan']);

echo 'list scans: ', implode(', ', $scanTypes), "\n";

$okSearch = $percentile($searchSamples, 0.95) <= 150.0;
$okList = $percentile($listSamples, 0.95) <= 80.0;

echo ($okSearch && $okList) ? "PERF PASS\n" : "PERF FAIL\n";
exit($okSearch && $okList ? 0 : 1);
