<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\ShopStatus;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Filesystem\FilesystemAdapter;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /s/{shop:uid}/logo (S08 4.5): the public logo of an ACTIVE
 * shop — public cache for a day, ETag from logo_updated_at,
 * nosniff; every other case (blocked, archived, no logo) is a
 * plain 404 that leaks nothing.
 */
final class ShopLogoController
{
    public function __construct(private readonly ShopContext $context) {}

    public function __invoke(Shop $shop): Response
    {
        // The route binding is unscoped on purpose: the public
        // address is the shop uid itself. This lookup runs outside
        // any shop context and is logged as such.
        $shop = $this->context->bypass(
            'lookup: public logo',
            fn () => Shop::query()->where('uid', $shop->uid)->firstOrFail(),
        );

        if ($shop->status !== ShopStatus::Active || $shop->logo_path === null) {
            abort(404);
        }

        /** @var FilesystemAdapter $disk */
        $disk = app('filesystem')->disk('private');

        if (! $disk->exists($shop->logo_path)) {
            abort(404);
        }

        $etag = '"'.sha1($shop->id.':'.$shop->logo_path).'"';

        $response = response()
            ->file($disk->path($shop->logo_path), [
                'Cache-Control' => 'public, max-age=86400',
                'ETag' => $etag,
                'X-Content-Type-Options' => 'nosniff',
            ]);

        $response->isNotModified(request());

        return $response;
    }
}
