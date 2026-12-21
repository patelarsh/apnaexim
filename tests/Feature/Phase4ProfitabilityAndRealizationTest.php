<?php

declare(strict_types=1);

use App\Modules\Finance\Services\RealizationAndProfitabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('tracks export realization, prevents duplicate expenses, computes order profitability, and forecasts cash flow', function (): void {
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'prof-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $partnerId = (string) Str::uuid7();
    DB::table('business_partners')->insert([
        'id' => $partnerId,
        'tenant_id' => $tenantId,
        'company_name' => 'Spice Importer Co',
        'country_code' => 'US',
        'preferred_currency' => 'USD',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $orderId = (string) Str::uuid7();
    DB::table('export_orders')->insert([
        'id' => $orderId,
        'tenant_id' => $tenantId,
        'order_number' => 'EO-2026-0100',
        'partner_id' => $partnerId,
        'order_date' => '2026-12-01',
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '84.000000',
        'total_amount' => '10000.0000',
        'status' => 'confirmed',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $ciId = (string) Str::uuid7();
    DB::table('commercial_invoices')->insert([
        'id' => $ciId,
        'tenant_id' => $tenantId,
        'invoice_number' => 'CI-2026-0100',
        'export_order_id' => $orderId,
        'partner_id' => $partnerId,
        'invoice_date' => '2026-12-05',
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '84.000000',
        'total_amount' => '10000.0000',
        'status' => 'finalized',
        'is_finalized' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $svc = app(RealizationAndProfitabilityService::class);

    // 1. Export Realization (partial 6000 of 10000)
    $erId = $svc->recordExportRealization($tenantId, null, [
        'export_invoice_id' => $ciId,
        'shipping_bill_ref' => 'SB-992104',
        'expected_realization_date' => '2027-03-05',
        'realized_amount' => '6000',
        'firc_fira_ref' => 'FIRC-HDFC-001',
    ]);
    expect(DB::table('export_realizations')->where('id', $erId)->value('status'))->toBe('partial');

    // 2. Operational expense + duplicate prevention
    $svc->recordExpense($tenantId, null, [
        'expense_category' => 'customs_clearance',
        'expense_date' => '2026-12-06',
        'export_order_id' => $orderId,
        'currency_code' => 'INR',
        'exchange_rate_to_base' => '1',
        'actual_amount' => '40000',
        'source_dedup_hash' => 'cha-bill-1',
    ]);
    expect(fn () => $svc->recordExpense($tenantId, null, [
        'expense_category' => 'customs_clearance',
        'expense_date' => '2026-12-06',
        'actual_amount' => '40000',
        'source_dedup_hash' => 'cha-bill-1',
    ]))->toThrow(InvalidArgumentException::class);

    // 3. Order Profitability: 840,000 revenue - 40,000 expense = 800,000 (provisional)
    $prof = $svc->computeOrderProfitability($tenantId, $orderId);
    expect($prof['revenue_base'])->toBe('840000.0000')
        ->and($prof['net_contribution_base'])->toBe('800000.0000')
        ->and($prof['is_provisional'])->toBeTrue();

    // 4. Cash flow forecast: 4000 open inflow - 40000 pending expense
    $cf = $svc->computeCashFlowForecast($tenantId);
    expect($cf['expected_inflows'])->toBe('4000.0000')
        ->and($cf['expected_outflows'])->toBe('40000.0000');
});
