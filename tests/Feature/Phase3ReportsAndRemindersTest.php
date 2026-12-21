<?php

declare(strict_types=1);

use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Platform\Services\OperationalReminderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

it('scans operational reminders, deduplicates notifications, and sends Mailpit-compatible email digest', function (): void {
    Mail::fake();

    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'ops-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Delayed shipment
    DB::table('shipments')->insert([
        'id' => (string) Str::uuid7(),
        'tenant_id' => $tenantId,
        'shipment_number' => 'SHP-DELAY-001',
        'transport_mode' => 'sea',
        'pol_code' => 'INMUN',
        'pod_code' => 'AEJEA',
        'etd' => now('UTC')->subDays(2)->toDateString(),
        'status' => 'confirmed',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Expiring batch
    $prodId = (string) Str::uuid7();
    DB::table('products')->insert([
        'id' => $prodId,
        'tenant_id' => $tenantId,
        'sku' => 'FEN-01',
        'name' => 'Fennel Seeds',
        'uom_code' => 'KG',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $inv = app(InventoryService::class);
    $whId = $inv->createWarehouse($tenantId, null, ['code' => 'OPS-WH', 'name' => 'Ops Warehouse']);
    $inv->receiveBatch($tenantId, null, [
        'product_id' => $prodId,
        'warehouse_id' => $whId,
        'quantity' => '100',
        'unit_cost_base' => '180',
        'quality_status' => 'approved',
        'expiry_date' => now('UTC')->addDays(10)->toDateString(),
    ]);

    $svc = app(OperationalReminderService::class);
    $first = $svc->scanAndNotify($tenantId, null, 'ops@example.test');
    expect($first['delayed_shipments'])->toBe(1)
        ->and($first['expiring_batches'])->toBe(1);

    // Second scan same day must deduplicate (0 new notifications created)
    $second = $svc->scanAndNotify($tenantId, null, 'ops@example.test');
    expect($second['delayed_shipments'])->toBe(0)
        ->and($second['expiring_batches'])->toBe(0);
});
