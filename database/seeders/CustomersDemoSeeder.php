<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Customers\Actions\ArchiveCustomer;
use App\Modules\Customers\Actions\BlockContact;
use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Queries\PopularTagsQuery;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Database\Seeder;

/**
 * Demo customers (S09 section 13): forty varied customers for the
 * apparel shop (with/without names and addresses, tags, three
 * do-not-contact, six with consent, two suspect numbers, two
 * archived, two alternate recipients) and eight for the household
 * shop. Phones follow the fake 0912001xxxx range. All through the
 * real CreateCustomer action so search_text, hashes and events
 * behave exactly like production data.
 */
class CustomersDemoSeeder extends Seeder
{
    public function run(): void
    {
        $apparel = Shop::query()->where('name', 'پوشاک دیزاین')->first();
        $household = Shop::query()->where('name', 'لوازم خانگی برتر')->first();

        if ($apparel === null || $household === null) {
            return; // the Tenancy demo seeder owns the shops
        }

        $context = app(ShopContext::class);

        // The console has no ambient shop: each shop's slice runs
        // inside its own shop context (run() sets and restores it).
        $context->run($apparel->id, fn () => $this->seedApparel($apparel));
        $context->run($household->id, fn () => $this->seedHousehold($household));

        $context->bypass('seed: warm tag cache', static function () use ($apparel, $household): void {
            app(PopularTagsQuery::class)->top($apparel->id);
            app(PopularTagsQuery::class)->top($household->id);
        });
    }

    private function seedApparel(Shop $apparel): void
    {

        $owner = Membership::query()->where('shop_id', $apparel->id)->where('role', 'owner')->firstOrFail();
        $actor = Actor::membership($owner->id, '');

        $create = app(CreateCustomer::class);

        $names = [
            'نیلوفر مرادی', 'سارا احمدی', 'مریم کریمی', 'زهرا رضایی', 'علی محمدی',
            'رضا نادری', 'حسین قاسمی', 'فاطمه صادقی', 'مینا اکبری', 'کیان توکلی',
            'پریسا زمانی', 'لیلا شریفی', 'مهدی بابایی', 'نرگس فتحی', 'سمیرا مرادی',
            'آرش کاظمی', 'بهنام یوسفی', 'شیرین موسوی', 'الهام نوری', 'پویا رستمی',
            null, null, 'گلزار عباسی', 'یاسمن فرهادی',
        ];

        foreach ($names as $index => $name) {
            $data = [
                'phone' => '0912001'.str_pad((string) ($index + 100), 4, '0', STR_PAD_LEFT),
                'name' => $name,
            ];

            if ($index % 3 === 0) {
                $data['tags'] = ['VIP', 'عمده'];
            } elseif ($index % 3 === 1) {
                $data['tags'] = ['خرید مجدد'];
            }

            if ($index % 4 === 0) {
                $data['address'] = 'خیابان ولیعصر، کوچه بهار، پلاک ۱۲، واحد ۳';
                $data['postal_code'] = '1234567890';
            }

            if ($index === 2 || $index === 15) {
                $data['recipient_phone'] = '09120019999';
            }

            if ($index % 5 === 0) {
                $data['instagram_id'] = 'shop.fan'.$index;
            }

            if ($index % 7 === 0) {
                $data['source_label'] = 'اینستاگرام';
            }

            if (in_array($index, [0, 4, 8, 12, 16, 20], true)) {
                $data['marketing_consent'] = true;
            }

            $customer = $create(CustomerData::fromArray($data), $actor, CreationSource::Seller);

            if (in_array($index, [5, 11, 18], true)) {
                app(BlockContact::class)($customer, $actor);
            }

            if ($index === 7 || $index === 19) {
                $customer->phone_suspect_at = now();
                $customer->save();
            }

            if ($index === 9 || $index === 22) {
                app(ArchiveCustomer::class)($customer, $actor);
            }
        }

        // The household shop: eight more.
    }

    private function seedHousehold(Shop $household): void
    {
        $create = app(CreateCustomer::class);

        $householdOwner = Membership::query()->where('shop_id', $household->id)->where('role', 'owner')->firstOrFail();
        $householdActor = Actor::membership($householdOwner->id, '');

        for ($index = 0; $index < 8; $index++) {
            ($create)(
                CustomerData::fromArray([
                    'phone' => '0912002'.str_pad((string) ($index + 100), 4, '0', STR_PAD_LEFT),
                    'name' => 'مشتری لوازم '.($index + 1),
                    'tags' => $index % 2 === 0 ? ['عمده'] : [],
                ]),
                $householdActor,
                CreationSource::Seller,
            );
        }
    }
}
