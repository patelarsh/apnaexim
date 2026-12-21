<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class BankingAndLcService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Import bank statement lines with SHA-256 deduplication per bank account.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array{inserted: int, duplicates_skipped: int}
     */
    public function importBankStatement(string $tenantId, string $bankAccountId, ?string $userId, array $lines): array
    {
        $inserted = 0;
        $skipped = 0;
        $now = now('UTC');

        foreach ($lines as $line) {
            $amt = BigDecimal::of((string) $line['amount'])->toScale(4, RoundingMode::HalfUp);
            $dir = (string) $line['direction'];
            $date = (string) $line['transaction_date'];
            $ref = (string) ($line['bank_reference'] ?? '');
            $desc = (string) ($line['description'] ?? '');

            $hash = hash('sha256', "{$bankAccountId}|{$date}|{$dir}|{$amt->__toString()}|{$ref}|{$desc}");

            $exists = DB::table('bank_transactions')
                ->where('tenant_id', $tenantId)
                ->where('bank_account_id', $bankAccountId)
                ->where('statement_hash', $hash)
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            DB::table('bank_transactions')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'bank_account_id' => $bankAccountId,
                'transaction_date' => $date,
                'value_date' => $line['value_date'] ?? $date,
                'direction' => $dir,
                'amount' => $amt->__toString(),
                'currency_code' => strtoupper((string) ($line['currency_code'] ?? 'USD')),
                'bank_reference' => $ref ?: null,
                'description' => $desc ?: null,
                'statement_hash' => $hash,
                'reconciliation_status' => 'unmatched',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $inserted++;
        }

        $this->audit->record('finance.bank_statement_imported', 'org_bank_account', $bankAccountId, after: ['inserted' => $inserted, 'duplicates_skipped' => $skipped], tenantId: $tenantId, actorUserId: $userId);

        return ['inserted' => $inserted, 'duplicates_skipped' => $skipped];
    }

    public function matchAndApproveReconciliation(string $tenantId, string $bankTxId, string $paymentId, string $approverId): void
    {
        DB::transaction(function () use ($tenantId, $bankTxId, $paymentId, $approverId): void {
            $tx = DB::table('bank_transactions')->where('tenant_id', $tenantId)->where('id', $bankTxId)->lockForUpdate()->first();
            $pay = DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->lockForUpdate()->first();

            if (! $tx || ! $pay) {
                throw new InvalidArgumentException('Bank transaction or payment not found.');
            }
            if ((string) $tx->currency_code !== (string) $pay->currency_code) {
                throw new InvalidArgumentException('Currency mismatch between bank transaction and payment.');
            }

            $now = now('UTC');
            DB::table('bank_transactions')->where('tenant_id', $tenantId)->where('id', $bankTxId)->update([
                'reconciliation_status' => 'approved',
                'matched_payment_id' => $paymentId,
                'approved_by' => $approverId,
                'approved_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('finance_payments')->where('tenant_id', $tenantId)->where('id', $paymentId)->update([
                'is_bank_verified' => true,
                'verified_by' => $approverId,
                'verified_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit->record('finance.bank_reconciled', 'bank_transaction', $bankTxId, after: ['matched_payment_id' => $paymentId], tenantId: $tenantId, actorUserId: $approverId);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordFxRate(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('fx_rate_snapshots')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'from_currency' => strtoupper((string) $data['from_currency']),
            'to_currency' => strtoupper((string) $data['to_currency']),
            'rate' => BigDecimal::of((string) $data['rate'])->toScale(6, RoundingMode::HalfUp)->__toString(),
            'rate_type' => (string) ($data['rate_type'] ?? 'manual_override'),
            'source_label' => (string) ($data['source_label'] ?? 'Manual Authorized Entry'),
            'effective_date' => (string) ($data['effective_date'] ?? $now->toDateString()),
            'entered_by' => $userId,
            'reason' => $data['reason'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('finance.fx_rate_recorded', 'fx_rate_snapshot', $id, after: ['pair' => "{$data['from_currency']}/{$data['to_currency']}", 'rate' => $data['rate']], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createLc(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('letters_of_credit')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'lc_number' => strtoupper(trim((string) $data['lc_number'])),
            'lc_type' => (string) ($data['lc_type'] ?? 'export_received'),
            'applicant_partner_id' => $data['applicant_partner_id'] ?? null,
            'beneficiary_partner_id' => $data['beneficiary_partner_id'] ?? null,
            'issuing_bank' => (string) $data['issuing_bank'],
            'advising_bank' => $data['advising_bank'] ?? null,
            'confirming_bank' => $data['confirming_bank'] ?? null,
            'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'USD')),
            'lc_amount' => BigDecimal::of((string) $data['lc_amount'])->toScale(4, RoundingMode::HalfUp)->__toString(),
            'utilized_amount' => '0.0000',
            'issue_date' => (string) $data['issue_date'],
            'expiry_date' => (string) $data['expiry_date'],
            'latest_shipment_date' => $data['latest_shipment_date'] ?? null,
            'presentation_deadline_days' => (int) ($data['presentation_deadline_days'] ?? 21),
            'applicable_rules' => (string) ($data['applicable_rules'] ?? 'UCP 600'),
            'partial_shipments_allowed' => (bool) ($data['partial_shipments_allowed'] ?? false),
            'transshipment_allowed' => (bool) ($data['transshipment_allowed'] ?? false),
            'tolerance_percent' => BigDecimal::of((string) ($data['tolerance_percent'] ?? '0'))->toScale(2, RoundingMode::HalfUp)->__toString(),
            'status' => 'active',
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('finance.lc_created', 'letter_of_credit', $id, after: ['lc_number' => $data['lc_number']], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordLcPresentation(string $tenantId, string $lcId, ?string $userId, array $data): string
    {
        return DB::transaction(function () use ($tenantId, $lcId, $userId, $data): string {
            $lc = DB::table('letters_of_credit')->where('tenant_id', $tenantId)->where('id', $lcId)->lockForUpdate()->first();
            if (! $lc) {
                throw new InvalidArgumentException('Letter of Credit not found.');
            }

            $presented = BigDecimal::of((string) $data['presented_amount'])->toScale(4, RoundingMode::HalfUp);
            $maxWithTol = BigDecimal::of((string) $lc->lc_amount)
                ->multipliedBy(BigDecimal::one()->plus(BigDecimal::of((string) $lc->tolerance_percent)->dividedBy('100', 6, RoundingMode::HalfUp)))
                ->toScale(4, RoundingMode::HalfUp);
            $newUtilized = BigDecimal::of((string) $lc->utilized_amount)->plus($presented)->toScale(4, RoundingMode::HalfUp);

            if ($newUtilized->isGreaterThan($maxWithTol)) {
                throw new InvalidArgumentException("LC presentation ({$newUtilized}) exceeds LC limit with tolerance ({$maxWithTol}).");
            }

            $presId = (string) Str::uuid7();
            $now = now('UTC');

            DB::table('lc_presentations')->insert([
                'id' => $presId,
                'tenant_id' => $tenantId,
                'lc_id' => $lcId,
                'shipment_id' => $data['shipment_id'] ?? null,
                'presentation_number' => (string) $data['presentation_number'],
                'presentation_date' => (string) ($data['presentation_date'] ?? $now->toDateString()),
                'presented_amount' => $presented->__toString(),
                'discrepancy_notes' => $data['discrepancy_notes'] ?? null,
                'acceptance_status' => ! empty($data['discrepancy_notes']) ? 'discrepancy_noted' : 'pending_review',
                'maturity_date' => $data['maturity_date'] ?? null,
                'reviewed_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('letters_of_credit')->where('tenant_id', $tenantId)->where('id', $lcId)->update([
                'utilized_amount' => $newUtilized->__toString(),
                'status' => $newUtilized->isGreaterThanOrEqualTo($lc->lc_amount) ? 'utilized' : 'active',
                'updated_at' => $now,
            ]);

            $this->audit->record('finance.lc_presentation_recorded', 'lc_presentation', $presId, after: ['lc_id' => $lcId, 'presented_amount' => $presented->__toString()], tenantId: $tenantId, actorUserId: $userId);

            return $presId;
        });
    }
}
