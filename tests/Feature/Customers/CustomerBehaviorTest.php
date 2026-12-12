<?php

declare(strict_types=1);

use App\Modules\Customers\Actions\BlockContact;
use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\Actions\RecordConsent;
use App\Modules\Customers\Actions\UpdateCustomer;
use App\Modules\Customers\Contracts\TimelineProvider;
use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\DTOs\TimelineItem;
use App\Modules\Customers\Enums\ConsentSource;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Timeline\TimelineBuilder;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Models\DomainEvent;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;

uses(DatabaseTransactions::class);

function seed_behavior_shop(): array
{
    [$shop, $membership, $user] = make_shop(phone: '09121420001');

    app(ShopContext::class)->set($shop->id);

    $actor = Actor::membership($membership->id, '');

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '09121420010', 'name' => 'سارا احمدی', 'note' => 'مشتری همیشگی']),
        $actor,
        CreationSource::Seller,
    );

    return [$shop, $membership, $user, $customer, $actor];
}

it('runs the HTTP flow: create, edit with conflict, do-not-contact, consent, archive with undo data', function () {
    [$shop, $membership, $user] = make_shop(phone: '09121421001');

    $this->actingAs($user);

    // Create through the form.
    $response = $this->post(route('app.customers.store'), [
        'phone' => '۰۹۱۲۱۴۲۱۰۱۰',
        'name' => 'سارا احمدی',
        'tags' => ['VIP'],
        'marketing_consent' => '1',
    ]);

    $response->assertRedirect();

    $customer = Customer::query()->where('phone', '09121421010')->firstOrFail();

    expect($customer->tags)->toBe(['vip'])
        ->and($customer->marketing_consent)->toBeTrue()
        ->and(DomainEvent::query()
            ->where('type', EventType::CustomerCreated->value)
            ->where('subject_type', 'customer')
            ->where('subject_id', $customer->id)
            ->exists())->toBeTrue();

    // The detail page renders with the timeline and the consent
    // source.
    $this->get(route('app.customers.show', $customer->uid))
        ->assertOk()
        ->assertSee('سارا احمدی')
        ->assertSee(__('customers.consent.source.seller'))
        ->assertSee(__('customers.timeline.created', ['via' => __('customers.via.seller')]));

    // A concurrent edit answers CONFLICT on a stale _version.
    $html = $this->get(route('app.customers.edit', $customer->uid))->getContent();
    $version = preg_match('/name="_version" value="([^"]+)"/', $html, $m) ? $m[1] : null;

    // Someone else saves first — with an explicit timestamp bump,
    // because the whole test runs inside one second.
    $customer->timestamps = false;
    $customer->name = 'چیز دیگری';
    $customer->updated_at = now()->addSeconds(5);
    $customer->save();

    $conflict = $this->put(route('app.customers.update', $customer->uid), [
        '_method' => 'PUT',
        '_version' => $version,
        'name' => 'نسخه دوم',
    ]);

    $conflict->assertRedirect();
    expect(flashed_errors()['_form'][0])->toBe(__('errors.CONFLICT'));

    // Do-not-contact and back.
    $this->post(route('app.customers.contact.block', $customer->uid))->assertRedirect();
    expect($customer->fresh()->isDoNotContact())->toBeTrue();

    $this->post(route('app.customers.contact.allow', $customer->uid))->assertRedirect();
    expect($customer->fresh()->isDoNotContact())->toBeFalse();

    // Archive answers JSON for the undo toast too.
    $this->post(route('app.customers.archive', $customer->uid), [], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJson(['restored' => false, 'uid' => $customer->uid]);

    $this->post(route('app.customers.restore', $customer->uid), [], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJson(['restored' => true, 'uid' => $customer->uid]);
});

it('builds the timeline from events, newest first, capped, with tagged extra providers', function () {
    [$shop, $membership, $user, $customer, $actor] = seed_behavior_shop();

    app(BlockContact::class)($customer, $actor);
    app(RecordConsent::class)($customer, true, ConsentSource::Seller, $actor);

    $builder = app(TimelineBuilder::class);

    $items = $builder->build($customer, 30);

    // created, blocked, consent — newest first.
    expect(count($items))->toBeGreaterThanOrEqual(3)
        ->and($items[0]->title)->toBe(__('customers.timeline.consent_changed'))
        ->and($items[1]->title)->toBe(__('customers.timeline.contact_blocked'))
        ->and($items[2]->title)->toBe(__('customers.timeline.created', ['via' => __('customers.via.seller')]));

    // The cap holds.
    $capped = $builder->build($customer, 2);
    expect(count($capped))->toBe(2);

    // A tagged provider from a later section joins in.
    app()->tag([FakeTimelineProvider::class], 'customers.timeline');

    $withFake = $builder->build($customer, 30);

    expect($withFake->pluck('title'))->toContain('مورد ساختگی');
});

final class FakeTimelineProvider implements TimelineProvider
{
    public function items(Customer $customer, int $limit): iterable
    {
        return [
            new TimelineItem(
                at: now(),
                icon: 'package',
                title: 'مورد ساختگی',
            ),
        ];
    }
}

it('shows the write affordances and routes only to customers.edit roles', function () {
    [$shop, $membership, $user, $customer, $actor] = seed_behavior_shop();

    // A read-only member: no write buttons, no write routes.
    [$viewer] = join_shop($shop, MembershipRole::Custom, '09121420999', ['customers.view']);
    as_shop_member($viewer);

    expect(Gate::allows('customers.edit'))->toBeFalse();

    $page = $this->get(route('app.customers.show', $customer->uid));

    $page->assertOk();
    $content = $page->getContent();

    expect($content)->not->toContain(route('app.customers.archive', $customer->uid))
        ->and($content)->not->toContain(route('app.customers.edit', $customer->uid));

    $this->post(route('app.customers.archive', $customer->uid))->assertStatus(403);
    $this->put(route('app.customers.consent', $customer->uid))->assertStatus(403);
});

it('rebuilds search_text when the name, tags or city change', function () {
    [$shop, $membership, $user] = make_shop(phone: '09121422001');

    app(ShopContext::class)->set($shop->id);

    $actor = Actor::membership($membership->id, '');
    $update = app(UpdateCustomer::class);

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '09121422010', 'name' => 'مینا']),
        $actor,
        CreationSource::Seller,
    );

    expect($customer->search_text)->toBe('مینا');

    $update($customer, CustomerData::fromArray(['name' => 'مینا کریمی', 'tags' => ['عمده']]), $actor);

    expect($customer->search_text)->toContain('مینا کریمی')
        ->and($customer->search_text)->toContain('عمده');
});
