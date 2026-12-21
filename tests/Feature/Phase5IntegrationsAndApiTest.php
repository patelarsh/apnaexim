<?php

declare(strict_types=1);

use App\Modules\Integrations\Services\IntegrationHubService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('tally xml export generates valid xml and prevents duplicate exports', function (): void {
    $tenantId = (string) Str::uuid7();
    $partnerId = (string) Str::uuid7();
    $invoiceId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();

    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'tally-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'Exporter', 'email' => 'exp@example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('business_partners')->insert(['id' => $partnerId, 'tenant_id' => $tenantId, 'company_name' => 'Al Noor Foods', 'country_code' => 'AE', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('commercial_invoices')->insert(['id' => $invoiceId, 'tenant_id' => $tenantId, 'partner_id' => $partnerId, 'invoice_number' => 'CI-TALLY-01', 'invoice_date' => '2026-12-21', 'currency_code' => 'USD', 'total_amount' => '5400.0000', 'status' => 'finalized', 'created_at' => now(), 'updated_at' => now()]);

    app(TenantContext::class)->set($tenantId);
    $hub = app(IntegrationHubService::class);
    $xml = $hub->exportInvoiceToTallyXml($tenantId, $invoiceId, $userId);

    expect($xml)->toContain('<VOUCHERNUMBER>CI-TALLY-01</VOUCHERNUMBER>');
    expect(fn () => $hub->exportInvoiceToTallyXml($tenantId, $invoiceId, $userId))->toThrow(DomainException::class);
});

test('api credentials enforce scopes, revocation, and webhook SSRF protection', function (): void {
    $tenantId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'api-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'API Admin', 'email' => 'api@example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()]);
    app(TenantContext::class)->set($tenantId);

    $hub = app(IntegrationHubService::class);
    $issued = $hub->issueApiCredential($tenantId, 'Test Key', ['partners:read'], $userId);

    // Authorized scope works, unauthorized scope returns 403.
    $this->withHeaders(['Authorization' => "Bearer {$issued['raw_token']}"])
        ->getJson('/api/v1/partners')
        ->assertOk();

    $this->withHeaders(['Authorization' => "Bearer {$issued['raw_token']}"])
        ->getJson('/api/v1/orders')
        ->assertStatus(403);

    // Revoked token returns 401.
    DB::table('api_credentials')->where('id', $issued['id'])->update(['revoked_at' => now('UTC')]);
    $this->withHeaders(['Authorization' => "Bearer {$issued['raw_token']}"])
        ->getJson('/api/v1/partners')
        ->assertStatus(401);

    // SSRF guard blocks loopback and metadata endpoints.
    expect(fn () => $hub->assertSafeWebhookUrl('http://127.0.0.1:8080/hook'))->toThrow(DomainException::class);
    expect(fn () => $hub->assertSafeWebhookUrl('http://169.254.169.254/latest/meta-data'))->toThrow(DomainException::class);
});
