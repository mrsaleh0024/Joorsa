<?php

declare(strict_types=1);

namespace App\Modules\Support\Enums;

/**
 * The stable error vocabulary (S05 4.5, registry section 13): each
 * case maps to its key in lang/fa/errors.php and its HTTP status.
 * The client-side transport codes (NETWORK_OFFLINE/TIMEOUT) live in
 * lang only — the server never emits them.
 */
enum ErrorCode: string
{
    case ValidationFailed = 'VALIDATION_FAILED';
    case Unauthenticated = 'UNAUTHENTICATED';
    case PermissionDenied = 'PERMISSION_DENIED';
    case NotFound = 'NOT_FOUND';
    case SessionExpired = 'SESSION_EXPIRED';
    case RateLimited = 'RATE_LIMITED';
    case Conflict = 'CONFLICT';
    case ServerError = 'SERVER_ERROR';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';
    case UploadTooLarge = 'UPLOAD_TOO_LARGE';
    case UploadType = 'UPLOAD_TYPE';
    case InvoiceAlreadyPaid = 'INVOICE_ALREADY_PAID';
    case InvoiceExpired = 'INVOICE_EXPIRED';
    case CustomerPhoneExists = 'CUSTOMER_PHONE_EXISTS';
    case ProductExists = 'PRODUCT_EXISTS';
    case CustomerDoNotContact = 'CUSTOMER_DO_NOT_CONTACT';
    case ContactDailyLimit = 'CONTACT_DAILY_LIMIT';
    case ContactTooSoon = 'CONTACT_TOO_SOON';
    case ShopBlocked = 'SHOP_BLOCKED';
    case LinkUnavailable = 'LINK_UNAVAILABLE';
    case TeamAlreadyMember = 'TEAM_ALREADY_MEMBER';
    case InvitationExpired = 'INVITATION_EXPIRED';
    case OwnerProtected = 'OWNER_PROTECTED';
    case PaymentCardLimit = 'PAYMENT_CARD_LIMIT';

    public function status(): int
    {
        return match ($this) {
            self::ValidationFailed, self::UploadTooLarge, self::UploadType,
            self::CustomerPhoneExists, self::CustomerDoNotContact, self::ProductExists,
            self::ContactDailyLimit, self::ContactTooSoon,
            self::TeamAlreadyMember, self::OwnerProtected, self::PaymentCardLimit => 422,
            self::Unauthenticated => 401,
            self::PermissionDenied, self::ShopBlocked => 403,
            self::NotFound, self::LinkUnavailable => 404,
            self::Conflict, self::InvoiceAlreadyPaid, self::InvoiceExpired,
            self::InvitationExpired => 409,
            self::SessionExpired => 419,
            self::RateLimited => 429,
            self::ServiceUnavailable => 503,
            self::ServerError => 500,
        };
    }
}
