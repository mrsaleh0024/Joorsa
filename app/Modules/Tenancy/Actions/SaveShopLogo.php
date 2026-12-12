<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\DTOs\ReencodedImage;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Support\Services\ImageReencoder;
use App\Modules\Support\Services\PrivateImageStore;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Http\UploadedFile;

/**
 * Logo upload (S08 4.5): the uploaded image is re-encoded server
 * side (real MIME, WebP with transparency, max side 512px) and
 * stored on the private disk as shops/{id}/logo-{ulid}.webp; the
 * previous file is deleted and logo_updated_at stamped — which the
 * public URL's ?v= uses for cache busting. Not a settings_changed
 * audit: the logo is its own event.
 */
final class SaveShopLogo
{
    private const MAX_SIDE = 512;

    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(
        private readonly ImageReencoder $reencoder,
        private readonly PrivateImageStore $store,
        private readonly AuditLogger $audit,
    ) {}

    public function __invoke(Shop $shop, UploadedFile $upload): void
    {
        $this->inTransaction(function () use ($shop, $upload): null {
            /** @var ReencodedImage $image */
            // WebP keeps transparency; the encoder never turns
            // transparent areas black (S05).
            $image = $this->reencoder->reencode($upload, [
                'max_side' => self::MAX_SIDE,
                'format' => 'webp',
                'quality' => 86,
            ]);

            $stored = $this->store->put($image, "shops/{$shop->id}");

            $previous = $shop->logo_path;

            $shop->logo_path = $stored->path;
            $shop->logo_updated_at = now();
            $shop->save();

            if ($previous !== null && $previous !== $stored->path) {
                $this->store->delete($previous);
            }

            $this->audit->log(
                AuditAction::ShopSettingsChanged,
                Actor::membership(app(CurrentShopContext::class)->requireMembership()->id, ''),
                $shop->id,
                $shop,
                null,
                ['fields' => ['logo_path', 'logo_updated_at']],
            );

            return null;
        });
    }
}
