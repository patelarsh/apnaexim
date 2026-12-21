<?php

declare(strict_types=1);

use App\Modules\Compliance\Services\EximComplianceService;
use App\Modules\Finance\Services\OperationalFinanceService;
use App\Modules\Finance\Services\RealizationAndProfitabilityService;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Procurement\Services\LandedCostService;
use App\Modules\Procurement\Services\ProcurementService;
use App\Modules\Quality\Services\QualityAndProcessingService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('origintra exim end-to-end spice export workflow reconciles independently across procurement, inventory, quality, finance and realization', function (): void {
    $tenantId = (string) Str::uuid7();
    $makerId = (string) Str::uuid7();
    $checkerId = (string) Str::uuid7();
    $supplierId = (string) Str::uuid7();
    $buyerId = (string) Str::uuid7();
    $productId = (string) Str::uuid7();
    $warehouseId = (string) Str::uuid7();

    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'origintra-pilot', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert([
        ['id' => $makerId, 'name' => 'Origintra Maker', 'email' => 'maker@origintra.example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()],
        ['id' => $checkerId, 'name' => 'Origintra Checker', 'email' => 'checker@origintra.example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('business_partners')->insert([
        ['id' => $supplierId, 'tenant_id' => $tenantId, 'company_name' => 'Unjha Cumin Growers', 'country_code' => 'IN', 'created_at' => now(), 'updated_at' => now()],
        ['id' => $buyerId, 'tenant_id' => $tenantId, 'company_name' => 'Gulf Spice Imports LLC', 'country_code' => 'AE', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('products')->insert(['id' => $productId, 'tenant_id' => $tenantId, 'sku' => 'ORG-CUM-99', 'name' => 'Jeera Singapore 99% Purity', 'hs_code' => '09093129', 'uom_code' => 'KG', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('warehouses')->insert(['id' => $warehouseId, 'tenant_id' => $tenantId, 'code' => 'WH-UNJHA', 'name' => 'Unjha Main Warehouse', 'created_at' => now(), 'updated_at' => now()]);

    app(TenantContext::class)->set($tenantId);

    // 1. Inventory receipt + Quality Inspection + Release
    $inventory = app(InventoryService::class);
    $batchId = $inventory->receiveBatch($tenantId, $makerId, [
        'warehouse_id' => $warehouseId,
        'product_id' => $productId,
        'internal_batch_number' => 'ORG-BATCH-01',
        'quantity' => '1000.0000',
        'unit_cost_base' => '180.0000',
        'quality_status' => 'quality_hold',
        'expiry_date' => '2027-12-31',
    ]);

    $quality = app(QualityAndProcessingService::class);
    $quality->recordInspection($tenantId, $checkerId, [
        'batch_id' => $batchId,
        'inspection_type' => 'incoming',
        'status' => 'approved',
    ], []);
    $quality->applyBatchQualityStatus($tenantId, $batchId, 'approved', $checkerId);

    expect(DB::table('inventory_batches')->where('id', $batchId)->value('quality_status'))->toBe('approved');

    // 2. Export Order + Commercial Invoice (USD 3,500.0000 @ FX 84.000000 = INR 294,000.0000)
    $orderId = (string) Str::uuid7();
    DB::table('export_orders')->insert([
        'id' => $orderId,
        'tenant_id' => $tenantId,
        'partner_id' => $buyerId,
        'order_number' => 'EO-ORG-001',
        'order_date' => '2026-12-21',
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '84.000000',
        'total_amount' => '3500.0000',
        'status' => 'confirmed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $invoiceId = (string) Str::uuid7();
    DB::table('commercial_invoices')->insert([
        'id' => $invoiceId,
        'tenant_id' => $tenantId,
        'partner_id' => $buyerId,
        'export_order_id' => $orderId,
        'invoice_number' => 'CI-ORG-001',
        'invoice_date' => '2026-12-21',
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '84.000000',
        'total_amount' => '3500.0000',
        'status' => 'finalized',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 3. Payment receipt + maker-checker approval + allocation @ FX 84.500000
    // Independent math: 3500 * (84.50 - 84.00) = +1750.0000 INR realized FX gain.
    $finance = app(OperationalFinanceService::class);
    $payId = $finance->recordPayment($tenantId, $makerId, [
        'direction' => 'inbound_receipt',
        'partner_id' => $buyerId,
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '84.500000',
        'amount' => '3500.0000',
        'idempotency_key' => 'org-pay-01',
    ]);
    $finance->approveAndPostPayment($tenantId, $payId, $checkerId);
    $finance->allocatePayment($tenantId, $payId, $checkerId, [
        ['invoice_type' => 'commercial_invoice', 'invoice_id' => $invoiceId, 'allocated_amount' => '3500.0000'],
    ]);

    expect(DB::table('finance_payment_allocations')->where('payment_id', $payId)->value('fx_gain_loss_base'))->toBe('1750.0000');

    // 4. Expense + Export Realization + Profitability
    // Independent math: Revenue INR 294,000 - Expense INR 195,000 + FX Gain 1,750 = INR 100,750.0000
    $realization = app(RealizationAndProfitabilityService::class);
    $realization->recordExpense($tenantId, $makerId, [
        'expense_category' => 'procurement',
        'expense_date' => '2026-12-21',
        'export_order_id' => $orderId,
        'currency_code' => 'INR',
        'exchange_rate_to_base' => '1',
        'actual_amount' => '195000.0000',
        'source_dedup_hash' => 'exp-org-01',
    ]);
    $realId = $realization->recordExportRealization($tenantId, $checkerId, [
        'export_invoice_id' => $invoiceId,
        'shipping_bill_ref' => 'SB-ORG-01',
        'expected_realization_date' => '2027-03-21',
        'realized_amount' => '3500.0000',
        'firc_fira_ref' => 'FIRC-ORG-01',
    ]);
    expect(DB::table('export_realizations')->where('id', $realId)->value('status'))->toBe('realized');

    $profit = $realization->computeOrderProfitability($tenantId, $orderId);
    expect($profit['net_contribution_base'])->toBe('100750.0000');

    // 5. Compliance registration
    $compliance = app(EximComplianceService::class);
    $regId = $compliance->recordRegistration($tenantId, $checkerId, [
        'registration_type' => 'SPICES_BOARD_CRES',
        'registration_number' => 'CRES-ORG-2026-01',
        'issuing_authority' => 'Spices Board India',
        'expiry_date' => '2027-01-01',
    ]);
    expect($regId)->not->toBeEmpty();
});

test('import landed cost allocation distributes duties accurately to the last paisa', function (): void {
    $tenantId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    $supplierId = (string) Str::uuid7();
    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'imp-pilot', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'Importer', 'email' => 'imp@origintra.example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('business_partners')->insert(['id' => $supplierId, 'tenant_id' => $tenantId, 'company_name' => 'Vietnam Cassia Co', 'country_code' => 'VN', 'created_at' => now(), 'updated_at' => now()]);
    app(TenantContext::class)->set($tenantId);

    $poId = (string) Str::uuid7();
    DB::table('purchase_orders')->insert([
        'id' => $poId,
        'tenant_id' => $tenantId,
        'po_number' => 'PO-IMP-01',
        'supplier_id' => $supplierId,
        'po_date' => '2026-12-21',
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '84.000000',
        'incoterm' => 'CIF',
        'total_amount' => '1000.0000',
        'status' => 'approved',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $proc = app(ProcurementService::class);
    $ioId = $proc->createImportOrder($tenantId, $userId, ['purchase_order_id' => $poId]);

    $landed = app(LandedCostService::class);
    $wsId = $landed->createWorksheet(
        $tenantId,
        $userId,
        ['import_order_id' => $ioId, 'allocation_method' => 'value', 'exchange_rate_snapshot' => '1.000000'],
        [
            ['product_id' => null, 'quantity' => '1', 'weight_kg' => '10', 'volume_cbm' => '1', 'product_value_base' => '100.0000'],
            ['product_id' => null, 'quantity' => '2', 'weight_kg' => '20', 'volume_cbm' => '2', 'product_value_base' => '200.0000'],
        ],
        [
            ['expense_category' => 'customs_duty', 'description' => 'Basic Customs Duty', 'amount' => '100.0000', 'exchange_rate' => '1.000000', 'is_recoverable' => false],
        ],
    );

    // Independent math: product_value_base (100+200=300) + customs_duty (100) = 400.0000 exact!
    $allocatedSum = DB::table('landed_cost_allocations')->where('worksheet_id', $wsId)->sum('allocated_overhead_base');
    expect((string) number_format((float) $allocatedSum, 4, '.', ''))->toBe('100.0000');
});
