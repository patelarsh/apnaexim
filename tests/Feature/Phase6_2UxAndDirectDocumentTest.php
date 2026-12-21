<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('global search returns quick actions, synonym matches, and enforces strict tenant isolation', function (): void {
    $this->seed(PermissionSeeder::class);

    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();
    $userAId = (string) Str::uuid7();
    $partnerAId = (string) Str::uuid7();
    $partnerBId = (string) Str::uuid7();

    DB::table('tenants')->insert([
        ['id' => $tenantA, 'slug' => 'ux-org-a', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()],
        ['id' => $tenantB, 'slug' => 'ux-org-b', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('users')->insert(['id' => $userAId, 'name' => 'UX User A', 'email' => 'uxa@example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()]);
    $memAId = (string) Str::uuid7();
    DB::table('memberships')->insert(['id' => $memAId, 'tenant_id' => $tenantA, 'user_id' => $userAId, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->where('scope', 'organization')->value('id');
    DB::table('membership_roles')->insert(['tenant_id' => $tenantA, 'membership_id' => $memAId, 'role_id' => $ownerRoleId]);

    DB::table('business_partners')->insert([
        ['id' => $partnerAId, 'tenant_id' => $tenantA, 'company_name' => 'Alpha Spice Buyer', 'country_code' => 'AE', 'created_at' => now(), 'updated_at' => now()],
        ['id' => $partnerBId, 'tenant_id' => $tenantB, 'company_name' => 'Secret Tenant B Buyer', 'country_code' => 'US', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('commercial_invoices')->insert([
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantA, 'partner_id' => $partnerAId, 'invoice_number' => 'CI-ALPHA-99', 'invoice_date' => '2026-12-21', 'currency_code' => 'USD', 'total_amount' => '1500.0000', 'status' => 'finalized', 'created_at' => now(), 'updated_at' => now()],
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantB, 'partner_id' => $partnerBId, 'invoice_number' => 'CI-BETA-SECRET', 'invoice_date' => '2026-12-21', 'currency_code' => 'USD', 'total_amount' => '9999.0000', 'status' => 'finalized', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $userA = User::findOrFail($userAId);
    $this->actingAs($userA)->withSession(['active_tenant_id' => $tenantA]);

    $res = $this->getJson('/api/search?q=invoice')->assertOk()->json();
    expect(collect($res['features'])->pluck('title')->all())->toContain('Create Commercial Invoice');

    $recRes = $this->getJson('/api/search?q=CI-')->assertOk()->json();
    $titles = collect($recRes['records'])->pluck('title')->all();
    expect($titles)->toContain('CI-ALPHA-99')
        ->and($titles)->not->toContain('CI-BETA-SECRET');

    $this->post('/workspace/mode', ['workspace_mode' => 'business'])->assertRedirect();
    expect(DB::table('users')->where('id', $userAId)->value('workspace_mode'))->toBe('business');
});

test('direct commercial invoice creation works without prior inquiry, costing, or order', function (): void {
    $this->seed(PermissionSeeder::class);

    $tenantId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    $partnerId = (string) Str::uuid7();

    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'direct-inv', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'Direct Exporter', 'email' => 'direct@example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()]);
    $memId = (string) Str::uuid7();
    DB::table('memberships')->insert(['id' => $memId, 'tenant_id' => $tenantId, 'user_id' => $userId, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->where('scope', 'organization')->value('id');
    DB::table('membership_roles')->insert(['tenant_id' => $tenantId, 'membership_id' => $memId, 'role_id' => $ownerRoleId]);
    DB::table('business_partners')->insert(['id' => $partnerId, 'tenant_id' => $tenantId, 'company_name' => 'Direct Buyer LLC', 'country_code' => 'AE', 'created_at' => now(), 'updated_at' => now()]);

    $user = User::findOrFail($userId);
    $this->actingAs($user)->withSession(['active_tenant_id' => $tenantId]);

    $this->get('/documents/create?type=commercial_invoice')->assertOk();

    $this->post('/documents/direct', [
        'doc_type' => 'commercial_invoice',
        'partner_id' => $partnerId,
        'doc_date' => '2026-12-21',
        'currency_code' => 'USD',
        'action_mode' => 'save_draft',
        'items' => [
            ['product_name' => 'Cumin Seeds 99%', 'hs_code' => '09093129', 'quantity' => '100', 'uom_code' => 'KG', 'unit_price' => '3.50'],
        ],
    ])->assertRedirect();

    $inv = DB::table('commercial_invoices')->where('tenant_id', $tenantId)->first();
    expect($inv)->not->toBeNull()
        ->and($inv->total_amount)->toBe('350.0000')
        ->and($inv->export_order_id)->toBeNull();
});
