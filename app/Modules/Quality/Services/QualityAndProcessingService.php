<?php

declare(strict_types=1);

namespace App\Modules\Quality\Services;

use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Modules\Inventory\Services\InventoryService;
use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class QualityAndProcessingService
{
    public function __construct(
        private readonly CommercialWorkflowService $commercial,
        private readonly InventoryService $inventory,
        private readonly AuditLogger $audit,
    ) {}

    public function createParameter(string $tenantId, ?string $userId, string $code, string $name, ?string $unit, string $category = 'physical'): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('quality_parameters')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'code' => strtoupper(trim($code)),
            'name' => $name,
            'unit' => $unit,
            'category' => $category,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('quality.parameter_created', 'quality_parameter', $id, after: ['code' => $code], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $results
     */
    public function recordInspection(string $tenantId, ?string $userId, array $data, array $results): string
    {
        return DB::transaction(function () use ($tenantId, $userId, $data, $results): string {
            $batchId = (string) $data['batch_id'];
            $batch = DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $batchId)->lockForUpdate()->first();
            if (! $batch) {
                throw new InvalidArgumentException('Inventory batch not found.');
            }

            $inspId = (string) Str::uuid7();
            $inspNo = $this->commercial->nextDocNumber($tenantId, 'quality_inspection', 'QC');
            $now = now('UTC');
            $status = (string) ($data['status'] ?? 'pending');

            DB::table('quality_inspections')->insert([
                'id' => $inspId,
                'tenant_id' => $tenantId,
                'inspection_number' => $inspNo,
                'inspection_type' => (string) ($data['inspection_type'] ?? 'incoming'),
                'batch_id' => $batchId,
                'product_id' => $batch->product_id,
                'shipment_id' => $data['shipment_id'] ?? null,
                'grn_id' => $data['grn_id'] ?? null,
                'sampled_by' => $data['sampled_by'] ?? null,
                'sampled_at' => $data['sampled_at'] ?? $now->toDateString(),
                'lab_name' => $data['lab_name'] ?? null,
                'is_external_lab' => (bool) ($data['is_external_lab'] ?? false),
                'coa_reference' => $data['coa_reference'] ?? null,
                'coa_issued_date' => $data['coa_issued_date'] ?? null,
                'status' => $status,
                'authorized_by' => in_array($status, ['approved', 'conditional', 'rejected', 'held', 'quarantined'], true) ? $userId : null,
                'authorized_at' => in_array($status, ['approved', 'conditional', 'rejected', 'held', 'quarantined'], true) ? $now : null,
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($results as $r) {
                $measured = isset($r['measured_value']) && $r['measured_value'] !== '' ? BigDecimal::of((string) $r['measured_value'])->toScale(4, RoundingMode::HalfUp) : null;
                $min = isset($r['spec_min']) && $r['spec_min'] !== '' ? BigDecimal::of((string) $r['spec_min'])->toScale(4, RoundingMode::HalfUp) : null;
                $max = isset($r['spec_max']) && $r['spec_max'] !== '' ? BigDecimal::of((string) $r['spec_max'])->toScale(4, RoundingMode::HalfUp) : null;

                $within = true;
                if ($measured !== null) {
                    if ($min !== null && $measured->isLessThan($min)) {
                        $within = false;
                    }
                    if ($max !== null && $measured->isGreaterThan($max)) {
                        $within = false;
                    }
                }

                DB::table('quality_inspection_results')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'inspection_id' => $inspId,
                    'parameter_id' => $r['parameter_id'] ?? null,
                    'parameter_name' => (string) $r['parameter_name'],
                    'measured_value' => $measured?->__toString(),
                    'measured_text' => $r['measured_text'] ?? null,
                    'unit' => $r['unit'] ?? null,
                    'spec_min' => $min?->__toString(),
                    'spec_max' => $max?->__toString(),
                    'is_within_spec' => $within,
                    'remarks' => $r['remarks'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($status !== 'pending') {
                $this->applyBatchQualityStatus($tenantId, $batchId, $status, $userId);
            }

            $this->audit->record('quality.inspection_recorded', 'quality_inspection', $inspId, after: ['inspection_number' => $inspNo, 'status' => $status, 'batch_id' => $batchId], tenantId: $tenantId, actorUserId: $userId);

            return $inspId;
        });
    }

    public function applyBatchQualityStatus(string $tenantId, string $batchId, string $newStatus, ?string $userId): void
    {
        $batch = DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $batchId)->lockForUpdate()->first();
        if (! $batch) {
            throw new InvalidArgumentException('Batch not found.');
        }

        $avail = BigDecimal::of((string) $batch->available_qty);
        $quar = BigDecimal::of((string) $batch->quarantined_qty);
        $now = now('UTC');

        if (in_array($newStatus, ['quarantined', 'rejected'], true) && $avail->isPositive()) {
            // Move available qty into quarantine so it cannot be reserved or issued
            $quar = $quar->plus($avail)->toScale(4, RoundingMode::HalfUp);
            $avail = BigDecimal::zero()->toScale(4, RoundingMode::HalfUp);
        } elseif ($newStatus === 'approved' && $quar->isPositive()) {
            // Authorized release restores quarantined qty back to available
            $avail = $avail->plus($quar)->toScale(4, RoundingMode::HalfUp);
            $quar = BigDecimal::zero()->toScale(4, RoundingMode::HalfUp);
        }

        DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $batchId)->update([
            'quality_status' => $newStatus,
            'available_qty' => $avail->__toString(),
            'quarantined_qty' => $quar->__toString(),
            'updated_at' => $now,
        ]);

        $this->audit->record('quality.batch_status_changed', 'inventory_batch', $batchId, after: ['quality_status' => $newStatus], tenantId: $tenantId, actorUserId: $userId);
    }

    public function attachCoaFile(string $tenantId, string $inspectionId, ?string $userId, UploadedFile $file): void
    {
        $insp = DB::table('quality_inspections')->where('tenant_id', $tenantId)->where('id', $inspectionId)->first();
        if (! $insp) {
            throw new InvalidArgumentException('Quality inspection not found.');
        }

        $disk = (string) config('documents.storage_disk', 'private');
        $ext = $file->getClientOriginalExtension() ?: 'pdf';
        $path = "tenants/{$tenantId}/quality/{$inspectionId}/".Str::uuid().'.'.$ext;
        Storage::disk($disk)->put($path, (string) file_get_contents((string) $file->getRealPath()));

        DB::table('quality_inspections')->where('tenant_id', $tenantId)->where('id', $inspectionId)->update([
            'attachment_disk' => $disk,
            'attachment_path' => $path,
            'attachment_filename' => $file->getClientOriginalName(),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('quality.coa_attached', 'quality_inspection', $inspectionId, after: ['filename' => $file->getClientOriginalName()], tenantId: $tenantId, actorUserId: $userId);
    }

    /**
     * Phase 3.12 Processing & Packing: transforms an approved input batch into a finished output batch with yield & wastage tracking.
     *
     * @param  array<string, mixed>  $data
     */
    public function processAndPack(string $tenantId, ?string $userId, array $data): string
    {
        $inputQty = BigDecimal::of((string) $data['input_qty'])->toScale(4, RoundingMode::HalfUp);
        $outputQty = BigDecimal::of((string) $data['output_qty'])->toScale(4, RoundingMode::HalfUp);

        if (! $inputQty->isPositive() || $outputQty->isNegative() || $outputQty->isGreaterThan($inputQty)) {
            throw new InvalidArgumentException('Invalid processing quantities: output quantity must be between 0 and input quantity.');
        }

        return DB::transaction(function () use ($tenantId, $userId, $data, $inputQty, $outputQty): string {
            $inputBatchId = (string) $data['input_batch_id'];
            $inputBatch = DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $inputBatchId)->first();
            if (! $inputBatch) {
                throw new InvalidArgumentException('Input batch not found.');
            }

            // Issue input quantity (automatically enforces QC approval & negative inventory check)
            $procId = (string) Str::uuid7();
            $procNo = $this->commercial->nextDocNumber($tenantId, 'processing_batch', 'PROC');
            $this->inventory->issueStock($tenantId, $inputBatchId, $inputQty->__toString(), $userId, false, 'processing_batch', $procId);

            $wastage = $inputQty->minus($outputQty)->toScale(4, RoundingMode::HalfUp);
            $yieldPct = $outputQty->multipliedBy('100')->dividedBy($inputQty, 4, RoundingMode::HalfUp);

            // Preserve total input cost across output batch (effective unit cost adjusts for processing loss)
            $inputTotalCost = $inputQty->multipliedBy((string) $inputBatch->unit_cost_base)->toScale(4, RoundingMode::HalfUp);
            $outputUnitCost = $outputQty->isPositive()
                ? $inputTotalCost->dividedBy($outputQty, 4, RoundingMode::HalfUp)
                : BigDecimal::zero()->toScale(4, RoundingMode::HalfUp);

            $outputBatchId = $this->inventory->receiveBatch($tenantId, $userId, [
                'product_id' => (string) ($data['output_product_id'] ?? $inputBatch->product_id),
                'warehouse_id' => (string) ($data['warehouse_id'] ?? $inputBatch->warehouse_id),
                'parent_batch_id' => $inputBatchId,
                'supplier_batch_number' => $inputBatch->supplier_batch_number,
                'supplier_id' => $inputBatch->supplier_id,
                'grn_id' => $inputBatch->grn_id,
                'country_of_origin' => $inputBatch->country_of_origin,
                'expiry_date' => $inputBatch->expiry_date,
                'quality_status' => 'approved',
                'quantity' => $outputQty->__toString(),
                'unit_cost_base' => $outputUnitCost->__toString(),
                'movement_type' => 'receipt',
                'reference_type' => 'processing_batch',
                'reference_id' => $procId,
                'notes' => "Processed from {$inputBatch->internal_batch_number} ({$data['operation_type']})",
            ]);

            $now = now('UTC');
            DB::table('processing_batches')->insert([
                'id' => $procId,
                'tenant_id' => $tenantId,
                'processing_number' => $procNo,
                'operation_type' => (string) $data['operation_type'],
                'input_batch_id' => $inputBatchId,
                'output_product_id' => (string) ($data['output_product_id'] ?? $inputBatch->product_id),
                'warehouse_id' => (string) ($data['warehouse_id'] ?? $inputBatch->warehouse_id),
                'input_qty' => $inputQty->__toString(),
                'output_qty' => $outputQty->__toString(),
                'wastage_qty' => $wastage->__toString(),
                'yield_percent' => $yieldPct->__toString(),
                'packaging_material_notes' => $data['packaging_material_notes'] ?? null,
                'output_batch_id' => $outputBatchId,
                'export_order_id' => $data['export_order_id'] ?? null,
                'status' => 'completed',
                'processed_by' => $userId,
                'completed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit->record('processing.batch_completed', 'processing_batch', $procId, after: ['processing_number' => $procNo, 'yield_percent' => $yieldPct->__toString(), 'output_batch_id' => $outputBatchId], tenantId: $tenantId, actorUserId: $userId);

            return $procId;
        });
    }
}
