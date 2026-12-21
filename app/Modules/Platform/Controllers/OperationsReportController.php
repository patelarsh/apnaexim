<?php

declare(strict_types=1);

namespace App\Modules\Platform\Controllers;

use App\Modules\Platform\Services\OperationalReminderService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class OperationsReportController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly OperationalReminderService $reminders,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $today = now('UTC')->toDateString();
        $in60Days = now('UTC')->addDays(60)->toDateString();
        $traceQuery = trim((string) $request->query('batch', ''));

        $kpis = [
            'pending_export_orders' => DB::table('export_orders')->where('tenant_id', $tenantId)->whereNotIn('status', ['closed', 'cancelled'])->count(),
            'upcoming_shipments' => DB::table('shipments')->where('tenant_id', $tenantId)->whereIn('status', ['pending', 'confirmed', 'in_transit'])->count(),
            'delayed_shipments' => DB::table('shipments')->where('tenant_id', $tenantId)->whereNotNull('etd')->where('etd', '<', $today)->whereIn('status', ['pending', 'confirmed'])->count(),
            'open_purchase_orders' => DB::table('purchase_orders')->where('tenant_id', $tenantId)->whereIn('status', ['pending_approval', 'approved', 'partially_received'])->count(),
            'available_inventory_qty' => (string) DB::table('inventory_batches')->where('tenant_id', $tenantId)->sum('available_qty'),
            'reserved_inventory_qty' => (string) DB::table('inventory_batches')->where('tenant_id', $tenantId)->sum('reserved_qty'),
            'quality_held_batches' => DB::table('inventory_batches')->where('tenant_id', $tenantId)->whereIn('quality_status', ['held', 'quarantined', 'rejected'])->count(),
            'expiring_batches_60d' => DB::table('inventory_batches')->where('tenant_id', $tenantId)->whereNotNull('expiry_date')->where('expiry_date', '<=', $in60Days)->where('available_qty', '>', 0)->count(),
        ];

        $valuationSummary = DB::table('inventory_batches as b')
            ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'b.product_id')->on('p.tenant_id', '=', 'b.tenant_id'))
            ->where('b.tenant_id', $tenantId)
            ->select([
                'b.internal_batch_number',
                'p.sku',
                'p.name as product_name',
                'b.available_qty',
                'b.reserved_qty',
                'b.unit_cost_base',
                'b.total_value_base',
                'b.quality_status',
                'b.expiry_date',
            ])
            ->orderByDesc('b.created_at')
            ->limit(100)
            ->get()
            ->all();

        $freightVariance = DB::table('freight_expenses as fe')
            ->leftJoin('shipments as s', fn ($j) => $j->on('s.id', '=', 'fe.shipment_id')->on('s.tenant_id', '=', 'fe.tenant_id'))
            ->where('fe.tenant_id', $tenantId)
            ->select(['s.shipment_number', 'fe.expense_type', 'fe.estimated_amount', 'fe.expense_amount', 'fe.expense_currency'])
            ->orderByDesc('fe.created_at')
            ->limit(50)
            ->get()
            ->all();

        $notifications = DB::table('notifications')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->all();

        $traceResult = null;
        if ($traceQuery !== '') {
            $batch = DB::table('inventory_batches as b')
                ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'b.product_id')->on('p.tenant_id', '=', 'b.tenant_id'))
                ->leftJoin('business_partners as sup', fn ($j) => $j->on('sup.id', '=', 'b.supplier_id')->on('sup.tenant_id', '=', 'b.tenant_id'))
                ->where('b.tenant_id', $tenantId)
                ->where('b.internal_batch_number', 'ilike', "%{$traceQuery}%")
                ->select(['b.*', 'p.name as product_name', 'sup.company_name as supplier_name'])
                ->first();

            if ($batch !== null) {
                $traceResult = [
                    'batch' => $batch,
                    'movements' => DB::table('stock_movements')->where('tenant_id', $tenantId)->where('batch_id', $batch->id)->orderBy('created_at')->get()->all(),
                    'inspections' => DB::table('quality_inspections')->where('tenant_id', $tenantId)->where('batch_id', $batch->id)->get()->all(),
                    'processing' => DB::table('processing_batches')->where('tenant_id', $tenantId)->where(fn ($q) => $q->where('input_batch_id', $batch->id)->orWhere('output_batch_id', $batch->id))->get()->all(),
                ];
            }
        }

        return Inertia::render('Operations/Reports', [
            'kpis' => $kpis,
            'valuationSummary' => $valuationSummary,
            'freightVariance' => $freightVariance,
            'notifications' => $notifications,
            'traceQuery' => $traceQuery,
            'traceResult' => $traceResult,
        ]);
    }

    public function scanReminders(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->reminders->scanAndNotify($tenantId, $request->user()?->id, $request->user()?->email);

        return back()->with('success', 'Operational reminders scanned and updated.');
    }

    public function exportCsv(): HttpResponse
    {
        $tenantId = $this->context->tenantId();
        $rows = DB::table('inventory_batches as b')
            ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'b.product_id')->on('p.tenant_id', '=', 'b.tenant_id'))
            ->where('b.tenant_id', $tenantId)
            ->select(['b.internal_batch_number', 'p.sku', 'p.name', 'b.available_qty', 'b.reserved_qty', 'b.unit_cost_base', 'b.total_value_base', 'b.quality_status'])
            ->get();

        $csv = "Batch Number,SKU,Product,Available Qty,Reserved Qty,Unit Cost,Total Value,QC Status\n";
        foreach ($rows as $r) {
            $csv .= implode(',', [
                $r->internal_batch_number,
                $r->sku ?? '',
                '"'.str_replace('"', '""', (string) ($r->name ?? '')).'"',
                $r->available_qty,
                $r->reserved_qty,
                $r->unit_cost_base,
                $r->total_value_base,
                $r->quality_status,
            ])."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="apnaexim-inventory-valuation.csv"',
        ]);
    }
}
