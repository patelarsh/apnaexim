<?php

declare(strict_types=1);

use App\Modules\Inventory\Services\InventoryService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('enforces immutable stock movements at DB level, idempotency, negative stock guard, QC hold guard, FEFO picking, and warehouse transfers', function (): void {
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'inv-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $productId = (string) Str::uuid7();
    DB::table('products')->insert([
        'id' => $productId,
        'tenant_id' => $tenantId,
        'sku' => 'CUM-995',
        'name' => 'Cumin Seeds 99.5%',
        'uom_code' => 'KG',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $inv = app(InventoryService::class);
    $wh1 = $inv->createWarehouse($tenantId, null, ['code' => 'WH-1', 'name' => 'Unjha Main']);
    $wh2 = $inv->createWarehouse($tenantId, null, ['code' => 'WH-2', 'name' => 'Mundra CFS']);

    // 1. Idempotent receipt
    $b1 = $inv->receiveBatch($tenantId, null, [
        'product_id' => $productId,
        'warehouse_id' => $wh1,
        'quantity' => '100',
        'unit_cost_base' => '200',
        'quality_status' => 'held',
        'expiry_date' => '2027-06-01',
        'idempotency_key' => 'rcpt-001',
    ]);
    $b1Dup = $inv->receiveBatch($tenantId, null, [
        'product_id' => $productId,
        'warehouse_id' => $wh1,
        'quantity' => '100',
        'unit_cost_base' => '200',
        'idempotency_key' => 'rcpt-001',
    ]);
    expect($b1Dup)->toBe($b1);

    // 2. Quality-held batch cannot be reserved or issued
    expect(fn () => $inv->reserveStock($tenantId, $b1, '10', null))->toThrow(InvalidArgumentException::class);
    expect(fn () => $inv->issueStock($tenantId, $b1, '10', null))->toThrow(InvalidArgumentException::class);

    // 3. Approved batches with FEFO picking order
    $bLate = $inv->receiveBatch($tenantId, null, [
        'product_id' => $productId,
        'warehouse_id' => $wh1,
        'quantity' => '50',
        'unit_cost_base' => '220',
        'quality_status' => 'approved',
        'expiry_date' => '2027-12-31',
    ]);
    $bEarly = $inv->receiveBatch($tenantId, null, [
        'product_id' => $productId,
        'warehouse_id' => $wh1,
        'quantity' => '40',
        'unit_cost_base' => '210',
        'quality_status' => 'approved',
        'expiry_date' => '2027-03-01',
    ]);

    $fefo = $inv->recommendPickingBatches($tenantId, $productId, 'fefo');
    expect($fefo[0]->id)->toBe($bEarly)
        ->and($fefo[1]->id)->toBe($bLate);

    // 4. Negative inventory blocked
    expect(fn () => $inv->issueStock($tenantId, $bEarly, '41', null))->toThrow(InvalidArgumentException::class);

    // 5. Reserve, issue from reserved, and transfer remaining
    $inv->reserveStock($tenantId, $bEarly, '25', null);
    $inv->issueStock($tenantId, $bEarly, '25', null, fromReserved: true);
    $bTransferred = $inv->transferStock($tenantId, $bEarly, $wh2, '15', null);

    expect(DB::table('inventory_batches')->where('id', $bEarly)->value('available_qty'))->toBe('0.0000')
        ->and(DB::table('inventory_batches')->where('id', $bTransferred)->value('available_qty'))->toBe('15.0000')
        ->and(DB::table('inventory_batches')->where('id', $bTransferred)->value('parent_batch_id'))->toBe($bEarly);

    // 6. Database-level immutability trigger on stock_movements blocks UPDATE and DELETE
    $movId = (string) DB::table('stock_movements')->where('tenant_id', $tenantId)->value('id');
    expect(fn () => DB::table('stock_movements')->where('id', $movId)->update(['quantity' => '999']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('stock_movements')->where('id', $movId)->delete())
        ->toThrow(QueryException::class);
});
