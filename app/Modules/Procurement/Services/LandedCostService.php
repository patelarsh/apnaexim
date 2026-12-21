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

final class LandedCostService
{
    public function __construct(
        private readonly CommercialWorkflowService $commercial,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Create a landed cost worksheet and compute exact decimal allocations with remainder reconciliation.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $expenses
     */
    public function createWorksheet(string $tenantId, ?string $userId, array $data, array $items, array $expenses): string
    {
        if ($items === []) {
            throw new InvalidArgumentException('At least one product line is required for landed cost allocation.');
        }

        $method = (string) ($data['allocation_method'] ?? 'value');
        if (! in_array($method, ['quantity', 'weight', 'volume', 'value'], true)) {
            throw new InvalidArgumentException("Unsupported allocation method: {$method}");
        }

        return DB::transaction(function () use ($tenantId, $userId, $data, $items, $expenses, $method): string {
            $wsId = (string) Str::uuid7();
            $wsNumber = $this->commercial->nextDocNumber($tenantId, 'landed_cost', 'LCW');
            $now = now('UTC');
            $fxSnapshot = BigDecimal::of((string) ($data['exchange_rate_snapshot'] ?? '1'))->toScale(6, RoundingMode::HalfUp);

            $totalFreightIns = BigDecimal::zero();
            $totalDutiesNonRec = BigDecimal::zero();
            $totalDutiesRec = BigDecimal::zero();
            $totalOther = BigDecimal::zero();
            $seenHashes = [];
            $expenseRows = [];

            foreach ($expenses as $exp) {
                $amt = BigDecimal::of((string) $exp['amount'])->toScale(4, RoundingMode::HalfUp);
                $fx = BigDecimal::of((string) ($exp['exchange_rate'] ?? $fxSnapshot->__toString()))->toScale(6, RoundingMode::HalfUp);
                $amtBase = $amt->multipliedBy($fx)->toScale(4, RoundingMode::HalfUp);
                $cat = (string) $exp['expense_category'];
                $isRec = (bool) ($exp['is_recoverable'] ?? false);

                $refHash = (string) ($exp['reference_hash'] ?? hash('sha256', $cat.'|'.($exp['description'] ?? '').'|'.$amt->__toString()));
                if (isset($seenHashes[$refHash])) {
                    throw new InvalidArgumentException("Duplicate landed cost expense allocation prevented (hash: {$refHash}).");
                }
                $seenHashes[$refHash] = true;

                if (in_array($cat, ['freight', 'insurance'], true)) {
                    $totalFreightIns = $totalFreightIns->plus($amtBase);
                } elseif (in_array($cat, ['customs_duty', 'tax_recoverable', 'tax_non_recoverable'], true)) {
                    if ($isRec) {
                        $totalDutiesRec = $totalDutiesRec->plus($amtBase);
                    } else {
                        $totalDutiesNonRec = $totalDutiesNonRec->plus($amtBase);
                    }
                } else {
                    $totalOther = $totalOther->plus($amtBase);
                }

                $expenseRows[] = [
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'worksheet_id' => $wsId,
                    'expense_category' => $cat,
                    'description' => (string) ($exp['description'] ?? $cat),
                    'amount' => $amt->__toString(),
                    'currency_code' => strtoupper((string) ($exp['currency_code'] ?? $data['base_currency'] ?? 'INR')),
                    'exchange_rate' => $fx->__toString(),
                    'amount_base' => $amtBase->__toString(),
                    'is_recoverable' => $isRec,
                    'reference_hash' => $refHash,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Recoverable taxes (e.g. IGST input credit) are tracked separately and excluded from capitalized inventory landed cost
            $allocatableOverhead = $totalFreightIns->plus($totalDutiesNonRec)->plus($totalOther)->toScale(4, RoundingMode::HalfUp);

            $totalProductCost = BigDecimal::zero();
            $totalBasis = BigDecimal::zero();
            $parsedItems = [];

            foreach ($items as $item) {
                $qty = BigDecimal::of((string) ($item['quantity'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
                $weight = BigDecimal::of((string) ($item['weight_kg'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
                $volume = BigDecimal::of((string) ($item['volume_cbm'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
                $valBase = BigDecimal::of((string) ($item['product_value_base'] ?? '0'))->toScale(4, RoundingMode::HalfUp);

                $basis = match ($method) {
                    'quantity' => $qty,
                    'weight' => $weight,
                    'volume' => $volume,
                    default => $valBase,
                };

                $totalProductCost = $totalProductCost->plus($valBase);
                $totalBasis = $totalBasis->plus($basis);

                $parsedItems[] = [
                    'product_id' => $item['product_id'] ?? null,
                    'description' => (string) ($item['description'] ?? 'Item'),
                    'qty' => $qty,
                    'weight' => $weight,
                    'volume' => $volume,
                    'val_base' => $valBase,
                    'basis' => $basis,
                ];
            }

            if ($totalBasis->isZero() && $allocatableOverhead->isPositive()) {
                throw new InvalidArgumentException("Total allocation basis for '{$method}' cannot be zero when overhead expenses exist.");
            }

            $allocatedRunning = BigDecimal::zero();
            $allocationRows = [];
            $count = count($parsedItems);

            foreach ($parsedItems as $idx => $p) {
                if ($totalBasis->isZero()) {
                    $alloc = BigDecimal::zero()->toScale(4, RoundingMode::HalfUp);
                } elseif ($idx === $count - 1) {
                    // Exact remainder reconciliation on final item
                    $alloc = $allocatableOverhead->minus($allocatedRunning)->toScale(4, RoundingMode::HalfUp);
                } else {
                    $alloc = $allocatableOverhead
                        ->multipliedBy($p['basis'])
                        ->dividedBy($totalBasis, 4, RoundingMode::HalfUp);
                    $allocatedRunning = $allocatedRunning->plus($alloc);
                }

                $itemLanded = $p['val_base']->plus($alloc)->toScale(4, RoundingMode::HalfUp);
                $unitLanded = $p['qty']->isPositive()
                    ? $itemLanded->dividedBy($p['qty'], 4, RoundingMode::HalfUp)
                    : BigDecimal::zero()->toScale(4, RoundingMode::HalfUp);

                $allocationRows[] = [
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'worksheet_id' => $wsId,
                    'product_id' => $p['product_id'],
                    'description' => $p['description'],
                    'quantity' => $p['qty']->__toString(),
                    'weight_kg' => $p['weight']->__toString(),
                    'volume_cbm' => $p['volume']->__toString(),
                    'product_value_base' => $p['val_base']->__toString(),
                    'allocated_overhead_base' => $alloc->__toString(),
                    'total_landed_cost_base' => $itemLanded->__toString(),
                    'unit_landed_cost_base' => $unitLanded->__toString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $totalLandedCost = $totalProductCost->plus($allocatableOverhead)->toScale(4, RoundingMode::HalfUp);

            DB::table('landed_cost_worksheets')->insert([
                'id' => $wsId,
                'tenant_id' => $tenantId,
                'worksheet_number' => $wsNumber,
                'import_order_id' => $data['import_order_id'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'grn_id' => $data['grn_id'] ?? null,
                'cost_basis' => (string) ($data['cost_basis'] ?? 'estimated'),
                'allocation_method' => $method,
                'base_currency' => strtoupper((string) ($data['base_currency'] ?? 'INR')),
                'exchange_rate_snapshot' => $fxSnapshot->__toString(),
                'total_product_cost' => $totalProductCost->toScale(4, RoundingMode::HalfUp)->__toString(),
                'total_freight_insurance' => $totalFreightIns->toScale(4, RoundingMode::HalfUp)->__toString(),
                'total_duties_non_recoverable' => $totalDutiesNonRec->toScale(4, RoundingMode::HalfUp)->__toString(),
                'total_duties_recoverable' => $totalDutiesRec->toScale(4, RoundingMode::HalfUp)->__toString(),
                'total_other_charges' => $totalOther->toScale(4, RoundingMode::HalfUp)->__toString(),
                'total_landed_cost' => $totalLandedCost->__toString(),
                'status' => 'draft',
                'revision_number' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($expenseRows !== []) {
                DB::table('landed_cost_expenses')->insert($expenseRows);
            }
            DB::table('landed_cost_allocations')->insert($allocationRows);

            $this->audit->record('landed_cost.created', 'landed_cost_worksheet', $wsId, after: ['worksheet_number' => $wsNumber, 'total_landed_cost' => $totalLandedCost->__toString()], tenantId: $tenantId, actorUserId: $userId);

            return $wsId;
        });
    }
}
