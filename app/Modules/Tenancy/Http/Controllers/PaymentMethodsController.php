<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\SavePaymentCard;
use App\Modules\Tenancy\Actions\UpdatePaymentNote;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Http\Requests\PaymentCardRequest;
use App\Modules\Tenancy\Http\Requests\PaymentNoteRequest;
use App\Modules\Tenancy\Models\ShopPaymentCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Payment methods settings (S08 4.6): the cards list with copy,
 * order and edit, plus the free-text note. The snapshot itself is
 * the query API for S12 — nothing here renders it.
 */
final class PaymentMethodsController
{
    public function __construct(
        private readonly SavePaymentCard $cards,
        private readonly UpdatePaymentNote $updateNote,
    ) {}

    public function edit(): Response
    {
        $current = app(CurrentShopContext::class);

        return response()
            ->view('modules.tenancy.settings.payments', [
                'shop' => $current->requireShop(),
                'cards' => $current->requireShop()->paymentCards()->get(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function updateNote(PaymentNoteRequest $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        ($this->updateNote)($shop, $request->validated('payment_note'));

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.payments');
    }

    public function store(PaymentCardRequest $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        $data = $request->validated();

        ($this->cards)->add(
            $shop,
            (string) $data['card_number'],
            (string) $data['holder_name'],
            $data['bank_name'] ?? null,
        );

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.payments');
    }

    public function update(PaymentCardRequest $request, ShopPaymentCard $card): RedirectResponse
    {
        Gate::authorize('update', $card);

        $data = $request->validated();

        ($this->cards)->update(
            $card,
            (string) $data['card_number'],
            (string) $data['holder_name'],
            $data['bank_name'] ?? null,
        );

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.payments');
    }

    public function destroy(Request $request, ShopPaymentCard $card): RedirectResponse
    {
        Gate::authorize('delete', $card);

        ($this->cards)->remove($card);

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.payments');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        $data = $request->validate([
            'cards' => ['required', 'array', 'max:5'],
            'cards.*' => ['string', 'size:26'],
        ]);

        ($this->cards)->reorder($shop, array_values((array) $data['cards']));

        return redirect()->route('app.settings.payments');
    }
}
