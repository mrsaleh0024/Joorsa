<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Controllers;

use App\Modules\Customers\Actions\AllowContact;
use App\Modules\Customers\Actions\ArchiveCustomer;
use App\Modules\Customers\Actions\BlockContact;
use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\Actions\RecordConsent;
use App\Modules\Customers\Actions\RestoreCustomer;
use App\Modules\Customers\Actions\UpdateCustomer;
use App\Modules\Customers\Enums\ConsentSource;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Http\Requests\CustomerStoreRequest;
use App\Modules\Customers\Http\Requests\CustomerUpdateRequest;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Presenters\CustomerPresenter;
use App\Modules\Customers\Queries\CustomerListQuery;
use App\Modules\Customers\Queries\CustomerSearchQuery;
use App\Modules\Customers\Queries\PopularTagsQuery;
use App\Modules\Customers\Timeline\TimelineBuilder;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Tenancy\CurrentShopContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * The customer pages (S09 sections 5–6): the chip-filtered list
 * with keyset paging and the "more" fragment, the create/edit
 * forms, and the detail page with its placeholder timeline. Every
 * model route goes through the CustomerPolicy (uid + ShopScope ⇒
 * another shop's row is a plain 404).
 */
final class CustomerController
{
    public function __construct(
        private readonly CustomerListQuery $listQuery,
        private readonly CustomerSearchQuery $searchQuery,
        private readonly PopularTagsQuery $popularTags,
    ) {}

    public function index(Request $request): Response
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        $filters = $this->filters($request);

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $result = $this->searchQuery->search($shop->id, $search, $filters);

            $view = $request->has('fragment')
                ? 'modules.customers.partials.rows'
                : 'modules.customers.index';

            return response()
                ->view($view, [
                    'customers' => $result['customers'],
                    'total' => $result['customers']->count(),
                    'filters' => $filters,
                    'q' => $search,
                    'truncated' => $result['truncated'],
                    'searchMode' => true,
                    'nextCursor' => null,
                ])
                ->header('Cache-Control', 'no-store');
        }

        ['customers' => $page, 'total' => $total, 'nextCursor' => $nextCursor] = $this->listQuery->list($shop->id, $filters, $request->query('cursor'));

        $view = $request->has('fragment')
            ? 'modules.customers.partials.rows'
            : 'modules.customers.index';

        return response()
            ->view($view, [
                'customers' => $page->items(),
                'total' => $total,
                'filters' => $filters,
                'q' => '',
                'truncated' => false,
                'searchMode' => false,
                'nextCursor' => $nextCursor,
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function create(): Response
    {
        return response()
            ->view('modules.customers.form', [
                'customer' => null,
                'popularTags' => $this->popularTags->top(app(CurrentShopContext::class)->requireShop()->id),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function store(CustomerStoreRequest $request): RedirectResponse
    {
        $actor = $this->actor();

        $customer = app(CreateCustomer::class)(
            $request->customerData(),
            $actor,
            CreationSource::Seller,
        );

        toast('success', __('customers.toast.saved'));

        return redirect()->route('app.customers.show', $customer->uid);
    }

    public function show(Customer $customer): Response
    {
        Gate::authorize('view', $customer);

        $customer->load(['city:id,name,province_id', 'province:id,name']);

        $timeline = app(TimelineBuilder::class)->build($customer, 30);

        return response()
            ->view('modules.customers.show', [
                'customer' => $customer,
                'presenter' => CustomerPresenter::for($customer),
                'timeline' => $timeline,
                'canCreateInvoice' => Route::has('app.invoices.create') && Gate::allows('invoices.create'),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function edit(Customer $customer): Response
    {
        Gate::authorize('update', $customer);

        $customer->load(['city:id,name,province_id', 'province:id,name']);

        return response()
            ->view('modules.customers.form', [
                'customer' => $customer,
                'popularTags' => $this->popularTags->top($customer->shop_id),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function update(CustomerUpdateRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        app(UpdateCustomer::class)(
            $customer,
            $request->customerData(),
            $this->actor(),
            $request->validated('_version'),
        );

        toast('success', __('customers.toast.saved'));

        return redirect()->route('app.customers.show', $customer->uid);
    }

    public function archive(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        Gate::authorize('archive', $customer);

        app(ArchiveCustomer::class)($customer, $this->actor());

        $this->popularTags->flush($customer->shop_id);

        if ($request->expectsJson()) {
            return response()->json(['restored' => false, 'uid' => $customer->uid]);
        }

        // No confirm — the undo toast IS the safety net (S09 4.6).
        toast('success', __('customers.archive.toast'), [
            'label' => __('customers.archive.undo'),
            'event' => 'customer.restore:'.$customer->uid,
        ]);

        return redirect()->route('app.customers.index');
    }

    public function restore(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        Gate::authorize('archive', $customer);

        app(RestoreCustomer::class)($customer, $this->actor());

        $this->popularTags->flush($customer->shop_id);

        if ($request->expectsJson()) {
            return response()->json(['restored' => true, 'uid' => $customer->uid]);
        }

        toast('success', __('customers.archive.restored'));

        return redirect()->route('app.customers.show', $customer->uid);
    }

    public function blockContact(Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        app(BlockContact::class)($customer, $this->actor());

        toast('success', __('customers.toast.blocked'));

        return redirect()->route('app.customers.show', $customer->uid);
    }

    public function allowContact(Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        app(AllowContact::class)($customer, $this->actor());

        toast('success', __('customers.toast.allowed'));

        return redirect()->route('app.customers.show', $customer->uid);
    }

    public function consent(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $data = $request->validate(['granted' => ['required', 'boolean']]);

        app(RecordConsent::class)(
            $customer,
            (bool) $data['granted'],
            ConsentSource::Seller,
            $this->actor(),
            null,
        );

        toast('success', __('customers.toast.saved'));

        return redirect()->route('app.customers.show', $customer->uid);
    }

    private function actor(): Actor
    {
        return Actor::membership(app(CurrentShopContext::class)->requireMembership()->id, '');
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $status = (string) $request->query('status', 'all');

        $status = in_array($status, ['all', 'dnc', 'consent', 'suspect', 'archived'], true)
            ? $status
            : 'all';

        return [
            'status' => $status,
            'tags' => array_values(array_filter((array) $request->query('tags', []), 'is_string')),
            'province_id' => $request->query('province_id'),
            'city_id' => $request->query('city_id'),
        ];
    }
}
