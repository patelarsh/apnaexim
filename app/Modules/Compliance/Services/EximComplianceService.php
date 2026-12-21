<?php

declare(strict_types=1);

namespace App\Modules\Compliance\Services;

use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class EximComplianceService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordRegistration(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('compliance_registrations')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'registration_type' => strtoupper((string) $data['registration_type']),
            'registration_number' => strtoupper(trim((string) $data['registration_number'])),
            'issuing_authority' => $data['issuing_authority'] ?? null,
            'port_code' => $data['port_code'] ?? null,
            'issue_date' => $data['issue_date'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'renewal_date' => $data['renewal_date'] ?? null,
            'verification_status' => (string) ($data['verification_status'] ?? 'pending_verification'),
            'responsible_user_id' => $userId,
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (! empty($data['expiry_date'])) {
            $this->addCalendarItem($tenantId, $userId, [
                'title' => "{$data['registration_type']} Renewal ({$data['registration_number']})",
                'category' => 'registration_renewal',
                'reference_type' => 'compliance_registration',
                'reference_id' => $id,
                'due_date' => (string) $data['expiry_date'],
                'priority' => 'high',
                'risk_severity' => 'high',
            ]);
        }

        $this->audit->record('compliance.registration_recorded', 'compliance_registration', $id, after: ['type' => $data['registration_type'], 'number' => $data['registration_number']], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRegulatoryRule(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        $verStatus = ! empty($data['official_source_url']) || ! empty($data['source_reference'])
            ? (string) ($data['verification_status'] ?? 'verified')
            : 'unverified';

        DB::table('regulatory_rules')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'rule_name' => (string) $data['rule_name'],
            'jurisdiction' => (string) ($data['jurisdiction'] ?? 'IN'),
            'hs_code' => $data['hs_code'] ?? null,
            'activity_type' => (string) ($data['activity_type'] ?? 'export'),
            'country_code' => isset($data['country_code']) && $data['country_code'] !== '' ? strtoupper((string) $data['country_code']) : null,
            'effective_date' => (string) $data['effective_date'],
            'superseded_date' => $data['superseded_date'] ?? null,
            'official_source_url' => $data['official_source_url'] ?? null,
            'source_reference' => $data['source_reference'] ?? null,
            'last_reviewed_at' => $now->toDateString(),
            'rule_version' => (int) ($data['rule_version'] ?? 1),
            'verification_status' => $verStatus,
            'required_documents_json' => isset($data['required_documents']) ? json_encode($data['required_documents']) : null,
            'compliance_deadline_days' => isset($data['compliance_deadline_days']) ? (int) $data['compliance_deadline_days'] : null,
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('compliance.rule_created', 'regulatory_rule', $id, after: ['rule_name' => $data['rule_name'], 'verification_status' => $verStatus], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * Supersede an existing rule with a new version without mutating historical effective-date behavior.
     *
     * @param  array<string, mixed>  $newData
     */
    public function supersedeRegulatoryRule(string $tenantId, string $oldRuleId, ?string $userId, array $newData): string
    {
        return DB::transaction(function () use ($tenantId, $oldRuleId, $userId, $newData): string {
            $old = DB::table('regulatory_rules')->where('tenant_id', $tenantId)->where('id', $oldRuleId)->lockForUpdate()->first();
            if (! $old) {
                throw new InvalidArgumentException('Regulatory rule not found.');
            }

            $effective = (string) $newData['effective_date'];
            if ($effective <= (string) $old->effective_date) {
                throw new InvalidArgumentException('New rule effective date must be after the superseded rule effective date.');
            }

            DB::table('regulatory_rules')->where('tenant_id', $tenantId)->where('id', $oldRuleId)->update([
                'superseded_date' => $effective,
                'updated_at' => now('UTC'),
            ]);

            $newData['rule_version'] = ((int) $old->rule_version) + 1;
            $newData['rule_name'] = $newData['rule_name'] ?? $old->rule_name;

            return $this->createRegulatoryRule($tenantId, $userId, $newData);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordGstEntry(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('gst_tax_records')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'financial_year_label' => (string) $data['financial_year_label'],
            'lut_number' => $data['lut_number'] ?? null,
            'lut_valid_from' => $data['lut_valid_from'] ?? null,
            'lut_valid_to' => $data['lut_valid_to'] ?? null,
            'invoice_type' => (string) $data['invoice_type'],
            'invoice_id' => $data['invoice_id'] ?? null,
            'hsn_code' => $data['hsn_code'] ?? null,
            'taxable_value' => BigDecimal::of((string) ($data['taxable_value'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'cgst_amount' => BigDecimal::of((string) ($data['cgst_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'sgst_amount' => BigDecimal::of((string) ($data['sgst_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'igst_amount' => BigDecimal::of((string) ($data['igst_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'is_recoverable' => (bool) ($data['is_recoverable'] ?? false),
            'refund_status' => (string) ($data['refund_status'] ?? 'not_applicable'),
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('compliance.gst_recorded', 'gst_tax_record', $id, after: ['invoice_type' => $data['invoice_type']], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordIncentiveClaim(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('export_incentive_claims')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'scheme_code' => strtoupper((string) $data['scheme_code']),
            'export_invoice_id' => $data['export_invoice_id'] ?? null,
            'shipping_bill_ref' => $data['shipping_bill_ref'] ?? null,
            'hs_code' => $data['hs_code'] ?? null,
            'official_source_ref' => $data['official_source_ref'] ?? null,
            'effective_rate_percent' => BigDecimal::of((string) ($data['effective_rate_percent'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'estimated_benefit' => BigDecimal::of((string) ($data['estimated_benefit'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'claimed_amount' => BigDecimal::of((string) ($data['claimed_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'approved_amount' => BigDecimal::of((string) ($data['approved_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'received_amount' => BigDecimal::of((string) ($data['received_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'application_ref' => $data['application_ref'] ?? null,
            'deadline_date' => $data['deadline_date'] ?? null,
            'status' => (string) ($data['status'] ?? 'review'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('compliance.incentive_recorded', 'export_incentive_claim', $id, after: ['scheme_code' => $data['scheme_code']], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addCalendarItem(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('compliance_calendar_items')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'title' => (string) $data['title'],
            'category' => (string) ($data['category'] ?? 'general'),
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'due_date' => (string) $data['due_date'],
            'priority' => (string) ($data['priority'] ?? 'medium'),
            'risk_severity' => (string) ($data['risk_severity'] ?? 'medium'),
            'responsible_user_id' => $userId,
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordScreening(string $tenantId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('trade_screening_records')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'subject_type' => (string) $data['subject_type'],
            'subject_id' => (string) $data['subject_id'],
            'review_type' => (string) $data['review_type'],
            'screening_source' => (string) $data['screening_source'],
            'verification_status' => (string) ($data['verification_status'] ?? 'unverified'),
            'reviewed_by' => $userId,
            'reviewed_at' => $now,
            'evidence_notes' => $data['evidence_notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('compliance.trade_screening_recorded', 'trade_screening_record', $id, after: ['status' => $data['verification_status'] ?? 'unverified'], tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }
}
