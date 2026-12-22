<?php

declare(strict_types=1);

namespace App\Modules\Commercial\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Unified Connected Export Workspace:
 * Inquiry -> Costing -> Quotation -> PI -> Order -> Procurement -> Inventory -> Quality -> Docs -> Shipment -> Payment -> Realization.
 */
final class ConnectedWorkspaceController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly PermissionChecker $permissions,
    ) {}

    public function show(Request $request, string $type, string $id): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'sales.view');

        $allowed = ['quotations', 'proforma_invoices', 'export_orders'];
        abort_if(! in_array($type, $allowed, true) || ! Str::isUuid($id), 404);

        $record = DB::table($type)->where('tenant_id', $tenantId)->where('id', $id)->first();
        abort_if($record === null, 404);

        $partner = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->where('id', $record->partner_id)
            ->first(['id', 'company_name', 'country_code', 'preferred_currency']);

        $quotationId = match ($type) {
            'quotations' => $id,
            'proforma_invoices' => $record->quotation_id ?? null,
            'export_orders' => $record->quotation_id ?? null,
        };
        $piId = match ($type) {
            'proforma_invoices' => $id,
            'export_orders' => $record->proforma_invoice_id ?? null,
            default => DB::table('proforma_invoices')->where('tenant_id', $tenantId)->where('quotation_id', $id)->value('id'),
        };
        $orderId = $type === 'export_orders'
            ? $id
            : DB::table('export_orders')
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($quotationId, $piId): void {
                    if ($quotationId) {
                        $q->orWhere('quotation_id', $quotationId);
                    }
                    if ($piId) {
                        $q->orWhere('proforma_invoice_id', $piId);
                    }
                })
                ->value('id');

        $quotation = $quotationId ? DB::table('quotations')->where('tenant_id', $tenantId)->where('id', $quotationId)->first(['id', 'quotation_number', 'status', 'inquiry_id', 'costing_sheet_id']) : null;
        $pi = $piId ? DB::table('proforma_invoices')->where('tenant_id', $tenantId)->where('id', $piId)->first(['id', 'pi_number', 'status']) : null;
        $order = $orderId ? DB::table('export_orders')->where('tenant_id', $tenantId)->where('id', $orderId)->first(['id', 'order_number', 'status', 'total_amount', 'currency_code']) : null;

        $poCount = $orderId ? DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('export_order_id', $orderId)->count() : 0;
        $reservationCount = $orderId ? DB::table('stock_reservations')->where('tenant_id', $tenantId)->where('export_order_id', $orderId)->count() : 0;
        $shipmentCount = $orderId ? DB::table('shipments')->where('tenant_id', $tenantId)->where('export_order_id', $orderId)->count() : 0;
        $invoiceIds = $orderId ? DB::table('commercial_invoices')->where('tenant_id', $tenantId)->where('export_order_id', $orderId)->pluck('id')->all() : [];
        $docCount = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->whereIn('source_id', array_values(array_filter([$id, $orderId, $piId, $quotationId, ...$invoiceIds])))
            ->count();
        $paymentCount = $invoiceIds !== []
            ? DB::table('finance_payment_allocations')->where('tenant_id', $tenantId)->whereIn('commercial_invoice_id', $invoiceIds)->count()
            : 0;
        $realizationCount = $invoiceIds !== []
            ? DB::table('export_realizations')->where('tenant_id', $tenantId)->whereIn('commercial_invoice_id', $invoiceIds)->count()
            : 0;

        $stages = [
            ['key' => 'inquiry', 'label' => 'Customer Inquiry', 'done' => ! empty($quotation->inquiry_id), 'href' => '/commercial'],
            ['key' => 'costing', 'label' => 'Export Costing', 'done' => ! empty($quotation->costing_sheet_id), 'href' => '/costing'],
            ['key' => 'quotation', 'label' => 'Quotation', 'done' => $quotation !== null, 'ref' => $quotation->quotation_number ?? null, 'href' => $quotation ? "/commercial/quotations/{$quotation->id}" : '/documents/create?type=quotation'],
            ['key' => 'proforma', 'label' => 'Proforma Invoice', 'done' => $pi !== null, 'ref' => $pi->pi_number ?? null, 'href' => $pi ? "/commercial/proforma_invoices/{$pi->id}" : '/documents/create?type=proforma_invoice'],
            ['key' => 'order', 'label' => 'Confirmed Order', 'done' => $order !== null, 'ref' => $order->order_number ?? null, 'href' => $order ? "/commercial/export_orders/{$order->id}" : '/commercial'],
            ['key' => 'procurement', 'label' => 'Procurement (PO)', 'done' => $poCount > 0, 'ref' => $poCount > 0 ? "{$poCount} PO(s)" : null, 'href' => '/procurement'],
            ['key' => 'inventory', 'label' => 'Stock Allocation', 'done' => $reservationCount > 0, 'ref' => $reservationCount > 0 ? "{$reservationCount} res." : null, 'href' => '/inventory'],
            ['key' => 'documents', 'label' => 'Shipping Documents', 'done' => $docCount > 0, 'ref' => $docCount > 0 ? "{$docCount} PDF(s)" : null, 'href' => '/documents/shipment-pack'],
            ['key' => 'shipment', 'label' => 'Export Shipment', 'done' => $shipmentCount > 0, 'ref' => $shipmentCount > 0 ? "{$shipmentCount} ship." : null, 'href' => '/shipments'],
            ['key' => 'payment', 'label' => 'Customer Payment', 'done' => $paymentCount > 0, 'ref' => $paymentCount > 0 ? "{$paymentCount} alloc." : null, 'href' => '/finance'],
            ['key' => 'realization', 'label' => 'Export Realization', 'done' => $realizationCount > 0, 'ref' => $realizationCount > 0 ? "{$realizationCount} FIRC" : null, 'href' => '/compliance'],
        ];

        $nextAction = collect($stages)->firstWhere('done', false) ?? $stages[count($stages) - 1];

        return Inertia::render('Commercial/Workspace', [
            'recordType' => $type,
            'recordId' => $id,
            'documentNumber' => (string) ($record->order_number ?? $record->pi_number ?? $record->quotation_number ?? $id),
            'partner' => $partner,
            'stages' => $stages,
            'nextAction' => $nextAction,
        ]);
    }
}
