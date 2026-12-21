<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Procurement\Services\LandedCostService;
use App\Modules\Procurement\Services\ProcurementService;
use App\Modules\Quality\Services\QualityAndProcessingService;
use App\Modules\Shipments\Services\ShipmentDocumentService;
use App\Modules\Shipments\Services\ShipmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Isolated synthetic local demonstration seeder for Phase 3 Export, Import, and Traceability workflows.
 * NEVER invoked by production DatabaseSeeder.
 */
final class Phase3DemoSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = DB::table('tenants')->orderBy('created_at')->first();
        if ($tenant === null) {
            return;
        }
        $tenantId = (string) $tenant->id;
        $now = now('UTC');

        $product = DB::table('products')->where('tenant_id', $tenantId)->first();
        if ($product === null) {
            $productId = (string) Str::uuid7();
            DB::table('products')->insert([
                'id' => $productId,
                'tenant_id' => $tenantId,
                'sku' => 'DEMO-CUM-995',
                'name' => 'Unjha Cumin Seeds Machine Clean 99.5%',
                'hs_code' => '09093129',
                'uom_code' => 'KG',
                'purchase_price' => '210.0000',
                'selling_price' => '3.1500',
                'currency_code' => 'USD',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $productId = (string) $product->id;
        }

        $supplierId = (string) Str::uuid7();
        DB::table('business_partners')->insert([
            'id' => $supplierId,
            'tenant_id' => $tenantId,
            'company_name' => 'Synthetic Demo Spice Agro Traders',
            'country_code' => 'IN',
            'preferred_currency' => 'INR',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $proc = app(ProcurementService::class);
        $lc = app(LandedCostService::class);
        $inv = app(InventoryService::class);
        $qc = app(QualityAndProcessingService::class);
        $ship = app(ShipmentService::class);
        $shipDocs = app(ShipmentDocumentService::class);

        $whId = $inv->createWarehouse($tenantId, null, ['code' => 'DEMO-WH-'.Str::random(4), 'name' => 'Unjha Synthetic Demo Warehouse', 'city' => 'Unjha']);

        // 1. Export Supply & Quality Traceability Flow
        $poId = $proc->createPurchaseOrder($tenantId, null, [
            'supplier_id' => $supplierId,
            'procurement_type' => 'domestic',
            'po_date' => $now->toDateString(),
            'currency_code' => 'INR',
            'incoterm' => 'EXW',
        ], [['product_id' => $productId, 'description' => 'Raw Cumin Seed Lot (Synthetic Demo)', 'quantity' => '1000', 'uom_code' => 'KG', 'unit_price' => '200']]);

        DB::table('purchase_orders')->where('id', $poId)->update(['status' => 'approved', 'approved_at' => $now]);
        $poItemId = (string) DB::table('purchase_order_items')->where('purchase_order_id', $poId)->value('id');
        $grnId = $proc->recordGoodsReceipt($tenantId, null, ['purchase_order_id' => $poId, 'warehouse_id' => $whId], [
            ['purchase_order_item_id' => $poItemId, 'quantity_received' => '1000', 'batch_number' => 'SUP-CUM-01'],
        ]);

        $rawBatchId = $inv->receiveBatch($tenantId, null, [
            'product_id' => $productId,
            'warehouse_id' => $whId,
            'supplier_id' => $supplierId,
            'grn_id' => $grnId,
            'supplier_batch_number' => 'SUP-CUM-01',
            'quantity' => '1000',
            'unit_cost_base' => '200',
            'quality_status' => 'pending_inspection',
            'expiry_date' => now('UTC')->addMonths(12)->toDateString(),
        ]);

        $qc->recordInspection($tenantId, null, [
            'batch_id' => $rawBatchId,
            'inspection_type' => 'incoming',
            'status' => 'approved',
            'lab_name' => 'Demo QC Lab',
            'coa_reference' => 'DEMO-COA-001',
        ], [['parameter_name' => 'Moisture', 'measured_value' => '8.1', 'unit' => '%', 'spec_max' => '9.0']]);

        $qc->processAndPack($tenantId, null, [
            'operation_type' => 'cleaning',
            'input_batch_id' => $rawBatchId,
            'input_qty' => '1000',
            'output_qty' => '970',
            'packaging_material_notes' => '25 kg PP woven bags',
        ]);

        $shipmentId = $ship->createShipment($tenantId, null, [
            'transport_mode' => 'sea',
            'pol_code' => 'INMUN',
            'pod_code' => 'AEJEA',
            'vessel_name' => 'SYNTHETIC DEMO VESSEL',
            'voyage_number' => 'D001',
            'etd' => now('UTC')->addDays(5)->toDateString(),
            'eta' => now('UTC')->addDays(12)->toDateString(),
        ]);
        $shipDocs->initializeChecklist($tenantId, $shipmentId, 'sea');
        $ship->allocateContainer($tenantId, $shipmentId, null, [
            'container_number' => 'CSQU3054383',
            'seal_number' => 'DEMO-SL-01',
            'container_type' => 'GP',
            'container_size' => '20',
            'tare_weight_kg' => '2200',
            'max_gross_weight_kg' => '30480',
            'max_payload_kg' => '28280',
            'cargo_weight_kg' => '970',
            'cbm' => '2.4',
        ]);

        // 2. Import + Landed Cost Demo
        $impPoId = $proc->createPurchaseOrder($tenantId, null, [
            'supplier_id' => $supplierId,
            'procurement_type' => 'international',
            'po_date' => $now->toDateString(),
            'currency_code' => 'USD',
            'incoterm' => 'FOB',
        ], [['product_id' => $productId, 'description' => 'Imported Cassia Demo Lot', 'quantity' => '500', 'uom_code' => 'KG', 'unit_price' => '3.20']]);
        DB::table('purchase_orders')->where('id', $impPoId)->update(['status' => 'approved', 'approved_at' => $now]);

        $impId = $proc->createImportOrder($tenantId, null, ['purchase_order_id' => $impPoId, 'pol_code' => 'VNCLI', 'pod_code' => 'INMUN', 'bill_of_entry_number' => 'DEMO-BOE-001']);
        $proc->addImportDuty($tenantId, $impId, null, ['component_code' => 'BCD', 'component_name' => 'Basic Customs Duty', 'rate_percent' => '10', 'assessable_value' => '135000', 'is_estimated' => true, 'is_recoverable' => false]);
        $lc->createWorksheet($tenantId, null, [
            'import_order_id' => $impId,
            'purchase_order_id' => $impPoId,
            'cost_basis' => 'estimated',
            'allocation_method' => 'weight',
            'base_currency' => 'INR',
            'exchange_rate_snapshot' => '84.50',
        ], [['description' => 'Imported Cassia Demo Lot', 'quantity' => '500', 'weight_kg' => '500', 'product_value_base' => '135200']], [
            ['expense_category' => 'freight', 'description' => 'Ocean Freight', 'amount' => '600', 'currency_code' => 'USD', 'exchange_rate' => '84.50', 'is_recoverable' => false],
            ['expense_category' => 'customs_duty', 'description' => 'BCD', 'amount' => '13500', 'currency_code' => 'INR', 'exchange_rate' => '1', 'is_recoverable' => false],
        ]);
    }
}
