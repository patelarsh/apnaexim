<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Documents\Services\DocumentBrandingService;
use App\Modules\Documents\Services\DocumentEngineService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('buyer preferred template family overrides org default in document snapshot and SVG scripts are stripped', function (): void {
    $this->seed(PermissionSeeder::class);

    $tenantId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    $partnerId = (string) Str::uuid7();
    $invoiceId = (string) Str::uuid7();

    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'buyer-pref-co', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
    DB::table('organizations')->insert(['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'legal_name' => 'Buyer Pref Co', 'country_code' => 'IN', 'document_template_family' => 'international_trade', 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'Owner', 'email' => 'owner@buyerpref.test', 'password' => bcrypt('Secret!123'), 'email_verified_at' => now('UTC'), 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);

    $membershipId = (string) Str::uuid7();
    DB::table('memberships')->insert(['id' => $membershipId, 'tenant_id' => $tenantId, 'user_id' => $userId, 'status' => 'active', 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
    $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->value('id');
    DB::table('membership_roles')->insert(['tenant_id' => $tenantId, 'membership_id' => $membershipId, 'role_id' => $ownerRoleId]);

    DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenantId]);

    DB::table('business_partners')->insert([
        'id' => $partnerId,
        'tenant_id' => $tenantId,
        'company_name' => 'Euro Spice GmbH',
        'country_code' => 'DE',
        'preferred_template_family' => 'classic_corporate',
        'document_preferences' => json_encode(['declaration_text' => 'Buyer-specific EU origin declaration.']),
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ]);

    DB::table('commercial_invoices')->insert([
        'id' => $invoiceId,
        'tenant_id' => $tenantId,
        'invoice_number' => 'CI-PREF-01',
        'partner_id' => $partnerId,
        'invoice_date' => '2026-12-21',
        'currency_code' => 'EUR',
        'incoterm' => 'CIF',
        'subtotal' => '1000.0000',
        'total_amount' => '1000.0000',
        'status' => 'draft',
        'is_finalized' => false,
        'created_by' => $userId,
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ]);

    /** @var DocumentEngineService $engine */
    $engine = app(DocumentEngineService::class);
    $snapshot = $engine->buildSnapshot($tenantId, 'commercial_invoice', $invoiceId, 'commercial_invoice');

    expect($snapshot['branding']['template_family'])->toBe('classic_corporate')
        ->and($snapshot['branding']['declaration_text'])->toBe('Buyer-specific EU origin declaration.');

    /** @var DocumentBrandingService $branding */
    $branding = app(DocumentBrandingService::class);
    $cleanSvg = $branding->sanitizeSvg('<svg onload="alert(1)"><script>evil()</script><rect width="10" height="10"/></svg>');
    expect($cleanSvg)->not->toContain('<script>')
        ->and($cleanSvg)->not->toContain('onload=');
});

test('shipment document pack and connected export workspace load cleanly for authorized user', function (): void {
    $this->seed(PermissionSeeder::class);

    $tenantId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    $partnerId = (string) Str::uuid7();
    $qtId = (string) Str::uuid7();

    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'pack-co', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
    DB::table('organizations')->insert(['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'legal_name' => 'Pack Co', 'country_code' => 'IN', 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'Owner', 'email' => 'owner@packco.test', 'password' => bcrypt('Secret!123'), 'email_verified_at' => now('UTC'), 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);

    $membershipId = (string) Str::uuid7();
    DB::table('memberships')->insert(['id' => $membershipId, 'tenant_id' => $tenantId, 'user_id' => $userId, 'status' => 'active', 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
    $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->value('id');
    DB::table('membership_roles')->insert(['tenant_id' => $tenantId, 'membership_id' => $membershipId, 'role_id' => $ownerRoleId]);

    DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenantId]);

    DB::table('business_partners')->insert([
        'id' => $partnerId,
        'tenant_id' => $tenantId,
        'company_name' => 'Gulf Foods LLC',
        'country_code' => 'AE',
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ]);

    DB::table('quotations')->insert([
        'id' => $qtId,
        'tenant_id' => $tenantId,
        'quotation_number' => 'QT-WS-01',
        'partner_id' => $partnerId,
        'quotation_date' => '2026-12-21',
        'currency_code' => 'USD',
        'incoterm' => 'FOB',
        'subtotal' => '500.0000',
        'total_amount' => '500.0000',
        'status' => 'draft',
        'created_by' => $userId,
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ]);

    $user = User::findOrFail($userId);

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenantId])
        ->get('/documents/shipment-pack')
        ->assertOk();

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenantId])
        ->get("/commercial/workspace/quotations/{$qtId}")
        ->assertOk();

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenantId])
        ->get('/settings/document-branding')
        ->assertOk();
});
