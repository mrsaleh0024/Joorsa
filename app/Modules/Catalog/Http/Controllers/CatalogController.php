<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\MergeProducts;
use App\Modules\Catalog\Actions\RenameCategory;
use App\Modules\Catalog\Actions\ToggleProductActive;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Catalog\Http\Requests\ProductRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductMergeSuggestion;
use App\Modules\Catalog\Queries\ProductListQuery;
use App\Modules\Catalog\Queries\ProductSuggestQuery;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Tenancy\CurrentShopContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * The catalog pages (S10 sections 5–6): the chip-filtered list
 * with the merge banner, the quick form sheet, the detail page
 * with price history and aliases, the category sheet with rename,
 * the duplicate review sheet, and the JSON suggest endpoint that
 * the invoice builder (S11) consumes.
 */
final class CatalogController
{
    public function __construct(
        private readonly ProductListQuery $listQuery,
        private readonly ProductSuggestQuery $suggestQuery,
    ) {}

    public function index(Request $request): Response
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        $filters = [
            'search' => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
        ];

        ['products' => $page, 'total' => $total, 'categories' => $categories] = $this->listQuery->list($shop->id, $filters);

        $duplicates = ProductMergeSuggestion::query()
            ->where('shop_id', $shop->id)
            ->whereNull('dismissed_at')
            ->count();

        $view = $request->has('fragment')
            ? 'modules.catalog.partials.rows'
            : 'modules.catalog.index';

        return response()
            ->view($view, [
                'products' => $page->items(),
                'total' => $total,
                'categories' => $categories,
                'filters' => $filters,
                'duplicateCount' => $duplicates,
                'page' => $page->currentPage(),
                'hasMore' => $page->hasMorePages(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * The invoice-time suggestions (S10 4.3): JSON, no-store.
     */
    public function suggest(Request $request): JsonResponse
    {
        // invoices.create OR catalog.manage — the "can:" middleware
        // is AND-only, so the OR lives here (S10 4.3).
        if (! Gate::allows('invoices.create') && ! Gate::allows('catalog.manage')) {
            throw new AccessDeniedHttpException;
        }

        $shop = app(CurrentShopContext::class)->requireShop();

        $items = $this->suggestQuery->suggest($shop->id, (string) $request->query('q', ''));

        return response()
            ->json(['items' => $items])
            ->header('Cache-Control', 'no-store');
    }

    public function create(): Response
    {
        return response()
            ->view('modules.catalog.form', [
                'product' => null,
                'categories' => $this->listQuery->categories(app(CurrentShopContext::class)->requireShop()->id),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        $product = app(CreateProduct::class)(
            $shop->id,
            $request->productData(),
            ProductSource::Manual,
            $this->actor(),
        );

        toast('success', __('catalog.toast.saved'));

        return redirect()->route('app.catalog.index');
    }

    public function edit(Product $product): Response
    {
        Gate::authorize('update', $product);

        $history = $product->priceChanges()
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return response()
            ->view('modules.catalog.edit', [
                'product' => $product,
                'categories' => $this->listQuery->categories($product->shop_id),
                'history' => $history,
                'aliases' => $product->aliases()->orderBy('created_at')->get(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        app(UpdateProduct::class)(
            $product,
            $request->productData(),
            $this->actor(),
            $request->validated('_version'),
        );

        toast('success', __('catalog.toast.saved'));

        return redirect()->route('app.catalog.edit', $product->uid);
    }

    public function activate(Product $product): RedirectResponse
    {
        Gate::authorize('activate', $product);

        app(ToggleProductActive::class)($product, true);

        toast('success', __('catalog.toast.activated'));

        return redirect()->route('app.catalog.edit', $product->uid);
    }

    public function deactivate(Product $product): RedirectResponse
    {
        Gate::authorize('activate', $product);

        app(ToggleProductActive::class)($product, false);

        toast('success', __('catalog.toast.deactivated'));

        return redirect()->route('app.catalog.edit', $product->uid);
    }

    /**
     * The category rename sheet's submit (S10 4.4).
     */
    public function renameCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'string', 'max:40'],
            'to' => ['required', 'string', 'min:1', 'max:40'],
        ]);

        $shop = app(CurrentShopContext::class)->requireShop();

        $count = app(RenameCategory::class)($shop->id, (string) $data['from'], (string) $data['to']);

        toast('success', __('catalog.toast.saved'));

        return $count > 0
            ? redirect()->route('app.catalog.index', ['category' => $data['to']])
            : redirect()->route('app.catalog.index');
    }

    /**
     * The review sheet fragment (S10 4.6.2).
     */
    public function duplicates(Request $request): Response
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        $suggestions = ProductMergeSuggestion::query()
            ->where('shop_id', $shop->id)
            ->whereNull('dismissed_at')
            ->with(['product:id,uid,name,price,use_count,category', 'duplicate:id,uid,name,price,use_count,category'])
            ->orderByDesc('similarity')
            ->get();

        return response()->view('modules.catalog.duplicates', ['suggestions' => $suggestions]);
    }

    public function merge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'keep_uid' => ['required', 'string', 'size:26'],
            'duplicate_uid' => ['required', 'string', 'size:26', 'different:keep_uid'],
        ]);

        // Both uids must belong to this shop — otherwise 404, not
        // 403 (IDOR discipline; sequential ids never travel).
        $shop = app(CurrentShopContext::class)->requireShop();

        $keep = Product::query()->where('uid', $data['keep_uid'])->firstOrFail();
        $absorb = Product::query()->where('uid', $data['duplicate_uid'])->firstOrFail();

        if ($keep->shop_id !== $shop->id || $absorb->shop_id !== $shop->id) {
            abort(404);
        }

        app(MergeProducts::class)($keep, $absorb, $this->actor());

        toast('success', __('catalog.toast.merged'));

        return redirect()->route('app.catalog.duplicates');
    }

    public function dismiss(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'keep_uid' => ['required', 'string', 'size:26'],
            'duplicate_uid' => ['required', 'string', 'size:26'],
        ]);

        $shop = app(CurrentShopContext::class)->requireShop();

        $keep = Product::query()->where('uid', $data['keep_uid'])->firstOrFail();
        $absorb = Product::query()->where('uid', $data['duplicate_uid'])->firstOrFail();

        if ($keep->shop_id !== $shop->id || $absorb->shop_id !== $shop->id) {
            abort(404);
        }

        ProductMergeSuggestion::query()
            ->where('shop_id', $shop->id)
            ->where(function ($q) use ($keep, $absorb): void {
                $q->where(fn ($p) => $p->where('product_id', $keep->id)->where('duplicate_id', $absorb->id))
                    ->orWhere(fn ($p) => $p->where('product_id', $absorb->id)->where('duplicate_id', $keep->id));
            })
            ->update(['dismissed_at' => now()]);

        toast('success', __('catalog.toast.dismissed'));

        return redirect()->route('app.catalog.duplicates');
    }

    private function actor(): Actor
    {
        return Actor::membership(app(CurrentShopContext::class)->requireMembership()->id, '');
    }
}
