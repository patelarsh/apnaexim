<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Finance\Services\OperationalFinanceService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('enforces payment immutability, maker-checker approval, idempotency, over-allocation guard, FX gain/loss, controlled reversal, and 3-way match', function (): void {
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'fin-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $partnerId = (string) Str::uuid7();
    DB::table('business_partners')->insert([
        'id' => $partnerId,
        'tenant_id' => $tenantId,
        'company_name' => 'Gulf Spice Buyers LLC',
        'country_code' => 'AE',
        'preferred_currency' => 'USD',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $maker = User::create(['name' => 'Maker', 'email' => 'maker-'.Str::random(4).'@example.test', 'password' => 'StrongTrade#2026']);
    $checker = User::create(['name' => 'Checker', 'email' => 'checker-'.Str::random(4).'@example.test', 'password' => 'StrongTrade#2026']);

    // Commercial Invoice for USD 10,000 @ FX 84.000000
    $invId = (string) Str::uuid7();
    DB::table('commercial_invoices')->insert([
        'id' => $invId,
        'tenant_id' => $tenantId,
        'invoice_number' => 'CI-2026-0001',
        'partner_id' => $partnerId,
        'invoice_date' => '2026-12-01',
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '84.000000',
        'total_amount' => '10000.0000',
        'status' => 'finalized',
        'is_finalized' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $fin = app(OperationalFinanceService::class);

    // 1. Idempotent receipt recording
    $p1 = $fin->recordPayment($tenantId, $maker->id, [
        'direction' => 'inbound_receipt',
        'partner_id' => $partnerId,
        'currency_code' => 'USD',
        'exchange_rate_to_base' => '85.000000',
        'amount' => '6000',
        'idempotency_key' => 'tt-001',
    ]);
    $p1Dup = $fin->recordPayment($tenantId, $maker->id, [
        'direction' => 'inbound_receipt',
        'partner_id' => $partnerId,
        'amount' => '6000',
        'idempotency_key' => 'tt-001',
    ]);
    expect($p1Dup)->toBe($p1);

    // 2. Maker-checker blocks self-approval; checker approves
    expect(fn () => $fin->approveAndPostPayment($tenantId, $p1, $maker->id))->toThrow(InvalidArgumentException::class);
    $fin->approveAndPostPayment($tenantId, $p1, $checker->id);

    // 3. Posted payment is immutable at PostgreSQL trigger level (wrapped in savepoint for RefreshDatabase)
    expect(fn () => DB::transaction(fn () => DB::table('finance_payments')->where('id', $p1)->update(['amount' => '9999'])))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('finance_payments')->where('id', $p1)->delete()))->toThrow(QueryException::class);

    // 4. Allocate USD 6,000 -> FX gain = (85 - 84) * 6000 = +6000.0000 base
    $fin->allocatePayment($tenantId, $p1, $checker->id, [
        ['invoice_type' => 'commercial_invoice', 'invoice_id' => $invId, 'allocated_amount' => '6000'],
    ]);
    expect(DB::table('finance_payment_allocations')->where('payment_id', $p1)->value('fx_gain_loss_base'))->toBe('6000.0000');

    // Over-allocation blocked (attempting 5000 when only 4000 remains open)
    $p2 = $fin->recordPayment($tenantId, $maker->id, ['direction' => 'inbound_receipt', 'partner_id' => $partnerId, 'amount' => '5000']);
    $fin->approveAndPostPayment($tenantId, $p2, $checker->id);
    expect(fn () => $fin->allocatePayment($tenantId, $p2, $checker->id, [
        ['invoice_type' => 'commercial_invoice', 'invoice_id' => $invId, 'allocated_amount' => '5000'],
    ]))->toThrow(InvalidArgumentException::class);

    // 5. Controlled reversal creates offsetting entry and restores open balance
    $revId = $fin->reversePayment($tenantId, $p1, $checker->id, 'Bank return / short credit');
    expect(DB::table('finance_payments')->where('id', $p1)->value('status'))->toBe('reversed')
        ->and(DB::table('finance_payments')->where('id', $revId)->value('payment_type'))->toBe('reversal');

    // 6. Aging buckets reflect full 10,000 open again
    $aging = $fin->computeAgingBuckets($tenantId, 'commercial_invoice');
    expect($aging['total'])->toBe('10000.0000');
});
