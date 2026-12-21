<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Controllers;

use App\Modules\Inventory\Services\InventoryService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class InventoryController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly InventoryService $inventory,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $tab = (string) $request->query('tab', 'batches');

        $warehouses = DB::table('warehouses')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get()
            ->all();

        $batches = DB::table('inventory_batches as b')
            ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'b.product_id')->on('p.tenant_id', '=', 'b.tenant_id'))
            ->leftJoin('warehouses as w', fn ($j) => $j->on('w.id', '=', 'b.warehouse_id')->on('w.tenant_id', '=', 'b.tenant_id'))
            ->where('b.tenant_id', $tenantId)
            ->select(['b.*', 'p.name as product_name', 'p.sku as product_sku', 'w.name as warehouse_name'])
            ->orderByDesc('b.created_at')
            ->limit(100)
            ->get()
            ->all();

        $movements = DB::table('stock_movements as m')
            ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'm.product_id')->on('p.tenant_id', '=', 'm.tenant_id'))
            ->leftJoin('inventory_batches as b', fn ($j) => $j->on('b.id', '=', 'm.batch_id')->on('b.tenant_id', '=', 'm.tenant_id'))
            ->where('m.tenant_id', $tenantId)
            ->select(['m.*', 'p.name as product_name', 'b.internal_batch_number'])
            ->orderByDesc('m.created_at')
            ->limit(100)
            ->get()
            ->all();

        $valuationLogs = DB::table('inventory_valuation_logs as v')
            ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'v.product_id')->on('p.tenant_id', '=', 'v.tenant_id'))
            ->where('v.tenant_id', $tenantId)
            ->select(['v.*', 'p.name as product_name'])
            ->orderByDesc('v.created_at')
            ->limit(100)
            ->get()
            ->all();

        $products = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name'])
            ->all();

        return Inertia::render('Inventory/Index', [
            'tab' => $tab,
            'warehouses' => $warehouses,
            'batches' => $batches,
            'movements' => $movements,
            'valuationLogs' => $valuationLogs,
            'products' => $products,
        ]);
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_code' => ['required', 'string', 'size:2'],
        ]);

        $this->inventory->createWarehouse($tenantId, $request->user()?->id, $validated);

        return redirect('/inventory?tab=warehouses')->with('success', 'Warehouse created.');
    }

    public function receiveBatch(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'product_id' => ['required', 'uuid'],
            'warehouse_id' => ['required', 'uuid'],
            'supplier_batch_number' => ['nullable', 'string', 'max:64'],
            'expiry_date' => ['nullable', 'date'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
            'unit_cost_base' => ['required', 'numeric', 'min:0'],
            'quality_status' => ['nullable', 'in:pending_inspection,approved'],
        ]);

        try {
            $this->inventory->receiveBatch($tenantId, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect('/inventory?tab=batches')->with('success', 'Inventory batch received into ledger.');
    }

    public function transferBatch(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'to_warehouse_id' => ['required', 'uuid'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
        ]);

        try {
            $this->inventory->transferStock($tenantId, $id, $validated['to_warehouse_id'], (string) $validated['quantity'], $request->user()?->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['transfer' => $e->getMessage()]);
        }

        return redirect('/inventory?tab=movements')->with('success', 'Stock transferred between warehouses.');
    }
}
