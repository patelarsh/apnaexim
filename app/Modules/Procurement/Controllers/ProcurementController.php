<?php

declare(strict_types=1);

namespace App\Modules\Procurement\Controllers;

use App\Modules\Procurement\Services\LandedCostService;
use App\Modules\Procurement\Services\ProcurementService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class ProcurementController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly ProcurementService $procurement,
        private readonly LandedCostService $landedCost,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $tab = (string) $request->query('tab', 'purchase_orders');

        $requisitions = DB::table('purchase_requisitions')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->all();

        $purchaseOrders = DB::table('purchase_orders as po')
            ->leftJoin('business_partners as bp', fn ($j) => $j->on('bp.id', '=', 'po.supplier_id')->on('bp.tenant_id', '=', 'po.tenant_id'))
            ->where('po.tenant_id', $tenantId)
            ->select(['po.*', 'bp.company_name as supplier_name'])
            ->orderByDesc('po.created_at')
            ->limit(50)
            ->get()
            ->all();

        $poItems = DB::table('purchase_order_items')
            ->where('tenant_id', $tenantId)
            ->whereRaw('received_quantity < quantity')
            ->get(['id', 'purchase_order_id', 'description', 'quantity', 'received_quantity', 'unit_price'])
            ->all();

        $grns = DB::table('goods_receipt_notes as g')
            ->leftJoin('purchase_orders as po', fn ($j) => $j->on('po.id', '=', 'g.purchase_order_id')->on('po.tenant_id', '=', 'g.tenant_id'))
            ->where('g.tenant_id', $tenantId)
            ->select(['g.*', 'po.po_number'])
            ->orderByDesc('g.created_at')
            ->limit(50)
            ->get()
            ->all();

        $importOrders = DB::table('import_orders as imp')
            ->leftJoin('business_partners as bp', fn ($j) => $j->on('bp.id', '=', 'imp.supplier_id')->on('bp.tenant_id', '=', 'imp.tenant_id'))
            ->leftJoin('purchase_orders as po', fn ($j) => $j->on('po.id', '=', 'imp.purchase_order_id')->on('po.tenant_id', '=', 'imp.tenant_id'))
            ->where('imp.tenant_id', $tenantId)
            ->select(['imp.*', 'bp.company_name as supplier_name', 'po.po_number'])
            ->orderByDesc('imp.created_at')
            ->limit(50)
            ->get()
            ->all();

        $worksheets = DB::table('landed_cost_worksheets')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->all();

        $suppliers = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'country_code', 'preferred_currency'])
            ->all();

        $products = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'hs_code', 'uom_code', 'purchase_price', 'currency_code'])
            ->all();

        return Inertia::render('Procurement/Index', [
            'tab' => $tab,
            'requisitions' => $requisitions,
            'purchaseOrders' => $purchaseOrders,
            'openPoItems' => $poItems,
            'grns' => $grns,
            'importOrders' => $importOrders,
            'worksheets' => $worksheets,
            'suppliers' => $suppliers,
            'products' => $products,
        ]);
    }

    public function storeRequisition(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'procurement_type' => ['required', 'in:domestic,international'],
            'required_by_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'uuid'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.uom_code' => ['required', 'string', 'max:16'],
            'items.*.target_unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->procurement->createRequisition($tenantId, $request->user()?->id, $validated, $validated['items']);

        return redirect('/procurement?tab=requisitions')->with('success', 'Purchase requisition created.');
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'supplier_id' => ['required', 'uuid'],
            'procurement_type' => ['required', 'in:domestic,international'],
            'po_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'currency_code' => ['required', 'string', 'size:3'],
            'incoterm' => ['required', 'string', 'max:16'],
            'payment_terms' => ['nullable', 'string', 'max:160'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'uuid'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.uom_code' => ['required', 'string', 'max:16'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $this->procurement->createPurchaseOrder($tenantId, $request->user()?->id, $validated, $validated['items']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['po' => $e->getMessage()]);
        }

        return redirect('/procurement?tab=purchase_orders')->with('success', 'Purchase order created and submitted for approval.');
    }

    public function approvePurchaseOrder(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;

        try {
            $this->procurement->approvePurchaseOrder($tenantId, $id, $userId);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['po' => $e->getMessage()]);
        }

        return back()->with('success', 'Purchase order approved.');
    }

    public function storeGrn(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'purchase_order_id' => ['required', 'uuid'],
            'receipt_date' => ['required', 'date'],
            'supplier_challan_ref' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'uuid'],
            'items.*.quantity_received' => ['required', 'numeric', 'min:0.0001'],
            'items.*.quantity_accepted' => ['nullable', 'numeric', 'min:0'],
            'items.*.batch_number' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $this->procurement->recordGoodsReceipt($tenantId, $request->user()?->id, $validated, $validated['items']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grn' => $e->getMessage()]);
        }

        return redirect('/procurement?tab=grn')->with('success', 'Goods receipt note posted.');
    }

    public function storeImportOrder(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'purchase_order_id' => ['required', 'uuid'],
            'pol_code' => ['nullable', 'string', 'max:48'],
            'pod_code' => ['nullable', 'string', 'max:48'],
            'bl_awb_number' => ['nullable', 'string', 'max:64'],
            'bill_of_entry_number' => ['nullable', 'string', 'max:64'],
            'bill_of_entry_date' => ['nullable', 'date'],
            'import_license_ref' => ['nullable', 'string', 'max:80'],
            'etd' => ['nullable', 'date'],
            'eta' => ['nullable', 'date'],
        ]);

        try {
            $this->procurement->createImportOrder($tenantId, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['import_order' => $e->getMessage()]);
        }

        return redirect('/procurement?tab=imports')->with('success', 'Import order created.');
    }

    public function storeImportDuty(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'component_code' => ['required', 'string', 'max:32'],
            'component_name' => ['required', 'string', 'max:120'],
            'rate_percent' => ['required', 'numeric', 'min:0'],
            'assessable_value' => ['required', 'numeric', 'min:0'],
            'duty_amount' => ['nullable', 'numeric', 'min:0'],
            'currency_code' => ['required', 'string', 'size:3'],
            'is_estimated' => ['required', 'boolean'],
            'is_recoverable' => ['required', 'boolean'],
        ]);

        $this->procurement->addImportDuty($tenantId, $id, $request->user()?->id, $validated);

        return back()->with('success', 'Import duty component recorded.');
    }

    public function storeLandedCost(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'import_order_id' => ['nullable', 'uuid'],
            'purchase_order_id' => ['nullable', 'uuid'],
            'cost_basis' => ['required', 'in:estimated,actual'],
            'allocation_method' => ['required', 'in:quantity,weight,volume,value'],
            'base_currency' => ['required', 'string', 'size:3'],
            'exchange_rate_snapshot' => ['required', 'numeric', 'min:0.000001'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'items.*.product_value_base' => ['required', 'numeric', 'min:0'],
            'expenses' => ['nullable', 'array'],
            'expenses.*.expense_category' => ['required', 'string', 'max:48'],
            'expenses.*.description' => ['required', 'string', 'max:255'],
            'expenses.*.amount' => ['required', 'numeric', 'min:0'],
            'expenses.*.currency_code' => ['required', 'string', 'size:3'],
            'expenses.*.exchange_rate' => ['nullable', 'numeric', 'min:0.000001'],
            'expenses.*.is_recoverable' => ['nullable', 'boolean'],
        ]);

        try {
            $this->landedCost->createWorksheet(
                $tenantId,
                $request->user()?->id,
                $validated,
                $validated['items'],
                $validated['expenses'] ?? [],
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['landed_cost' => $e->getMessage()]);
        }

        return redirect('/procurement?tab=landed_cost')->with('success', 'Landed cost worksheet calculated and saved.');
    }
}
