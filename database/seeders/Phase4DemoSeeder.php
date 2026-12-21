<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Compliance\Services\EximComplianceService;
use App\Modules\Finance\Services\BankingAndLcService;
use App\Modules\Finance\Services\OperationalFinanceService;
use App\Modules\Finance\Services\RealizationAndProfitabilityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Isolated synthetic local demonstration seeder for Phase 4 Finance, FX, LC, Realization & EXIM Compliance.
 * NEVER invoked by production DatabaseSeeder.
 */
final class Phase4DemoSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = DB::table('tenants')->orderBy('created_at')->first();
        if ($tenant === null) {
            return;
        }
        $tenantId = (string) $tenant->id;
        $now = now('UTC');

        $partner = DB::table('business_partners')->where('tenant_id', $tenantId)->first();
        if ($partner === null) {
            $partnerId = (string) Str::uuid7();
            DB::table('business_partners')->insert([
                'id' => $partnerId,
                'tenant_id' => $tenantId,
                'company_name' => 'Synthetic Gulf Spice Buyers LLC',
                'country_code' => 'AE',
                'preferred_currency' => 'USD',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $partnerId = (string) $partner->id;
        }

        $bankId = (string) Str::uuid7();
        DB::table('org_bank_accounts')->insert([
            'id' => $bankId,
            'tenant_id' => $tenantId,
            'bank_name' => 'Demo EEFC USD Account',
            'account_holder' => 'Demo Exporter Pvt Ltd',
            'account_number_encrypted' => Crypt::encryptString('99900011122233'),
            'account_last4' => '2233',
            'currency_code' => 'USD',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $fin = app(OperationalFinanceService::class);
        $bank = app(BankingAndLcService::class);
        $real = app(RealizationAndProfitabilityService::class);
        $comp = app(EximComplianceService::class);

        $payId = $fin->recordPayment($tenantId, null, [
            'direction' => 'inbound_receipt',
            'payment_type' => 'advance',
            'partner_id' => $partnerId,
            'bank_account_id' => $bankId,
            'payment_method' => 'TT',
            'currency_code' => 'USD',
            'exchange_rate_to_base' => '84.750000',
            'amount' => '12500.00',
            'bank_reference' => 'DEMO-TT-9012',
        ]);
        DB::table('finance_payments')->where('id', $payId)->update(['is_posted' => true, 'status' => 'posted']);

        $bank->importBankStatement($tenantId, $bankId, null, [
            ['transaction_date' => $now->toDateString(), 'direction' => 'credit', 'amount' => '12500.00', 'currency_code' => 'USD', 'bank_reference' => 'DEMO-TT-9012', 'description' => 'Synthetic Demo Advance TT'],
        ]);

        $bank->recordFxRate($tenantId, null, [
            'from_currency' => 'USD',
            'to_currency' => 'INR',
            'rate' => '84.750000',
            'rate_type' => 'official',
            'source_label' => 'Demo FBIL Reference',
            'effective_date' => $now->toDateString(),
        ]);

        $bank->createLc($tenantId, null, [
            'lc_number' => 'DEMO-LC-'.Str::random(5),
            'issuing_bank' => 'Emirates NBD Demo',
            'currency_code' => 'USD',
            'lc_amount' => '45000.00',
            'issue_date' => $now->toDateString(),
            'expiry_date' => now('UTC')->addDays(60)->toDateString(),
            'tolerance_percent' => '5.00',
        ]);

        $real->recordExpense($tenantId, null, [
            'expense_category' => 'customs_clearance',
            'expense_date' => $now->toDateString(),
            'currency_code' => 'INR',
            'exchange_rate_to_base' => '1',
            'actual_amount' => '18500.00',
            'notes' => 'Synthetic Demo CHA & Port Handling',
        ]);

        $comp->recordRegistration($tenantId, null, [
            'registration_type' => 'IEC',
            'registration_number' => 'DEMO-IEC-'.Str::random(5),
            'issuing_authority' => 'DGFT (Synthetic Demo)',
            'expiry_date' => now('UTC')->addDays(90)->toDateString(),
        ]);
        $comp->createRegulatoryRule($tenantId, null, [
            'rule_name' => 'Spices Export Phytosanitary & CRES Check (Demo)',
            'hs_code' => '09093129',
            'effective_date' => $now->toDateString(),
            'source_reference' => 'Spices Board / PQ Order Reference',
        ]);
        $comp->recordGstEntry($tenantId, null, [
            'financial_year_label' => '2026-27',
            'lut_number' => 'DEMO-LUT-2026',
            'invoice_type' => 'export_lut',
            'hsn_code' => '09093129',
            'taxable_value' => '1059375.00',
        ]);
        $comp->recordIncentiveClaim($tenantId, null, [
            'scheme_code' => 'RODTEP',
            'hs_code' => '09093129',
            'official_source_ref' => 'DGFT RoDTEP Schedule (Synthetic Demo)',
            'estimated_benefit' => '10593.75',
        ]);
    }
}
