<?php

declare(strict_types=1);

use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Quality\Services\QualityAndProcessingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('enforces quality quarantine, authorized release, processing yield/wastage, and forward-backward batch traceability', function (): void {
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'qc-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $productId = (string) Str::uuid7();
    DB::table('products')->insert([
        'id' => $productId,
        'tenant_id' => $tenantId,
        'sku' => 'TUR-35',
        'name' => 'Turmeric Finger Salem',
        'uom_code' => 'KG',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $inv = app(InventoryService::class);
    $qc = app(QualityAndProcessingService::class);

    $whId = $inv->createWarehouse($tenantId, null, ['code' => 'QC-WH', 'name' => 'Erode Godown']);
    $batchId = $inv->receiveBatch($tenantId, null, [
        'product_id' => $productId,
        'warehouse_id' => $whId,
        'quantity' => '200',
        'unit_cost_base' => '150',
        'quality_status' => 'pending_inspection',
    ]);

    // 1. Inspection places batch into quarantine -> available_qty becomes 0, quarantined_qty becomes 200
    $qc->recordInspection($tenantId, null, [
        'batch_id' => $batchId,
        'inspection_type' => 'incoming',
        'status' => 'quarantined',
        'lab_name' => 'Spices Board Accredited Lab',
        'is_external_lab' => true,
        'coa_reference' => 'COA-2026-991',
    ], [
        ['parameter_name' => 'Moisture', 'measured_value' => '12.4', 'unit' => '%', 'spec_max' => '10.0'],
    ]);

    $b = DB::table('inventory_batches')->where('id', $batchId)->first();
    expect($b->quality_status)->toBe('quarantined')
        ->and($b->available_qty)->toBe('0.0000')
        ->and($b->quarantined_qty)->toBe('200.0000');

    // Processing blocked while quarantined
    expect(fn () => $qc->processAndPack($tenantId, null, [
        'operation_type' => 'cleaning',
        'input_batch_id' => $batchId,
        'input_qty' => '100',
        'output_qty' => '95',
    ]))->toThrow(InvalidArgumentException::class);

    // 2. Authorized release restores available_qty = 200
    $qc->applyBatchQualityStatus($tenantId, $batchId, 'approved', null);
    $bReleased = DB::table('inventory_batches')->where('id', $batchId)->first();
    expect($bReleased->quality_status)->toBe('approved')
        ->and($bReleased->available_qty)->toBe('200.0000');

    // 3. Process & pack 200 -> 190 (10 kg wastage, 95% yield, output unit cost = 30000/190 = 157.8947)
    $procId = $qc->processAndPack($tenantId, null, [
        'operation_type' => 'cleaning',
        'input_batch_id' => $batchId,
        'input_qty' => '200',
        'output_qty' => '190',
        'packaging_material_notes' => '25 kg PP bags',
    ]);

    $proc = DB::table('processing_batches')->where('id', $procId)->first();
    expect($proc)->not->toBeNull()
        ->and($proc->wastage_qty)->toBe('10.0000')
        ->and($proc->yield_percent)->toBe('95.0000');

    $outBatch = DB::table('inventory_batches')->where('id', $proc->output_batch_id)->first();
    expect($outBatch)->not->toBeNull()
        ->and($outBatch->parent_batch_id)->toBe($batchId)
        ->and($outBatch->available_qty)->toBe('190.0000')
        ->and($outBatch->unit_cost_base)->toBe('157.8947');
});
