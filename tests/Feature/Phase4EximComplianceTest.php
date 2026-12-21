<?php

declare(strict_types=1);

use App\Modules\Compliance\Services\EximComplianceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('tracks Indian EXIM registrations, auto-creates renewal deadlines, versions regulatory rules without retrospective mutation, and logs screening/GST/incentives', function (): void {
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'cmp-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $svc = app(EximComplianceService::class);

    // 1. Registration + automatic compliance calendar renewal entry
    $svc->recordRegistration($tenantId, null, [
        'registration_type' => 'SPICES_BOARD_CRES',
        'registration_number' => 'SB-CRES-99102',
        'issuing_authority' => 'Spices Board India',
        'expiry_date' => '2027-03-31',
    ]);
    expect(DB::table('compliance_calendar_items')->where('tenant_id', $tenantId)->count())->toBe(1);

    // 2. Regulatory rule versioning (unverified when no source vs verified with official source + superseding preserves v1)
    $unverifiedId = $svc->createRegulatoryRule($tenantId, null, [
        'rule_name' => 'Draft Spice Moisture Note',
        'effective_date' => '2026-01-01',
    ]);
    expect(DB::table('regulatory_rules')->where('id', $unverifiedId)->value('verification_status'))->toBe('unverified');

    $v1Id = $svc->createRegulatoryRule($tenantId, null, [
        'rule_name' => 'Cumin Export Phytosanitary Requirement',
        'hs_code' => '09093129',
        'effective_date' => '2026-01-01',
        'source_reference' => 'DGFT Notification 12/2026',
    ]);
    $v2Id = $svc->supersedeRegulatoryRule($tenantId, $v1Id, null, [
        'effective_date' => '2026-07-01',
        'source_reference' => 'DGFT Notification 45/2026',
    ]);

    expect(DB::table('regulatory_rules')->where('id', $v1Id)->value('superseded_date'))->toBe('2026-07-01')
        ->and(DB::table('regulatory_rules')->where('id', $v2Id)->value('rule_version'))->toBe(2);

    // 3. GST/LUT, Incentive Claim, and Trade Screening
    $gstId = $svc->recordGstEntry($tenantId, null, ['financial_year_label' => '2026-27', 'lut_number' => 'AD240426001234', 'invoice_type' => 'export_lut', 'taxable_value' => '840000']);
    $incId = $svc->recordIncentiveClaim($tenantId, null, ['scheme_code' => 'RODTEP', 'hs_code' => '09093129', 'estimated_benefit' => '8400']);
    $scrId = $svc->recordScreening($tenantId, null, ['subject_type' => 'partner', 'subject_id' => (string) Str::uuid7(), 'review_type' => 'sanctions_manual', 'screening_source' => 'Manual Compliance Review', 'verification_status' => 'manual_approved']);

    expect(DB::table('gst_tax_records')->where('id', $gstId)->exists())->toBeTrue()
        ->and(DB::table('export_incentive_claims')->where('id', $incId)->value('scheme_code'))->toBe('RODTEP')
        ->and(DB::table('trade_screening_records')->where('id', $scrId)->value('verification_status'))->toBe('manual_approved');
});
