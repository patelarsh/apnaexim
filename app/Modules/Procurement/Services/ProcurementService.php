<?php

declare(strict_types=1);

namespace App\Modules\Procurement\Services;

use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ProcurementService
{
    public function __construct(
        private readonly CommercialWorkflowService $commercial,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     */
    public function createRequisition(string $tenantId, ?string $userId, array $data, array $items): string
    {
        if ($items === []) {
            throw new InvalidArgumentException('At least one requisition line item is required.');
        }

        return DB::transaction(function () use ($tenantId, $userId, $data, $items): string {
            $id = (string) Str::uuid7();
            $number = $this->commercial->nextDocNumber($tenantId, 'purchase_requisition', 'PR');
            $now = now('UTC');

            DB::table('purchase_requisitions')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'requisition_number' => $number,
                'export_order_id' => $data['export_order_id'] ?? null,
                'requested_by' => $userId,
                'required_by_date' => $data['required_by_date'] ?? null,
                'procurement_type' => (string) ($data['procurement_type'] ?? 'domestic'),
                'status' => 'submitted',
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($items as $item) {
                DB::table('purchase_requisition_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'requisition_id' => $id,
                    'product_id' => $item['product_id'] ?? null,
                    'description' => (string) $item['description'],
                    'quantity' => BigDecimal::of((string) $item['quantity'])->toScale(4, RoundingMode::HalfUp)->__toString(),
                    'uom_code' => (string) ($item['uom_code'] ?? 'KG'),
                    'target_unit_price' => BigDecimal::of((string) ($item['target_unit_price'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
                    'currency_code' => strtoupper((string) ($item['currency_code'] ?? 'INR')),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $this->audit->record('procurement.requisition_created', 'purchase_requisition', $id, after: ['requisition_number' => $number], tenantId: $tenantId, actorUserId: $userId);

            return $id;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     */
    public function createPurchaseOrder(string $tenantId, ?string $userId, array $data, array $items): string
    {
        if ($items === []) {
            throw new InvalidArgumentException('At least one purchase order item is required.');
        }

        return DB::transaction(function () use ($tenantId, $userId, $data, $items): string {
            $poId = (string) Str::uuid7();
            $poNumber = $this->commercial->nextDocNumber($tenantId, 'purchase_order', 'PO');
            $now = now('UTC');

            $subtotal = BigDecimal::zero();
            $lineRows = [];

            foreach ($items as $idx => $item) {
                $qty = BigDecimal::of((string) $item['quantity'])->toScale(4, RoundingMode::HalfUp);
                $price = BigDecimal::of((string) $item['unit_price'])->toScale(4, RoundingMode::HalfUp);
                $lineTotal = $qty->multipliedBy($price)->toScale(4, RoundingMode::HalfUp);
                $subtotal = $subtotal->plus($lineTotal);

                $lineRows[] = [
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'purchase_order_id' => $poId,
                    'product_id' => $item['product_id'] ?? null,
                    'sku' => $item['sku'] ?? null,
                    'description' => (string) $item['description'],
                    'hs_code' => $item['hs_code'] ?? null,
                    'quantity' => $qty->__toString(),
                    'received_quantity' => '0.0000',
                    'uom_code' => (string) ($item['uom_code'] ?? 'KG'),
                    'unit_price' => $price->__toString(),
                    'line_total' => $lineTotal->__toString(),
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $tax = BigDecimal::of((string) ($data['tax_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
            $total = $subtotal->plus($tax)->toScale(4, RoundingMode::HalfUp);

            DB::table('purchase_orders')->insert([
                'id' => $poId,
                'tenant_id' => $tenantId,
                'po_number' => $poNumber,
                'requisition_id' => $data['requisition_id'] ?? null,
                'rfq_id' => $data['rfq_id'] ?? null,
                'export_order_id' => $data['export_order_id'] ?? null,
                'supplier_id' => (string) $data['supplier_id'],
                'procurement_type' => (string) ($data['procurement_type'] ?? 'domestic'),
                'po_date' => (string) ($data['po_date'] ?? $now->toDateString()),
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'INR')),
                'exchange_rate_to_base' => BigDecimal::of((string) ($data['exchange_rate_to_base'] ?? '1'))->toScale(6, RoundingMode::HalfUp)->__toString(),
                'incoterm' => (string) ($data['incoterm'] ?? 'EXW'),
                'payment_terms' => $data['payment_terms'] ?? null,
                'subtotal' => $subtotal->toScale(4, RoundingMode::HalfUp)->__toString(),
                'tax_amount' => $tax->__toString(),
                'total_amount' => $total->__toString(),
                'received_amount' => '0.0000',
                'status' => 'pending_approval',
                'created_by' => $userId,
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('purchase_order_items')->insert($lineRows);

            $this->audit->record('procurement.po_created', 'purchase_order', $poId, after: ['po_number' => $poNumber, 'total_amount' => $total->__toString()], tenantId: $tenantId, actorUserId: $userId);

            return $poId;
        });
    }

    public function approvePurchaseOrder(string $tenantId, string $poId, string $approverId): void
    {
        DB::transaction(function () use ($tenantId, $poId, $approverId): void {
            $po = DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('id', $poId)->lockForUpdate()->first();
            if (! $po) {
                throw new InvalidArgumentException('Purchase order not found.');
            }
            if ($po->created_by !== null && $po->created_by === $approverId) {
                throw new InvalidArgumentException('Maker-checker rule: creator cannot approve their own purchase order.');
            }
            if (! in_array($po->status, ['draft', 'pending_approval'], true)) {
                throw new InvalidArgumentException("Purchase order in status {$po->status} cannot be approved.");
            }

            $now = now('UTC');
            DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('id', $poId)->update([
                'status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit->record('procurement.po_approved', 'purchase_order', $poId, after: ['approved_by' => $approverId], tenantId: $tenantId, actorUserId: $approverId);
        });
    }

    /**
     * Record a Goods Receipt Note (supports partial receipts and prevents over-receipt).
     *
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     */
    public function recordGoodsReceipt(string $tenantId, ?string $userId, array $data, array $items): string
    {
        if ($items === []) {
            throw new InvalidArgumentException('At least one goods receipt item is required.');
        }

        return DB::transaction(function () use ($tenantId, $userId, $data, $items): string {
            $poId = (string) $data['purchase_order_id'];
            $po = DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('id', $poId)->lockForUpdate()->first();
            if (! $po) {
                throw new InvalidArgumentException('Purchase order not found.');
            }
            if (! in_array($po->status, ['approved', 'partially_received'], true)) {
                throw new InvalidArgumentException("Cannot receive goods against PO in status {$po->status}.");
            }

            $grnId = (string) Str::uuid7();
            $grnNumber = $this->commercial->nextDocNumber($tenantId, 'goods_receipt', 'GRN');
            $now = now('UTC');

            DB::table('goods_receipt_notes')->insert([
                'id' => $grnId,
                'tenant_id' => $tenantId,
                'grn_number' => $grnNumber,
                'purchase_order_id' => $poId,
                'import_order_id' => $data['import_order_id'] ?? null,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'receipt_date' => (string) ($data['receipt_date'] ?? $now->toDateString()),
                'supplier_challan_ref' => $data['supplier_challan_ref'] ?? null,
                'status' => 'posted',
                'received_by' => $userId,
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $receivedAmountDelta = BigDecimal::zero();

            foreach ($items as $item) {
                $poItemId = (string) $item['purchase_order_item_id'];
                $poItem = DB::table('purchase_order_items')
                    ->where('tenant_id', $tenantId)
                    ->where('purchase_order_id', $poId)
                    ->where('id', $poItemId)
                    ->lockForUpdate()
                    ->first();

                if (! $poItem) {
                    throw new InvalidArgumentException('PO item not found for this purchase order.');
                }

                $qtyRec = BigDecimal::of((string) $item['quantity_received'])->toScale(4, RoundingMode::HalfUp);
                $qtyAcc = BigDecimal::of((string) ($item['quantity_accepted'] ?? $qtyRec->__toString()))->toScale(4, RoundingMode::HalfUp);
                $qtyRej = $qtyRec->minus($qtyAcc)->toScale(4, RoundingMode::HalfUp);

                if ($qtyRej->isNegative()) {
                    throw new InvalidArgumentException('Accepted quantity cannot exceed received quantity.');
                }

                $ordered = BigDecimal::of((string) $poItem->quantity);
                $alreadyRec = BigDecimal::of((string) $poItem->received_quantity);
                $newRec = $alreadyRec->plus($qtyRec)->toScale(4, RoundingMode::HalfUp);

                if ($newRec->isGreaterThan($ordered)) {
                    throw new InvalidArgumentException("Over-receipt blocked for item {$poItem->description}: ordered {$ordered}, total received would be {$newRec}.");
                }

                $unitPrice = BigDecimal::of((string) $poItem->unit_price);
                $receivedAmountDelta = $receivedAmountDelta->plus($qtyRec->multipliedBy($unitPrice));

                DB::table('goods_receipt_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'grn_id' => $grnId,
                    'purchase_order_item_id' => $poItemId,
                    'product_id' => $poItem->product_id,
                    'quantity_received' => $qtyRec->__toString(),
                    'quantity_accepted' => $qtyAcc->__toString(),
                    'quantity_rejected' => $qtyRej->__toString(),
                    'batch_number' => $item['batch_number'] ?? null,
                    'unit_cost' => $unitPrice->toScale(4, RoundingMode::HalfUp)->__toString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('purchase_order_items')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $poItemId)
                    ->update(['received_quantity' => $newRec->__toString(), 'updated_at' => $now]);
            }

            $allFullyReceived = DB::table('purchase_order_items')
                ->where('tenant_id', $tenantId)
                ->where('purchase_order_id', $poId)
                ->whereRaw('received_quantity < quantity')
                ->doesntExist();

            $newPoReceivedAmount = BigDecimal::of((string) $po->received_amount)->plus($receivedAmountDelta)->toScale(4, RoundingMode::HalfUp);

            DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('id', $poId)->update([
                'received_amount' => $newPoReceivedAmount->__toString(),
                'status' => $allFullyReceived ? 'received' : 'partially_received',
                'updated_at' => $now,
            ]);

            $this->audit->record('procurement.grn_posted', 'goods_receipt_note', $grnId, after: ['grn_number' => $grnNumber, 'po_id' => $poId], tenantId: $tenantId, actorUserId: $userId);

            return $grnId;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createImportOrder(string $tenantId, ?string $userId, array $data): string
    {
        $po = DB::table('purchase_orders')
            ->where('tenant_id', $tenantId)
            ->where('id', (string) $data['purchase_order_id'])
            ->first();

        if (! $po) {
            throw new InvalidArgumentException('Purchase order not found.');
        }

        $id = (string) Str::uuid7();
        $number = $this->commercial->nextDocNumber($tenantId, 'import_order', 'IMP');
        $now = now('UTC');

        DB::table('import_orders')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'import_number' => $number,
            'purchase_order_id' => $po->id,
            'supplier_id' => $po->supplier_id,
            'customs_broker_id' => $data['customs_broker_id'] ?? null,
            'currency_code' => $po->currency_code,
            'exchange_rate_to_base' => BigDecimal::of((string) ($data['exchange_rate_to_base'] ?? $po->exchange_rate_to_base))->toScale(6, RoundingMode::HalfUp)->__toString(),
            'incoterm' => (string) ($data['incoterm'] ?? $po->incoterm),
            'pol_code' => $data['pol_code'] ?? null,
            'pod_code' => $data['pod_code'] ?? null,
            'bl_awb_number' => $data['bl_awb_number'] ?? null,
            'bill_of_entry_number' => $data['bill_of_entry_number'] ?? null,
            'bill_of_entry_date' => $data['bill_of_entry_date'] ?? null,
            'import_license_ref' => $data['import_license_ref'] ?? null,
            'etd' => $data['etd'] ?? null,
            'eta' => $data['eta'] ?? null,
            'status' => 'ordered',
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('imports.order_created', 'import_order', $id, after: ['import_number' => $number], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addImportDuty(string $tenantId, string $importOrderId, ?string $userId, array $data): string
    {
        $assessable = BigDecimal::of((string) $data['assessable_value'])->toScale(4, RoundingMode::HalfUp);
        $rate = BigDecimal::of((string) $data['rate_percent'])->toScale(4, RoundingMode::HalfUp);
        $dutyAmount = isset($data['duty_amount']) && $data['duty_amount'] !== ''
            ? BigDecimal::of((string) $data['duty_amount'])->toScale(4, RoundingMode::HalfUp)
            : $assessable->multipliedBy($rate)->dividedBy('100', 4, RoundingMode::HalfUp);

        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('import_duty_records')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'import_order_id' => $importOrderId,
            'component_code' => strtoupper((string) $data['component_code']),
            'component_name' => (string) $data['component_name'],
            'rate_percent' => $rate->__toString(),
            'assessable_value' => $assessable->__toString(),
            'duty_amount' => $dutyAmount->__toString(),
            'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'INR')),
            'is_estimated' => (bool) ($data['is_estimated'] ?? true),
            'is_recoverable' => (bool) ($data['is_recoverable'] ?? false),
            'effective_date' => $data['effective_date'] ?? $now->toDateString(),
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('imports.duty_recorded', 'import_duty_record', $id, after: ['import_order_id' => $importOrderId, 'component_code' => $data['component_code'], 'duty_amount' => $dutyAmount->__toString()], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }
}
