<?php

declare(strict_types=1);

namespace App\Modules\Customers\Presenters;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;
use Illuminate\Support\Facades\Gate;

/**
 * The single source of truth for customer phone display (S09
 * 4.3). Without customers.view_phone every surface — HTML, JSON,
 * tel:/sms: links, copy buttons, data attributes, titles — sees
 * only the mask; the view helpers return null for the call and
 * copy affordances so the templates skip rendering them entirely.
 * Views never read $customer->phone directly: the model hides the
 * phone fields from serialization and the architecture test
 * fails any direct use in the customer views.
 */
final class CustomerPresenter
{
    public function __construct(private readonly Customer $customer) {}

    public static function for(Customer $customer): self
    {
        return new self($customer);
    }

    /**
     * The full number in Persian digits — only with the
     * customers.view_phone permission.
     */
    public function phone(): string
    {
        if (! $this->canSeePhone()) {
            return Phone::mask($this->customer->phone);
        }

        return Normalizer::faNumber($this->customer->phone);
    }

    /**
     * The recipient phone, masked the same way (it is a phone
     * number too). Null when none is stored.
     */
    public function recipientPhone(): ?string
    {
        if ($this->customer->recipient_phone === null) {
            return null;
        }

        if (! $this->canSeePhone()) {
            return Phone::mask($this->customer->recipient_phone);
        }

        return Normalizer::faNumber($this->customer->recipient_phone);
    }

    /**
     * tel: link — only for roles that may see the number.
     */
    public function telLink(): ?string
    {
        return $this->canSeePhone() ? 'tel:+98'.substr($this->customer->phone, 1) : null;
    }

    /**
     * The raw latin digits for the copy button — null when the
     * role may not see the number, so the button is not rendered.
     */
    public function copyValue(): ?string
    {
        return $this->canSeePhone() ? $this->customer->phone : null;
    }

    /**
     * The raw latin number for edit-form prefills — only for
     * roles that may see it; masked roles get nothing (and the
     * form does not render the field at all).
     */
    public function inputPhone(): ?string
    {
        return $this->canSeePhone() ? $this->customer->phone : null;
    }

    /**
     * The raw recipient number for edit forms, same rule.
     */
    public function inputRecipientPhone(): ?string
    {
        return $this->canSeePhone() ? $this->customer->recipient_phone : null;
    }

    public function name(): string
    {
        return $this->customer->name ?? __('customers.no_name');
    }

    private function canSeePhone(): bool
    {
        return Gate::allows('customers.view_phone');
    }
}
