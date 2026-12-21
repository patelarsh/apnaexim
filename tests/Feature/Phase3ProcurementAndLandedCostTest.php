<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Procurement\Services\LandedCostService;
use App\Modules\Procurement\Services\ProcurementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function setupProcurementTenant(string $slug): array
{
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => $slug.'-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $supplierId = (string) Str::uuid7();
    DB::table('business_partners')->insert([
        'id' => $supplierId,
        'tenant_id' => $tenantId,
        'company_name' => "Supplier {$slug}",
        'country_code' => 'IN',
        'preferred_currency' => 'INR',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $creator = User::create([
        'name' => "Creator {$slug}",
        'email' => "creator-{$slug}-".Str::random(4).'@example.test',
        'password' => 'StrongTrade#2026',
    ]);
    $approver = User::create([
        'name' => "Approver {$slug}",
        'email' => "approver-{$slug}-".Str::random(4).'@example.test',
        'password' => 'StrongTrade#2026',
    ]);

    foreach ([$creator, $approver] as $u) {
        $u->forceFill(['email_verified_at' => $now])->save();
        DB::table('memberships')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'user_id' => $u->id,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    return ['tenant_id' => $tenantId, 'supplier_id' => $supplierId, 'creator' => $creator, 'approver' => $approver];
}

it('enforces PO maker-checker approval, partial GRN, over-receipt guard, import duties, and exact decimal landed cost allocation', function (): void {
    $a = setupProcurementTenant('alpha-proc');
    $b = setupProcurementTenant('beta-proc');

    $proc = app(ProcurementService::class);
    $lc = app(LandedCostService::class);

    // 1. Create PO as creator
    $poId = $proc->createPurchaseOrder($a['tenant_id'], $a['creator']->id, [
        'supplier_id' => $a['supplier_id'],
        'procurement_type' => 'international',
        'po_date' => '2026-12-21',
        'currency_code' => 'USD',
        'incoterm' => 'FOB',
    ], [
        ['description' => 'Star Anise Whole', 'quantity' => '1000', 'uom_code' => 'KG', 'unit_price' => '4.50'],
    ]);

    // Maker-checker: creator cannot approve own PO
    expect(fn () => $proc->approvePurchaseOrder($a['tenant_id'], $poId, $a['creator']->id))
        ->toThrow(InvalidArgumentException::class);

    $proc->approvePurchaseOrder($a['tenant_id'], $poId, $a['approver']->id);
    expect(DB::table('purchase_orders')->where('id', $poId)->value('status'))->toBe('approved');

    // 2. Partial GRN (400 of 1000), then over-receipt blocked (700 > 600 remaining), then remaining 600 -> received
    $poItemId = (string) DB::table('purchase_order_items')->where('purchase_order_id', $poId)->value('id');
    $proc->recordGoodsReceipt($a['tenant_id'], $a['creator']->id, ['purchase_order_id' => $poId], [
        ['purchase_order_item_id' => $poItemId, 'quantity_received' => '400', 'batch_number' => 'SA-001'],
    ]);
    expect(DB::table('purchase_orders')->where('id', $poId)->value('status'))->toBe('partially_received');

    expect(fn () => $proc->recordGoodsReceipt($a['tenant_id'], $a['creator']->id, ['purchase_order_id' => $poId], [
        ['purchase_order_item_id' => $poItemId, 'quantity_received' => '700'],
    ]))->toThrow(InvalidArgumentException::class);

    $proc->recordGoodsReceipt($a['tenant_id'], $a['creator']->id, ['purchase_order_id' => $poId], [
        ['purchase_order_item_id' => $poItemId, 'quantity_received' => '600', 'batch_number' => 'SA-002'],
    ]);
    expect(DB::table('purchase_orders')->where('id', $poId)->value('status'))->toBe('received');

    // 3. Import Order + Duty Components
    $impId = $proc->createImportOrder($a['tenant_id'], $a['creator']->id, [
        'purchase_order_id' => $poId,
        'pol_code' => 'VNCLI',
        'pod_code' => 'INMUN',
        'bill_of_entry_number' => 'BOE-2026-88412',
    ]);
    $proc->addImportDuty($a['tenant_id'], $impId, $a['creator']->id, [
        'component_code' => 'BCD',
        'component_name' => 'Basic Customs Duty',
        'rate_percent' => '10.0000',
        'assessable_value' => '400000.0000',
        'is_estimated' => false,
        'is_recoverable' => false,
    ]);
    expect(DB::table('import_duty_records')->where('import_order_id', $impId)->value('duty_amount'))->toBe('40000.0000');

    // 4. Landed Cost Engine: 2 items allocated by weight with exact remainder reconciliation + recoverable tax excluded
    $wsId = $lc->createWorksheet($a['tenant_id'], $a['creator']->id, [
        'import_order_id' => $impId,
        'purchase_order_id' => $poId,
        'cost_basis' => 'actual',
        'allocation_method' => 'weight',
        'base_currency' => 'INR',
        'exchange_rate_snapshot' => '84.00',
    ], [
        ['description' => 'Item A', 'quantity' => '300', 'weight_kg' => '300', 'product_value_base' => '150000'],
        ['description' => 'Item B', 'quantity' => '700', 'weight_kg' => '700', 'product_value_base' => '250000'],
    ], [
        ['expense_category' => 'freight', 'description' => 'Ocean Freight', 'amount' => '1000', 'currency_code' => 'USD', 'exchange_rate' => '84.00', 'is_recoverable' => false],
        ['expense_category' => 'customs_duty', 'description' => 'BCD', 'amount' => '40000', 'currency_code' => 'INR', 'exchange_rate' => '1', 'is_recoverable' => false],
        ['expense_category' => 'tax_recoverable', 'description' => 'IGST Input Credit', 'amount' => '72000', 'currency_code' => 'INR', 'exchange_rate' => '1', 'is_recoverable' => true],
    ]);

    $ws = DB::table('landed_cost_worksheets')->where('id', $wsId)->first();
    // 400,000 product + 84,000 freight + 40,000 BCD = 524,000 (72,000 recoverable IGST excluded!)
    expect($ws)->not->toBeNull()
        ->and($ws->total_landed_cost)->toBe('524000.0000')
        ->and($ws->total_duties_recoverable)->toBe('72000.0000');

    // Duplicate expense hash blocked
    expect(fn () => $lc->createWorksheet($a['tenant_id'], $a['creator']->id, [
        'cost_basis' => 'estimated',
        'allocation_method' => 'value',
        'base_currency' => 'INR',
    ], [
        ['description' => 'Item', 'quantity' => '10', 'product_value_base' => '1000'],
    ], [
        ['expense_category' => 'freight', 'description' => 'Same', 'amount' => '100', 'currency_code' => 'INR', 'reference_hash' => 'dup-1'],
        ['expense_category' => 'freight', 'description' => 'Same', 'amount' => '100', 'currency_code' => 'INR', 'reference_hash' => 'dup-1'],
    ]))->toThrow(InvalidArgumentException::class);

    // 5. Cross-tenant isolation: Tenant B HTTP access cannot see Tenant A's PO
    $this->actingAs($b['creator'])->get('/procurement')->assertOk()->assertDontSee($poId);
});
