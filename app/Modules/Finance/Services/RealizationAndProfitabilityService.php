<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class RealizationAndProfitabilityService
{
    public function __construct(
        private readonly CommercialWorkflowService $commercial,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordExportRealization(string $tenantId, ?string $userId, array $data): string
    {
        $inv = DB::table('commercial_invoices')
            ->where('tenant_id', $tenantId)
            ->where('id', (string) $data['export_invoice_id'])
            ->first();
        if (! $inv) {
            throw new InvalidArgumentException('Export commercial invoice not found.');
        }

        $invAmt = BigDecimal::of((string) $inv->total_amount)->toScale(4, RoundingMode::HalfUp);
        $realized = BigDecimal::of((string) ($data['realized_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
        $charges = BigDecimal::of((string) ($data['bank_charges_deducted'] ?? '0'))->toScale(4, RoundingMode::HalfUp);

        $status = 'pending';
        if ($realized->plus($charges)->isGreaterThanOrEqualTo($invAmt)) {
            $status = 'realized';
        } elseif ($realized->isPositive()) {
            $status = 'partial';
        }

        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('export_realizations')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'export_invoice_id' => $inv->id,
            'shipment_id' => $data['shipment_id'] ?? null,
            'shipping_bill_ref' => $data['shipping_bill_ref'] ?? null,
            'expected_realization_date' => (string) $data['expected_realization_date'],
            'currency_code' => $inv->currency_code,
            'invoice_amount' => $invAmt->__toString(),
            'realized_amount' => $realized->__toString(),
            'bank_charges_deducted' => $charges->__toString(),
            'firc_fira_ref' => $data['firc_fira_ref'] ?? null,
            'ebrc_ref' => $data['ebrc_ref'] ?? null,
            'regulatory_deadline_ref' => $data['regulatory_deadline_ref'] ?? null,
            'status' => $status,
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('finance.export_realization_recorded', 'export_realization', $id, after: ['status' => $status, 'realized_amount' => $realized->__toString()], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordExpense(string $tenantId, ?string $userId, array $data): string
    {
        $actual = BigDecimal::of((string) $data['actual_amount'])->toScale(4, RoundingMode::HalfUp);
        $fx = BigDecimal::of((string) ($data['exchange_rate_to_base'] ?? '1'))->toScale(6, RoundingMode::HalfUp);
        $actualBase = $actual->multipliedBy($fx)->toScale(4, RoundingMode::HalfUp);

        $dedupHash = (string) ($data['source_dedup_hash'] ?? hash('sha256', ($data['expense_category'] ?? '').'|'.($data['expense_date'] ?? '').'|'.$actual->__toString().'|'.($data['shipment_id'] ?? '')));
        if (DB::table('operational_expenses')->where('tenant_id', $tenantId)->where('source_dedup_hash', $dedupHash)->exists()) {
            throw new InvalidArgumentException('Duplicate operational expense prevented.');
        }

        $id = (string) Str::uuid7();
        $num = $this->commercial->nextDocNumber($tenantId, 'operational_expense', 'EXP');
        $now = now('UTC');

        DB::table('operational_expenses')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'expense_number' => $num,
            'expense_category' => (string) $data['expense_category'],
            'expense_date' => (string) ($data['expense_date'] ?? $now->toDateString()),
            'supplier_id' => $data['supplier_id'] ?? null,
            'export_order_id' => $data['export_order_id'] ?? null,
            'shipment_id' => $data['shipment_id'] ?? null,
            'container_id' => $data['container_id'] ?? null,
            'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'INR')),
            'exchange_rate_to_base' => $fx->__toString(),
            'estimated_amount' => BigDecimal::of((string) ($data['estimated_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'actual_amount' => $actual->__toString(),
            'actual_amount_base' => $actualBase->__toString(),
            'cost_stage' => (string) ($data['cost_stage'] ?? 'incurred'),
            'source_dedup_hash' => $dedupHash,
            'status' => 'pending_approval',
            'created_by' => $userId,
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('finance.expense_recorded', 'operational_expense', $id, after: ['expense_number' => $num, 'actual_amount_base' => $actualBase->__toString()], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * Compute operational contribution & margin for an export order (distinguishes estimated vs actual & flags provisional status).
     *
     * @return array<string, mixed>
     */
    public function computeOrderProfitability(string $tenantId, string $exportOrderId): array
    {
        $order = DB::table('export_orders')->where('tenant_id', $tenantId)->where('id', $exportOrderId)->first();
        if (! $order) {
            throw new InvalidArgumentException('Export order not found.');
        }

        $orderFx = BigDecimal::of((string) ($order->exchange_rate_to_base ?? '1'));
        $revenueBase = BigDecimal::of((string) $order->total_amount)->multipliedBy($orderFx)->toScale(4, RoundingMode::HalfUp);

        $freightSum = (string) DB::table('freight_expenses as fe')
            ->join('shipments as s', fn ($j) => $j->on('s.id', '=', 'fe.shipment_id')->on('s.tenant_id', '=', 'fe.tenant_id'))
            ->where('s.tenant_id', $tenantId)
            ->where('s.export_order_id', $exportOrderId)
            ->sum('fe.expense_amount');

        $opsExpenseBase = (string) DB::table('operational_expenses')
            ->where('tenant_id', $tenantId)
            ->where('export_order_id', $exportOrderId)
            ->sum('actual_amount_base');

        $pendingApprovals = DB::table('operational_expenses')
            ->where('tenant_id', $tenantId)
            ->where('export_order_id', $exportOrderId)
            ->where('status', 'pending_approval')
            ->count();

        $fxGainLoss = (string) DB::table('finance_payment_allocations as fpa')
            ->join('commercial_invoices as ci', fn ($j) => $j->on('ci.id', '=', 'fpa.invoice_id')->on('ci.tenant_id', '=', 'fpa.tenant_id'))
            ->where('fpa.tenant_id', $tenantId)
            ->where('fpa.invoice_type', 'commercial_invoice')
            ->where('ci.export_order_id', $exportOrderId)
            ->sum('fpa.fx_gain_loss_base');

        $totalCostsBase = BigDecimal::of($freightSum)->plus($opsExpenseBase)->toScale(4, RoundingMode::HalfUp);
        $contributionBase = $revenueBase->minus($totalCostsBase)->plus($fxGainLoss)->toScale(4, RoundingMode::HalfUp);
        $marginPct = $revenueBase->isPositive()
            ? $contributionBase->multipliedBy('100')->dividedBy($revenueBase, 2, RoundingMode::HalfUp)
            : BigDecimal::zero()->toScale(2, RoundingMode::HalfUp);

        return [
            'order_number' => $order->order_number,
            'revenue_base' => $revenueBase->__toString(),
            'freight_cost' => BigDecimal::of($freightSum)->toScale(4, RoundingMode::HalfUp)->__toString(),
            'operational_expenses_base' => BigDecimal::of($opsExpenseBase)->toScale(4, RoundingMode::HalfUp)->__toString(),
            'realized_fx_gain_loss_base' => BigDecimal::of($fxGainLoss)->toScale(4, RoundingMode::HalfUp)->__toString(),
            'net_contribution_base' => $contributionBase->__toString(),
            'margin_percent' => $marginPct->__toString(),
            'is_provisional' => $pendingApprovals > 0 || $order->status !== 'closed',
        ];
    }

    /**
     * Operational cash flow projection (clearly labeled as forecast, not confirmed bank balance).
     *
     * @return array<string, string>
     */
    public function computeCashFlowForecast(string $tenantId): array
    {
        $expectedInflows = (string) DB::table('export_realizations')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->selectRaw('COALESCE(SUM(invoice_amount - realized_amount), 0) as open_amt')
            ->value('open_amt');

        $expectedPayables = (string) DB::table('supplier_invoices')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['recorded', 'approved'])
            ->sum('total_amount');

        $pendingExpenses = (string) DB::table('operational_expenses')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending_approval', 'approved'])
            ->sum('actual_amount_base');

        $in = BigDecimal::of($expectedInflows ?: '0')->toScale(4, RoundingMode::HalfUp);
        $out = BigDecimal::of($expectedPayables ?: '0')->plus($pendingExpenses ?: '0')->toScale(4, RoundingMode::HalfUp);

        return [
            'expected_inflows' => $in->__toString(),
            'expected_outflows' => $out->__toString(),
            'net_projected_cash_flow' => $in->minus($out)->toScale(4, RoundingMode::HalfUp)->__toString(),
        ];
    }
}
