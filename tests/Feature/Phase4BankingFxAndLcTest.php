<?php

declare(strict_types=1);

use App\Modules\Finance\Services\BankingAndLcService;
use App\Modules\Finance\Services\OperationalFinanceService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('deduplicates bank statement imports, reconciles payments, tracks FX snapshots, and enforces LC tolerance limits', function (): void {
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'bnk-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $bankId = (string) Str::uuid7();
    DB::table('org_bank_accounts')->insert([
        'id' => $bankId,
        'tenant_id' => $tenantId,
        'bank_name' => 'HDFC Bank EEFC USD',
        'account_holder' => 'Alpha Spice Exports Pvt Ltd',
        'account_number_encrypted' => Crypt::encryptString('50200012345678'),
        'account_last4' => '5678',
        'currency_code' => 'USD',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $partnerId = (string) Str::uuid7();
    DB::table('business_partners')->insert([
        'id' => $partnerId,
        'tenant_id' => $tenantId,
        'company_name' => 'Euro Spices GmbH',
        'country_code' => 'DE',
        'preferred_currency' => 'USD',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $svc = app(BankingAndLcService::class);
    $fin = app(OperationalFinanceService::class);

    // 1. Bank statement import deduplication
    $lines = [
        ['transaction_date' => '2026-12-20', 'direction' => 'credit', 'amount' => '5000.00', 'currency_code' => 'USD', 'bank_reference' => 'UTR-881', 'description' => 'Inward TT'],
    ];
    $res1 = $svc->importBankStatement($tenantId, $bankId, null, $lines);
    $res2 = $svc->importBankStatement($tenantId, $bankId, null, $lines);
    expect($res1['inserted'])->toBe(1)
        ->and($res2['inserted'])->toBe(0)
        ->and($res2['duplicates_skipped'])->toBe(1);

    // 2. Reconcile bank transaction against posted payment
    $payId = $fin->recordPayment($tenantId, null, [
        'direction' => 'inbound_receipt',
        'partner_id' => $partnerId,
        'currency_code' => 'USD',
        'amount' => '5000',
    ]);
    DB::table('finance_payments')->where('id', $payId)->update(['is_posted' => true, 'status' => 'posted']);
    $btId = (string) DB::table('bank_transactions')->where('tenant_id', $tenantId)->value('id');
    $svc->matchAndApproveReconciliation($tenantId, $btId, $payId, (string) Str::uuid7());

    expect(DB::table('finance_payments')->where('id', $payId)->value('is_bank_verified'))->toBeTrue();

    // 3. FX snapshot
    $fxId = $svc->recordFxRate($tenantId, null, [
        'from_currency' => 'USD',
        'to_currency' => 'INR',
        'rate' => '84.625000',
        'rate_type' => 'official',
        'source_label' => 'FBIL Reference Rate',
        'effective_date' => '2026-12-21',
    ]);
    expect(DB::table('fx_rate_snapshots')->where('id', $fxId)->value('rate'))->toBe('84.625000');

    // 4. LC creation and presentation tolerance enforcement (10,000 + 5% = 10,500 max)
    $lcId = $svc->createLc($tenantId, null, [
        'lc_number' => 'LC-DE-2026-01',
        'issuing_bank' => 'Deutsche Bank AG',
        'currency_code' => 'USD',
        'lc_amount' => '10000',
        'issue_date' => '2026-12-01',
        'expiry_date' => '2027-02-28',
        'tolerance_percent' => '5',
    ]);

    $svc->recordLcPresentation($tenantId, $lcId, null, ['presentation_number' => 'PRES-1', 'presented_amount' => '10400']);
    expect(fn () => $svc->recordLcPresentation($tenantId, $lcId, null, ['presentation_number' => 'PRES-2', 'presented_amount' => '200']))
        ->toThrow(InvalidArgumentException::class);
});
