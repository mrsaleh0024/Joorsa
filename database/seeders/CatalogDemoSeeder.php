<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\RecordProductSales;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Catalog\Enums\ProductUnit;
use App\Modules\Catalog\Models\Product;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Database\Seeder;

/**
 * Demo catalog (S10 section 13): twenty-five cosmetic products
 * for the apparel shop across four categories with realistic
 * prices, three products with 2–3 price changes in their
 * history, two known duplicate pairs (the weekly job's breakfast)
 * and two inactive products; twelve shoe products for the
 * household shop. Everything goes through the real actions so
 * normalization, search_text, history and events behave exactly
 * like production data.
 */
class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $apparel = Shop::query()->where('name', 'پوشاک دیزاین')->first();
        $household = Shop::query()->where('name', 'لوازم خانگی برتر')->first();

        if ($apparel === null || $household === null) {
            return; // the Tenancy demo seeder owns the shops
        }

        $context = app(ShopContext::class);

        $context->run($apparel->id, fn () => $this->seedApparel($apparel));
        $context->run($household->id, fn () => $this->seedHousehold($household));
    }

    private function seedApparel(Shop $shop): void
    {
        $owner = Membership::query()->where('shop_id', $shop->id)->where('role', 'owner')->firstOrFail();
        $actor = Actor::membership($owner->id, '');

        $create = app(CreateProduct::class);
        $update = app(UpdateProduct::class);

        /** @var array<int, array{name: string, price: int, unit?: ProductUnit, category: ?string}> $products */
        $products = [
            ['name' => 'رژ لب مات قرمز', 'price' => 350_000, 'category' => 'لب'],
            ['name' => 'رژ لب مات کورال', 'price' => 380_000, 'category' => 'لب'],
            ['name' => 'رژلب مات', 'price' => 0, 'category' => 'لب'], // duplicate pair #1
            ['name' => 'براق لب شفاف', 'price' => 120_000, 'category' => 'لب'],
            ['name' => 'کانتور لب', 'price' => 95_000, 'category' => 'لب'],
            ['name' => 'کرم مرطوب‌کننده', 'price' => 210_000, 'category' => 'پوست'],
            ['name' => 'کرم مرطوبکننده', 'price' => 0, 'category' => 'پوست'], // duplicate pair #2 (attached)
            ['name' => 'کرم ضد آفتاب SPF50', 'price' => 320_000, 'category' => 'پوست'],
            ['name' => 'سرم ویتامین C', 'price' => 690_000, 'category' => 'پوست'],
            ['name' => 'ماسک خاکی', 'price' => 85_000, 'category' => 'پوست'],
            ['name' => 'تونر گلاب', 'price' => 140_000, 'category' => 'پوست'],
            ['name' => 'شامپو ضد ریزش', 'price' => 265_000, 'category' => 'مو'],
            ['name' => 'ماسک مو کراتینه', 'price' => 430_000, 'category' => 'مو'],
            ['name' => 'سرم تقویت مو', 'price' => 510_000, 'category' => 'مو'],
            ['name' => 'اسپری مو ثابت‌کننده', 'price' => 155_000, 'category' => 'مو'],
            ['name' => 'برس مو چوبی', 'price' => 98_000, 'category' => 'ابزار'],
            ['name' => 'قیچی ناخن استیل', 'price' => 75_000, 'category' => 'ابزار'],
            ['name' => 'پد پودری', 'price' => 62_000, 'category' => 'ابزار'],
            ['name' => 'پاک‌کن آرایش', 'price' => 88_000, 'category' => 'ابزار'],
            ['name' => 'بخارژ صورت', 'price' => 1_250_000, 'category' => 'ابزار', 'unit' => ProductUnit::Set],
            ['name' => 'لاک ناخن قرمز', 'price' => 55_000, 'category' => 'بدون دسته', 'unit' => ProductUnit::Piece],
            ['name' => 'فویل مو', 'price' => 45_000, 'category' => 'مو', 'unit' => ProductUnit::Pack],
            ['name' => 'دستکش آرایشگر', 'price' => 30_000, 'category' => 'ابزار', 'unit' => ProductUnit::Pair],
            ['name' => 'ست براش آرایش', 'price' => 460_000, 'category' => 'ابزار', 'unit' => ProductUnit::Set],
            ['name' => 'ژل شفاف مو', 'price' => 68_000, 'category' => 'مو'],
        ];

        $created = [];

        foreach ($products as $index => $row) {
            // The two zero-price duplicates of this seed would be
            // created by ResolveProductsForItems in real life; here
            // they are the same product typed again — give them
            // their twin's price instead of 0 so the seed can build
            // them.
            if ($row['price'] === 0) {
                $row['price'] = $index === 2 ? 355_000 : 205_000;
            }

            $created[$index] = $create(
                $shop->id,
                $row,
                ProductSource::Manual,
                $actor,
            );
        }

        // Price history on three products: 2–3 manual changes.
        $update($created[0], ['price' => 340_000], $actor);
        $update($created[0], ['price' => 355_000], $actor);

        $update($created[7], ['price' => 310_000], $actor);

        $update($created[11], ['price' => 250_000], $actor);
        $update($created[11], ['price' => 275_000], $actor);
        $update($created[11], ['price' => 265_000], $actor);

        // A few sales so the shortcut chips have something real.
        app(RecordProductSales::class)([
            ['productId' => $created[0]->id, 'unitPrice' => 350_000],
            ['productId' => $created[6]->id, 'unitPrice' => 200_000],
            ['productId' => $created[13]->id, 'unitPrice' => 510_000],
            ['productId' => $created[19]->id, 'unitPrice' => 1_200_000],
        ], null, $actor);

        // Two inactive products.
        foreach ([2, 19] as $inactiveIndex) {
            $product = Product::query()->find($created[$inactiveIndex]->id);
            $product->is_active = false;
            $product->save();
        }
    }

    private function seedHousehold(Shop $shop): void
    {
        $owner = Membership::query()->where('shop_id', $shop->id)->where('role', 'owner')->firstOrFail();
        $actor = Actor::membership($owner->id, '');

        $create = app(CreateProduct::class);

        $products = [
            ['name' => 'کتانی ورزشی سفید', 'price' => 1_850_000, 'category' => 'کتانی', 'unit' => ProductUnit::Pair],
            ['name' => 'کتانی رانندگی مشکی', 'price' => 2_400_000, 'category' => 'کتانی', 'unit' => ProductUnit::Pair],
            ['name' => 'کفش رسمی قهوه‌ای', 'price' => 3_100_000, 'category' => 'کفش رسمی', 'unit' => ProductUnit::Pair],
            ['name' => 'کفش مجلسی سیاه', 'price' => 2_900_000, 'category' => 'کفش رسمی', 'unit' => ProductUnit::Pair],
            ['name' => 'بوت زمستانی', 'price' => 3_500_000, 'category' => 'بوت', 'unit' => ProductUnit::Pair],
            ['name' => 'دمپایی خانه', 'price' => 180_000, 'category' => 'دمپایی', 'unit' => ProductUnit::Pair],
            ['name' => 'کفی طبی', 'price' => 250_000, 'category' => 'لوازم جانبی'],
            ['name' => 'بند کتانی', 'price' => 45_000, 'category' => 'لوازم جانبی'],
            ['name' => 'وکس کفش', 'price' => 95_000, 'category' => 'لوازم جانبی'],
            ['name' => 'جوراب نخی بسته', 'price' => 85_000, 'category' => 'جوراب', 'unit' => ProductUnit::Pack],
            ['name' => 'کفش پیاده‌روی', 'price' => 2_750_000, 'category' => 'کتانی', 'unit' => ProductUnit::Pair],
            ['name' => 'صندل تابستانی', 'price' => 1_400_000, 'category' => 'صندل', 'unit' => ProductUnit::Pair],
        ];

        foreach ($products as $row) {
            $create($shop->id, $row, ProductSource::Manual, $actor);
        }
    }
}
