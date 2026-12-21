<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class InventoryService
{
    /** @var list<string> */
    public const BLOCKED_QC_STATUSES = ['held', 'quarantined', 'rejected'];

    public function __construct(
        private readonly CommercialWorkflowService $commercial,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createWarehouse(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('warehouses')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'branch_id' => $data['branch_id'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => (string) $data['name'],
            'city' => $data['city'] ?? null,
            'country_code' => strtoupper((string) ($data['country_code'] ?? 'IN')),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('inventory.warehouse_created', 'warehouse', $id, after: ['code' => $data['code']], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function receiveBatch(string $tenantId, ?string $userId, array $data): string
    {
        $idempotencyKey = isset($data['idempotency_key']) ? (string) $data['idempotency_key'] : null;

        return DB::transaction(function () use ($tenantId, $userId, $data, $idempotencyKey): string {
            if ($idempotencyKey !== null) {
                $existing = DB::table('stock_movements')
                    ->where('tenant_id', $tenantId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return (string) $existing->batch_id;
                }
            }

            $qty = BigDecimal::of((string) $data['quantity'])->toScale(4, RoundingMode::HalfUp);
            if (! $qty->isPositive()) {
                throw new InvalidArgumentException('Receipt quantity must be positive.');
            }

            $unitCost = BigDecimal::of((string) ($data['unit_cost_base'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
            $totalCost = $qty->multipliedBy($unitCost)->toScale(4, RoundingMode::HalfUp);
            $batchId = (string) Str::uuid7();
            $batchNo = ! empty($data['internal_batch_number'])
                ? (string) $data['internal_batch_number']
                : $this->commercial->nextDocNumber($tenantId, 'inventory_batch', 'BAT');
            $movNo = $this->commercial->nextDocNumber($tenantId, 'stock_movement', 'MOV');
            $now = now('UTC');

            DB::table('inventory_batches')->insert([
                'id' => $batchId,
                'tenant_id' => $tenantId,
                'product_id' => (string) $data['product_id'],
                'warehouse_id' => (string) $data['warehouse_id'],
                'location_id' => $data['location_id'] ?? null,
                'internal_batch_number' => $batchNo,
                'supplier_batch_number' => $data['supplier_batch_number'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'grn_id' => $data['grn_id'] ?? null,
                'parent_batch_id' => $data['parent_batch_id'] ?? null,
                'country_of_origin' => (string) ($data['country_of_origin'] ?? 'India'),
                'manufacturing_date' => $data['manufacturing_date'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'quality_status' => (string) ($data['quality_status'] ?? 'pending_inspection'),
                'available_qty' => $qty->__toString(),
                'reserved_qty' => '0.0000',
                'unit_cost_base' => $unitCost->__toString(),
                'total_value_base' => $totalCost->__toString(),
                'valuation_method' => (string) ($data['valuation_method'] ?? 'weighted_average'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('stock_movements')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'movement_number' => $movNo,
                'movement_type' => (string) ($data['movement_type'] ?? 'receipt'),
                'product_id' => (string) $data['product_id'],
                'batch_id' => $batchId,
                'warehouse_id' => (string) $data['warehouse_id'],
                'location_id' => $data['location_id'] ?? null,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'quantity' => $qty->__toString(),
                'unit_cost_base' => $unitCost->__toString(),
                'total_cost_base' => $totalCost->__toString(),
                'running_qty_after' => $qty->__toString(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'created_at' => $now,
            ]);

            DB::table('inventory_valuation_logs')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'product_id' => (string) $data['product_id'],
                'batch_id' => $batchId,
                'event_type' => 'receipt',
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'qty_delta' => $qty->__toString(),
                'old_unit_cost' => '0.0000',
                'new_unit_cost' => $unitCost->__toString(),
                'cogs_amount' => '0.0000',
                'authorized_by' => $userId,
                'reason' => 'Initial batch receipt',
                'created_at' => $now,
            ]);

            $this->audit->record('inventory.batch_received', 'inventory_batch', $batchId, after: ['batch_number' => $batchNo, 'qty' => $qty->__toString()], tenantId: $tenantId, actorUserId: $userId);

            return $batchId;
        });
    }

    public function reserveStock(
        string $tenantId,
        string $batchId,
        string $quantity,
        ?string $userId,
        ?string $exportOrderId = null,
        ?string $shipmentId = null,
    ): string {
        $qty = BigDecimal::of($quantity)->toScale(4, RoundingMode::HalfUp);
        if (! $qty->isPositive()) {
            throw new InvalidArgumentException('Reservation quantity must be positive.');
        }

        return DB::transaction(function () use ($tenantId, $batchId, $qty, $userId, $exportOrderId, $shipmentId): string {
            $batch = DB::table('inventory_batches')
                ->where('tenant_id', $tenantId)
                ->where('id', $batchId)
                ->lockForUpdate()
                ->first();

            if (! $batch) {
                throw new InvalidArgumentException('Inventory batch not found.');
            }
            if (in_array($batch->quality_status, self::BLOCKED_QC_STATUSES, true)) {
                throw new InvalidArgumentException("Cannot reserve stock from quality-{$batch->quality_status} batch {$batch->internal_batch_number}.");
            }

            $avail = BigDecimal::of((string) $batch->available_qty);
            if ($qty->isGreaterThan($avail)) {
                throw new InvalidArgumentException("Insufficient available stock on batch {$batch->internal_batch_number} (available: {$avail}, requested: {$qty}).");
            }

            $newAvail = $avail->minus($qty)->toScale(4, RoundingMode::HalfUp);
            $newRes = BigDecimal::of((string) $batch->reserved_qty)->plus($qty)->toScale(4, RoundingMode::HalfUp);
            $now = now('UTC');

            DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $batchId)->update([
                'available_qty' => $newAvail->__toString(),
                'reserved_qty' => $newRes->__toString(),
                'updated_at' => $now,
            ]);

            $resId = (string) Str::uuid7();
            DB::table('stock_reservations')->insert([
                'id' => $resId,
                'tenant_id' => $tenantId,
                'export_order_id' => $exportOrderId,
                'shipment_id' => $shipmentId,
                'batch_id' => $batchId,
                'product_id' => $batch->product_id,
                'warehouse_id' => $batch->warehouse_id,
                'reserved_qty' => $qty->__toString(),
                'fulfilled_qty' => '0.0000',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $movNo = $this->commercial->nextDocNumber($tenantId, 'stock_movement', 'MOV');
            DB::table('stock_movements')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'movement_number' => $movNo,
                'movement_type' => 'reservation',
                'product_id' => $batch->product_id,
                'batch_id' => $batchId,
                'warehouse_id' => $batch->warehouse_id,
                'reference_type' => $exportOrderId ? 'export_order' : 'reservation',
                'reference_id' => $exportOrderId ?? $resId,
                'quantity' => $qty->__toString(),
                'unit_cost_base' => $batch->unit_cost_base,
                'total_cost_base' => $qty->multipliedBy((string) $batch->unit_cost_base)->toScale(4, RoundingMode::HalfUp)->__toString(),
                'running_qty_after' => $newAvail->__toString(),
                'created_by' => $userId,
                'created_at' => $now,
            ]);

            $this->audit->record('inventory.stock_reserved', 'stock_reservation', $resId, after: ['batch_id' => $batchId, 'qty' => $qty->__toString()], tenantId: $tenantId, actorUserId: $userId);

            return $resId;
        });
    }

    public function issueStock(
        string $tenantId,
        string $batchId,
        string $quantity,
        ?string $userId,
        bool $fromReserved = false,
        ?string $referenceType = null,
        ?string $referenceId = null,
    ): string {
        $qty = BigDecimal::of($quantity)->toScale(4, RoundingMode::HalfUp);
        if (! $qty->isPositive()) {
            throw new InvalidArgumentException('Issue quantity must be positive.');
        }

        return DB::transaction(function () use ($tenantId, $batchId, $qty, $userId, $fromReserved, $referenceType, $referenceId): string {
            $batch = DB::table('inventory_batches')
                ->where('tenant_id', $tenantId)
                ->where('id', $batchId)
                ->lockForUpdate()
                ->first();

            if (! $batch) {
                throw new InvalidArgumentException('Inventory batch not found.');
            }
            if ($batch->quality_status !== 'approved' && $batch->quality_status !== 'conditional') {
                throw new InvalidArgumentException("Cannot dispatch batch {$batch->internal_batch_number} with quality status '{$batch->quality_status}'. Authorized QC release required.");
            }

            $avail = BigDecimal::of((string) $batch->available_qty);
            $res = BigDecimal::of((string) $batch->reserved_qty);

            if ($fromReserved) {
                if ($qty->isGreaterThan($res)) {
                    throw new InvalidArgumentException("Insufficient reserved quantity on batch {$batch->internal_batch_number}.");
                }
                $newRes = $res->minus($qty)->toScale(4, RoundingMode::HalfUp);
                $newAvail = $avail;
            } else {
                if ($qty->isGreaterThan($avail)) {
                    throw new InvalidArgumentException("Negative inventory blocked: available {$avail}, requested {$qty} on batch {$batch->internal_batch_number}.");
                }
                $newAvail = $avail->minus($qty)->toScale(4, RoundingMode::HalfUp);
                $newRes = $res;
            }

            $unitCost = BigDecimal::of((string) $batch->unit_cost_base);
            $cogs = $qty->multipliedBy($unitCost)->toScale(4, RoundingMode::HalfUp);
            $newExported = BigDecimal::of((string) $batch->exported_qty)->plus($qty)->toScale(4, RoundingMode::HalfUp);
            $newValue = $newAvail->plus($newRes)->multipliedBy($unitCost)->toScale(4, RoundingMode::HalfUp);
            $now = now('UTC');

            DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $batchId)->update([
                'available_qty' => $newAvail->__toString(),
                'reserved_qty' => $newRes->__toString(),
                'exported_qty' => $newExported->__toString(),
                'total_value_base' => $newValue->__toString(),
                'updated_at' => $now,
            ]);

            $movId = (string) Str::uuid7();
            $movNo = $this->commercial->nextDocNumber($tenantId, 'stock_movement', 'MOV');

            DB::table('stock_movements')->insert([
                'id' => $movId,
                'tenant_id' => $tenantId,
                'movement_number' => $movNo,
                'movement_type' => 'issue',
                'product_id' => $batch->product_id,
                'batch_id' => $batchId,
                'warehouse_id' => $batch->warehouse_id,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'quantity' => $qty->__toString(),
                'unit_cost_base' => $unitCost->__toString(),
                'total_cost_base' => $cogs->__toString(),
                'running_qty_after' => $newAvail->__toString(),
                'created_by' => $userId,
                'created_at' => $now,
            ]);

            DB::table('inventory_valuation_logs')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'product_id' => $batch->product_id,
                'batch_id' => $batchId,
                'event_type' => 'issue_cogs',
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'qty_delta' => $qty->negated()->__toString(),
                'old_unit_cost' => $unitCost->__toString(),
                'new_unit_cost' => $unitCost->__toString(),
                'cogs_amount' => $cogs->__toString(),
                'authorized_by' => $userId,
                'reason' => 'Stock issue / export dispatch',
                'created_at' => $now,
            ]);

            $this->audit->record('inventory.stock_issued', 'stock_movement', $movId, after: ['batch_id' => $batchId, 'qty' => $qty->__toString(), 'cogs' => $cogs->__toString()], tenantId: $tenantId, actorUserId: $userId);

            return $movId;
        });
    }

    public function transferStock(string $tenantId, string $batchId, string $toWarehouseId, string $quantity, ?string $userId): string
    {
        $qty = BigDecimal::of($quantity)->toScale(4, RoundingMode::HalfUp);
        if (! $qty->isPositive()) {
            throw new InvalidArgumentException('Transfer quantity must be positive.');
        }

        return DB::transaction(function () use ($tenantId, $batchId, $toWarehouseId, $qty, $userId): string {
            $batch = DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $batchId)->lockForUpdate()->first();
            if (! $batch) {
                throw new InvalidArgumentException('Source batch not found.');
            }
            if ((string) $batch->warehouse_id === $toWarehouseId) {
                throw new InvalidArgumentException('Destination warehouse must differ from source warehouse.');
            }

            $avail = BigDecimal::of((string) $batch->available_qty);
            if ($qty->isGreaterThan($avail)) {
                throw new InvalidArgumentException("Insufficient available stock for transfer (available: {$avail}).");
            }

            $newAvail = $avail->minus($qty)->toScale(4, RoundingMode::HalfUp);
            $now = now('UTC');

            DB::table('inventory_batches')->where('tenant_id', $tenantId)->where('id', $batchId)->update([
                'available_qty' => $newAvail->__toString(),
                'updated_at' => $now,
            ]);

            $movOutNo = $this->commercial->nextDocNumber($tenantId, 'stock_movement', 'MOV');
            DB::table('stock_movements')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'movement_number' => $movOutNo,
                'movement_type' => 'transfer_out',
                'product_id' => $batch->product_id,
                'batch_id' => $batchId,
                'warehouse_id' => $batch->warehouse_id,
                'to_warehouse_id' => $toWarehouseId,
                'quantity' => $qty->__toString(),
                'unit_cost_base' => $batch->unit_cost_base,
                'total_cost_base' => $qty->multipliedBy((string) $batch->unit_cost_base)->toScale(4, RoundingMode::HalfUp)->__toString(),
                'running_qty_after' => $newAvail->__toString(),
                'created_by' => $userId,
                'created_at' => $now,
            ]);

            return $this->receiveBatch($tenantId, $userId, [
                'product_id' => $batch->product_id,
                'warehouse_id' => $toWarehouseId,
                'parent_batch_id' => $batch->id,
                'supplier_batch_number' => $batch->supplier_batch_number,
                'supplier_id' => $batch->supplier_id,
                'grn_id' => $batch->grn_id,
                'country_of_origin' => $batch->country_of_origin,
                'expiry_date' => $batch->expiry_date,
                'quality_status' => $batch->quality_status,
                'quantity' => $qty->__toString(),
                'unit_cost_base' => $batch->unit_cost_base,
                'movement_type' => 'transfer_in',
                'reference_type' => 'inventory_batch',
                'reference_id' => $batch->id,
            ]);
        });
    }

    /**
     * @return list<object>
     */
    public function recommendPickingBatches(string $tenantId, string $productId, string $strategy = 'fefo'): array
    {
        $query = DB::table('inventory_batches')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->where('quality_status', 'approved')
            ->where('available_qty', '>', 0);

        if ($strategy === 'fefo') {
            $query->orderByRaw('expiry_date ASC NULLS LAST')->orderBy('created_at');
        } else {
            $query->orderBy('created_at');
        }

        return $query->get()->all();
    }
}
