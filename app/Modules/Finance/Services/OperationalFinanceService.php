<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class OperationalFinanceService
{
    public function __construct(
        private readonly CommercialWorkflowService $commercial,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(string $tenantId, ?string $userId, array $data): string
    {
        $idempotencyKey = isset($data['idempotency_key']) && $data['idempotency_key'] !== '' ? (string) $data['idempotency_key'] : null;

        return DB::transaction(function () use ($tenantId, $userId, $data, $idempotencyKey): string {
            if ($idempotencyKey !== null) {
                $existing = DB::table('finance_payments')
                    ->where('tenant_id', $tenantId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return (string) $existing->id;
                }
            }

            $amt = BigDecimal::of((string) $data['amount'])->toScale(4, RoundingMode::HalfUp);
            if (! $amt->isPositive()) {
                throw new InvalidArgumentException('Payment amount must be positive.');
            }

            $fx = BigDecimal::of((string) ($data['exchange_rate_to_base'] ?? '1'))->toScale(6, RoundingMode::HalfUp);
            $amtBase = $amt->multipliedBy($fx)->toScale(4, RoundingMode::HalfUp);

            $direction = (string) $data['direction'];
            $prefix = $direction === 'inbound_receipt' ? 'RCPT' : 'PAY';
            $payNumber = $this->commercial->nextDocNumber($tenantId, 'finance_payment', $prefix);
            $id = (string) Str::uuid7();
            $now = now('UTC');

            DB::table('finance_payments')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'payment_number' => $payNumber,
                'direction' => $direction,
                'payment_type' => (string) ($data['payment_type'] ?? 'invoice_settlement'),
                'partner_id' => (string) $data['partner_id'],
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'payment_method' => (string) ($data['payment_method'] ?? 'TT'),
                'payment_date' => (string) ($data['payment_date'] ?? $now->toDateString()),
                'value_date' => $data['value_date'] ?? null,
                'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'USD')),
                'exchange_rate_to_base' => $fx->__toString(),
                'amount' => $amt->__toString(),
                'amount_base' => $amtBase->__toString(),
                'allocated_amount' => '0.0000',
                'bank_charges' => BigDecimal::of((string) ($data['bank_charges'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
                'correspondent_charges' => BigDecimal::of((string) ($data['correspondent_charges'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
                'beneficiary_charges' => BigDecimal::of((string) ($data['beneficiary_charges'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
                'charge_instruction' => (string) ($data['charge_instruction'] ?? 'SHA'),
                'bank_reference' => $data['bank_reference'] ?? null,
                'swift_reference' => $data['swift_reference'] ?? null,
                'remittance_reference' => $data['remittance_reference'] ?? null,
                'is_bank_verified' => false,
                'idempotency_key' => $idempotencyKey,
                'status' => 'pending_approval',
                'is_posted' => false,
                'created_by' => $userId,
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit->record('finance.payment_recorded', 'finance_payment', $id, after: ['payment_number' => $payNumber, 'amount' => $amt->__toString()], tenantId: $tenantId, actorUserId: $userId);

            return $id;
        });
    }

    public function approveAndPostPayment(string $tenantId, string $paymentId, string $approverId): void
    {
        DB::transaction(function () use ($tenantId, $paymentId, $approverId): void {
            $pay = DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->lockForUpdate()->first();
            if (! $pay) {
                throw new InvalidArgumentException('Payment record not found.');
            }
            if ($pay->created_by !== null && $pay->created_by === $approverId) {
                throw new InvalidArgumentException('Maker-checker rule: payment creator cannot self-approve.');
            }
            if ($pay->is_posted || $pay->status === 'reversed') {
                throw new InvalidArgumentException("Payment in status {$pay->status} cannot be posted.");
            }

            $now = now('UTC');
            DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->update([
                'status' => 'posted',
                'is_posted' => true,
                'approved_by' => $approverId,
                'approved_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit->record('finance.payment_posted', 'finance_payment', $paymentId, after: ['approved_by' => $approverId], tenantId: $tenantId, actorUserId: $approverId);
        });
    }

    /**
     * Allocate a posted payment to one or more invoices with concurrency-safe over-allocation prevention and FX gain/loss calculation.
     *
     * @param  list<array{invoice_type: string, invoice_id: string, allocated_amount: string}>  $allocations
     */
    public function allocatePayment(string $tenantId, string $paymentId, ?string $userId, array $allocations): void
    {
        if ($allocations === []) {
            throw new InvalidArgumentException('At least one invoice allocation is required.');
        }

        DB::transaction(function () use ($tenantId, $paymentId, $userId, $allocations): void {
            $pay = DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->lockForUpdate()->first();
            if (! $pay || ! $pay->is_posted || $pay->status === 'reversed') {
                throw new InvalidArgumentException('Only posted, non-reversed payments can be allocated.');
            }

            $payAmount = BigDecimal::of((string) $pay->amount);
            $alreadyAllocated = BigDecimal::of((string) $pay->allocated_amount);
            $payFx = BigDecimal::of((string) $pay->exchange_rate_to_base);
            $now = now('UTC');

            foreach ($allocations as $alloc) {
                $allocAmt = BigDecimal::of((string) $alloc['allocated_amount'])->toScale(4, RoundingMode::HalfUp);
                if (! $allocAmt->isPositive()) {
                    throw new InvalidArgumentException('Allocated amount must be positive.');
                }

                $alreadyAllocated = $alreadyAllocated->plus($allocAmt)->toScale(4, RoundingMode::HalfUp);
                if ($alreadyAllocated->isGreaterThan($payAmount)) {
                    throw new InvalidArgumentException("Over-allocation blocked: total allocated ({$alreadyAllocated}) exceeds payment amount ({$payAmount}).");
                }

                $invType = $alloc['invoice_type'];
                $invId = $alloc['invoice_id'];
                $invTable = $invType === 'commercial_invoice' ? 'commercial_invoices' : 'supplier_invoices';

                $invoice = DB::table($invTable)->where('tenant_id', $tenantId)->where('id', $invId)->lockForUpdate()->first();
                if (! $invoice) {
                    throw new InvalidArgumentException("Target invoice {$invId} not found.");
                }

                $existingInvAlloc = (string) DB::table('finance_payment_allocations')
                    ->where('tenant_id', $tenantId)
                    ->where('invoice_type', $invType)
                    ->where('invoice_id', $invId)
                    ->sum('invoice_currency_amount');

                $invTotal = BigDecimal::of((string) $invoice->total_amount);
                $invOutstanding = $invTotal->minus($existingInvAlloc)->toScale(4, RoundingMode::HalfUp);

                if ($allocAmt->isGreaterThan($invOutstanding)) {
                    throw new InvalidArgumentException("Over-allocation blocked on invoice {$invoice->invoice_number}: outstanding {$invOutstanding}, attempted {$allocAmt}.");
                }

                $invFx = BigDecimal::of((string) ($invoice->exchange_rate_to_base ?? '1'));
                $fxDiff = $payFx->minus($invFx)->multipliedBy($allocAmt)->toScale(4, RoundingMode::HalfUp);
                if ($pay->direction === 'outbound_payment') {
                    // For outbound payments, paying at a higher FX rate than invoice rate is an FX loss (negative)
                    $fxDiff = $fxDiff->negated()->toScale(4, RoundingMode::HalfUp);
                }

                DB::table('finance_payment_allocations')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'payment_id' => $paymentId,
                    'invoice_type' => $invType,
                    'invoice_id' => $invId,
                    'allocated_amount' => $allocAmt->__toString(),
                    'invoice_currency_amount' => $allocAmt->__toString(),
                    'fx_gain_loss_base' => $fxDiff->__toString(),
                    'created_at' => $now,
                ]);
            }

            DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->update([
                'allocated_amount' => $alreadyAllocated->__toString(),
                'updated_at' => $now,
            ]);

            $this->audit->record('finance.payment_allocated', 'finance_payment', $paymentId, after: ['allocated_amount' => $alreadyAllocated->__toString()], tenantId: $tenantId, actorUserId: $userId);
        });
    }

    public function reversePayment(string $tenantId, string $paymentId, string $approverId, string $reason): string
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Mandatory reversal reason is required.');
        }

        return DB::transaction(function () use ($tenantId, $paymentId, $approverId, $reason): string {
            $pay = DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->lockForUpdate()->first();
            if (! $pay || ! $pay->is_posted || $pay->status === 'reversed') {
                throw new InvalidArgumentException('Only posted, active payments can be reversed.');
            }
            if ($pay->created_by !== null && $pay->created_by === $approverId) {
                throw new InvalidArgumentException('Maker-checker rule: creator cannot reverse their own payment.');
            }

            $revId = (string) Str::uuid7();
            $revNo = $this->commercial->nextDocNumber($tenantId, 'finance_reversal', 'REV');
            $now = now('UTC');

            DB::table('finance_payments')->insert([
                'id' => $revId,
                'tenant_id' => $tenantId,
                'payment_number' => $revNo,
                'direction' => $pay->direction === 'inbound_receipt' ? 'outbound_payment' : 'inbound_receipt',
                'payment_type' => 'reversal',
                'partner_id' => $pay->partner_id,
                'payment_method' => $pay->payment_method,
                'payment_date' => $now->toDateString(),
                'currency_code' => $pay->currency_code,
                'exchange_rate_to_base' => $pay->exchange_rate_to_base,
                'amount' => $pay->amount,
                'amount_base' => $pay->amount_base,
                'allocated_amount' => '0.0000',
                'status' => 'posted',
                'is_posted' => true,
                'reversal_reason' => trim($reason),
                'created_by' => $approverId,
                'approved_by' => $approverId,
                'approved_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Remove allocations tied to reversed payment and mark original reversed (preserving immutable amount/currency/direction)
            DB::table('finance_payment_allocations')->where('tenant_id', $tenantId)->where('payment_id', $paymentId)->delete();
            DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->update([
                'status' => 'reversed',
                'allocated_amount' => '0.0000',
                'reversed_by_payment_id' => $revId,
                'reversal_reason' => trim($reason),
                'updated_at' => $now,
            ]);

            $this->audit->record('finance.payment_reversed', 'finance_payment', $paymentId, after: ['reversal_id' => $revId, 'reason' => $reason], tenantId: $tenantId, actorUserId: $approverId);

            return $revId;
        });
    }

    public function threeWayMatch(string $tenantId, string $poId, ?string $grnId, string $supplierInvoiceId, string $tolerancePercent = '2.0000'): string
    {
        $po = DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('id', $poId)->first();
        $inv = DB::table('supplier_invoices')->where('tenant_id', $tenantId)->where('id', $supplierInvoiceId)->first();
        if (! $po || ! $inv) {
            throw new InvalidArgumentException('Purchase order or supplier invoice not found.');
        }

        $poTotal = BigDecimal::of((string) $po->total_amount);
        $invTotal = BigDecimal::of((string) $inv->total_amount);
        $variancePct = $poTotal->isPositive()
            ? $invTotal->minus($poTotal)->abs()->multipliedBy('100')->dividedBy($poTotal, 4, RoundingMode::HalfUp)
            : BigDecimal::zero()->toScale(4, RoundingMode::HalfUp);

        $tol = BigDecimal::of($tolerancePercent)->toScale(4, RoundingMode::HalfUp);
        $within = ! $variancePct->isGreaterThan($tol);

        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('three_way_match_results')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'purchase_order_id' => $poId,
            'grn_id' => $grnId,
            'supplier_invoice_id' => $supplierInvoiceId,
            'qty_variance_percent' => '0.0000',
            'price_variance_percent' => $variancePct->__toString(),
            'tolerance_percent' => $tol->__toString(),
            'is_within_tolerance' => $within,
            'status' => $within ? 'matched' : 'discrepancy_pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    /**
     * @return array{current: string, d1_30: string, d31_60: string, d61_90: string, d90_plus: string, total: string}
     */
    public function computeAgingBuckets(string $tenantId, string $invoiceType): array
    {
        $table = $invoiceType === 'commercial_invoice' ? 'commercial_invoices' : 'supplier_invoices';
        $dateCol = $invoiceType === 'commercial_invoice' ? 'invoice_date' : 'due_date';

        $invoices = DB::table($table)
            ->where('tenant_id', $tenantId)
            ->get(['id', 'total_amount', "{$dateCol} as ref_date"]);

        $allocMap = DB::table('finance_payment_allocations')
            ->where('tenant_id', $tenantId)
            ->where('invoice_type', $invoiceType)
            ->selectRaw('invoice_id, SUM(invoice_currency_amount) as paid')
            ->groupBy('invoice_id')
            ->pluck('paid', 'invoice_id');

        $today = now('UTC')->startOfDay();
        $buckets = [
            'current' => BigDecimal::zero(),
            'd1_30' => BigDecimal::zero(),
            'd31_60' => BigDecimal::zero(),
            'd61_90' => BigDecimal::zero(),
            'd90_plus' => BigDecimal::zero(),
        ];

        foreach ($invoices as $inv) {
            $paid = (string) ($allocMap[$inv->id] ?? '0');
            $open = BigDecimal::of((string) $inv->total_amount)->minus($paid);
            if (! $open->isPositive()) {
                continue;
            }

            $refDate = $inv->ref_date ? CarbonImmutable::parse((string) $inv->ref_date)->startOfDay() : $today;
            $daysPast = (int) $refDate->diffInDays($today, false);

            if ($daysPast <= 0) {
                $buckets['current'] = $buckets['current']->plus($open);
            } elseif ($daysPast <= 30) {
                $buckets['d1_30'] = $buckets['d1_30']->plus($open);
            } elseif ($daysPast <= 60) {
                $buckets['d31_60'] = $buckets['d31_60']->plus($open);
            } elseif ($daysPast <= 90) {
                $buckets['d61_90'] = $buckets['d61_90']->plus($open);
            } else {
                $buckets['d90_plus'] = $buckets['d90_plus']->plus($open);
            }
        }

        $total = $buckets['current']->plus($buckets['d1_30'])->plus($buckets['d31_60'])->plus($buckets['d61_90'])->plus($buckets['d90_plus']);

        return [
            'current' => $buckets['current']->toScale(4, RoundingMode::HalfUp)->__toString(),
            'd1_30' => $buckets['d1_30']->toScale(4, RoundingMode::HalfUp)->__toString(),
            'd31_60' => $buckets['d31_60']->toScale(4, RoundingMode::HalfUp)->__toString(),
            'd61_90' => $buckets['d61_90']->toScale(4, RoundingMode::HalfUp)->__toString(),
            'd90_plus' => $buckets['d90_plus']->toScale(4, RoundingMode::HalfUp)->__toString(),
            'total' => $total->toScale(4, RoundingMode::HalfUp)->__toString(),
        ];
    }
}
