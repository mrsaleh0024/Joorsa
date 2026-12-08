<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Enums;

/**
 * The permission registry (S08 4.2 / MASTER section 6): exactly 22
 * keys. Gate::before only answers for abilities that are keys of
 * this enum — everything else falls through to model policies.
 */
enum Permission: string
{
    // Shop
    case ShopSettings = 'shop.settings';
    case TeamManage = 'team.manage';

    // Invoices
    case InvoicesView = 'invoices.view';
    case InvoicesCreate = 'invoices.create';
    case InvoicesSend = 'invoices.send';
    case InvoicesCancel = 'invoices.cancel';
    case PaymentsConfirm = 'payments.confirm';
    case OrdersShip = 'orders.ship';

    // Customers
    case CustomersView = 'customers.view';
    case CustomersViewPhone = 'customers.view_phone';
    case CustomersEdit = 'customers.edit';
    case CustomersImport = 'customers.import';
    case CustomersExport = 'customers.export';

    // Products and inquiries
    case CatalogManage = 'catalog.manage';
    case LeadsManage = 'leads.manage';

    // Opportunities and follow-ups
    case OpportunitiesView = 'opportunities.view';
    case OpportunitiesHandle = 'opportunities.handle';
    case OutreachUse = 'outreach.use';

    // Insights and AI
    case TemplatesManage = 'templates.manage';
    case SegmentsManage = 'segments.manage';
    case InsightsView = 'insights.view';
    case AiUse = 'ai.use';
}
