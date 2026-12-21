<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Portal\Services\PortalAndCommsService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('buyer portal enforces strict partner isolation and internal review on submissions', function (): void {
    Mail::fake();
    $tenantId = (string) Str::uuid7();
    $buyerAId = (string) Str::uuid7();
    $buyerBId = (string) Str::uuid7();
    $userAId = (string) Str::uuid7();
    $staffId = (string) Str::uuid7();

    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'portal-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert([
        ['id' => $userAId, 'name' => 'Buyer A', 'email' => 'buyera@example.test', 'password' => bcrypt('SecretPass!123'), 'created_at' => now(), 'updated_at' => now()],
        ['id' => $staffId, 'name' => 'Staff', 'email' => 'staff@example.test', 'password' => bcrypt('SecretPass!123'), 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('memberships')->insert([
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'user_id' => $userAId, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'user_id' => $staffId, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('business_partners')->insert([
        ['id' => $buyerAId, 'tenant_id' => $tenantId, 'company_name' => 'Buyer Alpha', 'country_code' => 'AE', 'created_at' => now(), 'updated_at' => now()],
        ['id' => $buyerBId, 'tenant_id' => $tenantId, 'company_name' => 'Buyer Beta', 'country_code' => 'US', 'created_at' => now(), 'updated_at' => now()],
    ]);

    DB::table('quotations')->insert([
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'partner_id' => $buyerAId, 'quotation_number' => 'QT-A-1', 'quotation_date' => '2026-12-21', 'currency_code' => 'USD', 'total_amount' => '1000.0000', 'status' => 'sent', 'created_at' => now(), 'updated_at' => now()],
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'partner_id' => $buyerBId, 'quotation_number' => 'QT-B-1', 'quotation_date' => '2026-12-21', 'currency_code' => 'USD', 'total_amount' => '2000.0000', 'status' => 'sent', 'created_at' => now(), 'updated_at' => now()],
    ]);

    app(TenantContext::class)->set($tenantId);
    $service = app(PortalAndCommsService::class);
    $inv = $service->invitePartner($tenantId, $buyerAId, 'buyer', 'buyera@example.test', $staffId);
    $service->acceptInvitation($inv['token'], $userAId);

    $buyerA = User::findOrFail($userAId);
    $this->actingAs($buyerA)->withSession(['active_tenant_id' => $tenantId]);

    // Buyer A cannot access Supplier Portal (403).
    $this->get('/portal/supplier')->assertStatus(403);

    // Buyer A dashboard only sees QT-A-1, never QT-B-1.
    $data = $service->buyerPortalData($tenantId, $buyerAId);
    expect(count($data['quotations']))->toBe(1);
    expect($data['quotations'][0]->quotation_number)->toBe('QT-A-1');

    // Buyer submission stays pending_review until internal staff approves.
    $this->post('/portal/buyer/submit', ['submission_type' => 'quotation_decision', 'notes' => 'Accepted QT-A-1'])->assertRedirect();
    expect(DB::table('portal_submissions')->where('tenant_id', $tenantId)->value('review_status'))->toBe('pending_review');
});

test('messaging opt-out blocks delivery and logs opted_out status', function (): void {
    Mail::fake();
    $tenantId = (string) Str::uuid7();
    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'comms-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    app(TenantContext::class)->set($tenantId);

    DB::table('messaging_consents')->insert([
        'id' => (string) Str::uuid7(),
        'tenant_id' => $tenantId,
        'channel' => 'email',
        'recipient_address' => 'no-spam@example.test',
        'consent_status' => 'opted_out',
        'recorded_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $logId = app(PortalAndCommsService::class)->sendCommunication(
        tenantId: $tenantId,
        channel: 'email',
        templateKey: 'payment.reminder',
        recipient: 'no-spam@example.test',
        subject: 'Reminder',
        bodyPreview: 'Should not send',
    );

    expect(DB::table('communication_logs')->where('id', $logId)->value('status'))->toBe('opted_out');
    Mail::assertNothingSent();
});
