<?php

declare(strict_types=1);

use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Modules\Commercial\Support\CommercialMath;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('runs exact decimal math, amount in words, full commercial chain, partial invoicing, and enforces immutability trigger', function (): void {
    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        ['id' => $tenantA, 'slug' => 'comm-a-'.Str::random(5), 'status' => 'trial', 'data_region' => 'oci-in', 'created_at' => $now, 'updated_at' => $now],
        ['id' => $tenantB, 'slug' => 'comm-b-'.Str::random(5), 'status' => 'trial', 'data_region' => 'oci-in', 'created_at' => $now, 'updated_at' => $now],
    ]);

    expect(CommercialMath::amountInWords('1234.50', 'USD'))
        ->toBe('One Thousand Two Hundred Thirty Four US Dollars and Fifty Cents Only');

    $ctx = app(TenantContext::class);
    $ctx->set($tenantA);

    try {
        DB::table('organizations')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantA,
            'legal_name' => 'Alpha Spices Pvt Ltd',
            'default_currency' => 'USD',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $partnerA = (string) Str::uuid7();
        DB::table('business_partners')->insert([
            'id' => $partnerA,
            'tenant_id' => $tenantA,
            'company_name' => 'Nordic Imports AB',
            'country_code' => 'SE',
            'preferred_currency' => 'USD',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $wf = app(CommercialWorkflowService::class);
        $qtId = $wf->createQuotation($tenantA, null, [
            'partner_id' => $partnerA,
            'currency_code' => 'USD',
            'incoterm' => 'FOB',
            'named_place' => 'Mundra',
        ], [[
            'description' => 'Cumin Seeds 99.5%',
            'hs_code' => '09093129',
            'quantity' => '1000',
            'uom_code' => 'KG',
            'unit_price' => '3.1250',
            'package_count' => 40,
            'packaging_type' => '25 KG Bag',
            'net_weight_kg' => '1000',
            'gross_weight_kg' => '1008',
        ]]);

        $piId = $wf->convertQuotationToPi($tenantA, $qtId, null);
        $scId = $wf->createSalesContractFromPi($tenantA, $piId, null);
        $orderId = $wf->convertPiToExportOrder($tenantA, $piId, null, 'PO-99');

        expect($scId)->not->toBeEmpty();

        // Partial invoice: 400 KG out of 1000 KG.
        $firstItemId = (string) DB::table('export_order_items')->where('tenant_id', $tenantA)->where('export_order_id', $orderId)->value('id');
        $inv1 = $wf->convertOrderToInvoice($tenantA, $orderId, null, 'commercial_invoice', [$firstItemId => '400']);
        $orderAfter1 = DB::table('export_orders')->where('tenant_id', $tenantA)->where('id', $orderId)->first();
        expect($orderAfter1->status)->toBe('partially_invoiced')
            ->and($orderAfter1->invoiced_amount)->toBe('1250.0000');

        // Remaining invoice: 600 KG.
        $inv2 = $wf->convertOrderToInvoice($tenantA, $orderId, null, 'export_invoice');
        $orderAfter2 = DB::table('export_orders')->where('tenant_id', $tenantA)->where('id', $orderId)->first();
        expect($orderAfter2->status)->toBe('invoiced')
            ->and($orderAfter2->invoiced_amount)->toBe('3125.0000');

        $plId = $wf->generatePackingListFromInvoice($tenantA, $inv2, null);
        $wf->finalizeInvoice($tenantA, $inv1, null);
        $wf->finalizePackingList($tenantA, $plId, null);

        // Database trigger must block financial mutation on finalized invoice (SAVEPOINT keeps outer test txn healthy).
        DB::statement('SAVEPOINT sp_upd');
        $updBlocked = false;
        try {
            DB::table('commercial_invoices')
                ->where('tenant_id', $tenantA)
                ->where('id', $inv1)
                ->update(['total_amount' => '1.0000']);
        } catch (QueryException) {
            $updBlocked = true;
            DB::statement('ROLLBACK TO SAVEPOINT sp_upd');
        }
        DB::statement('RELEASE SAVEPOINT sp_upd');
        expect($updBlocked)->toBeTrue();

        // Database trigger must block deletion of finalized invoice.
        DB::statement('SAVEPOINT sp_del');
        $delBlocked = false;
        try {
            DB::table('commercial_invoices')
                ->where('tenant_id', $tenantA)
                ->where('id', $inv1)
                ->delete();
        } catch (QueryException) {
            $delBlocked = true;
            DB::statement('ROLLBACK TO SAVEPOINT sp_del');
        }
        DB::statement('RELEASE SAVEPOINT sp_del');
        expect($delBlocked)->toBeTrue();
    } finally {
        $ctx->clear();
    }

    // Tenant B must not see Tenant A's invoices under least-privilege apnaexim_app role (RLS enforced).
    $ctx->set($tenantB);
    DB::statement('SAVEPOINT sp_rls');
    try {
        DB::statement('SET LOCAL ROLE apnaexim_app');
        expect(DB::table('commercial_invoices')->count())->toBe(0);
    } finally {
        DB::statement('ROLLBACK TO SAVEPOINT sp_rls');
        DB::statement('RELEASE SAVEPOINT sp_rls');
        $ctx->clear();
    }
});
