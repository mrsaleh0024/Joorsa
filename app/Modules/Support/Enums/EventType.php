<?php

declare(strict_types=1);

namespace App\Modules\Support\Enums;

/**
 * The event vocabulary (S05 4.2.4): exactly the 36 events of the
 * registry (MASTER section 13) with the .v1 suffix. A new name is
 * added only by extending this enum — never ad hoc.
 */
enum EventType: string
{
    case ShopCreated = 'shop.created.v1';
    case MemberInvited = 'member.invited.v1';
    case MemberJoined = 'member.joined.v1';
    case MemberRemoved = 'member.removed.v1';
    case CustomerCreated = 'customer.created.v1';
    case CustomerUpdated = 'customer.updated.v1';
    case CustomerContactBlocked = 'customer.contact_blocked.v1';
    case CustomerContactAllowed = 'customer.contact_allowed.v1';
    case LeadCreated = 'lead.created.v1';
    case LeadStatusChanged = 'lead.status_changed.v1';
    case ProductCreated = 'product.created.v1';
    case ProductPriceChanged = 'product.price_changed.v1';
    case InvoiceCreated = 'invoice.created.v1';
    case InvoiceShared = 'invoice.shared.v1';
    case InvoiceViewed = 'invoice.viewed.v1';
    case InvoiceInfoCompleted = 'invoice.info_completed.v1';
    case InvoiceProofSubmitted = 'invoice.proof_submitted.v1';
    case InvoicePaymentConfirmed = 'invoice.payment_confirmed.v1';
    case InvoicePaymentRejected = 'invoice.payment_rejected.v1';
    case InvoiceShipped = 'invoice.shipped.v1';
    case InvoiceDelivered = 'invoice.delivered.v1';
    case InvoiceCancelled = 'invoice.cancelled.v1';
    case InvoiceExpired = 'invoice.expired.v1';
    case OfferAccepted = 'offer.accepted.v1';
    case RatingSubmitted = 'rating.submitted.v1';
    case SourceAnswered = 'source.answered.v1';
    case OpportunityDetected = 'opportunity.detected.v1';
    case OpportunityOutcomeSet = 'opportunity.outcome_set.v1';
    case OpportunityConverted = 'opportunity.converted.v1';
    case OpportunityClosed = 'opportunity.closed.v1';
    case OutreachMarkedSent = 'outreach.marked_sent.v1';
    case InterestAdded = 'interest.added.v1';
    case InterestFulfilled = 'interest.fulfilled.v1';
    case AttributeInferred = 'attribute.inferred.v1';
    case ImportCompleted = 'import.completed.v1';
    case AiTaskRun = 'ai.task_run.v1';
}
