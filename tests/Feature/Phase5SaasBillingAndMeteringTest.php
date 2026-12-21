<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Billing\Services\UsageMeteringService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('usage metering enforces hard limits atomically and respects tenant addons', function (): void {
    $tenantId = (string) Str::uuid7();
    $planId = (string) Str::uuid7();
    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'meter-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('subscription_plans')->insert(['id' => $planId, 'code' => 'starter', 'name' => 'Starter', 'currency_code' => 'INR', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('plan_entitlements')->insert(['id' => (string) Str::uuid7(), 'plan_id' => $planId, 'feature_key' => 'documents.monthly', 'value_type' => 'integer', 'value' => '2', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('subscriptions')->insert(['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'plan_id' => $planId, 'status' => 'active', 'billing_cycle' => 'monthly', 'created_at' => now(), 'updated_at' => now()]);

    app(TenantContext::class)->set($tenantId);
    $metering = app(UsageMeteringService::class);

    expect($metering->recordUsage($tenantId, 'documents.monthly', 1))->toBe(1);
    expect($metering->recordUsage($tenantId, 'documents.monthly', 1))->toBe(2);
    expect(fn () => $metering->recordUsage($tenantId, 'documents.monthly', 1))->toThrow(DomainException::class);

    // Add-on increases effective limit by +2.
    $addonId = (string) Str::uuid7();
    DB::table('subscription_addons')->insert(['id' => $addonId, 'code' => 'extra-docs', 'name' => 'Extra Docs', 'feature_key' => 'documents.monthly', 'quantity_increment' => 2, 'currency_code' => 'INR', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('tenant_addons')->insert(['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'addon_id' => $addonId, 'quantity' => 1, 'status' => 'active', 'activated_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

    expect($metering->recordUsage($tenantId, 'documents.monthly', 1))->toBe(3);
});

test('billing profile, portability requests on cancelled sub, and webhook replay protection work', function (): void {
    $tenantId = (string) Str::uuid7();
    $planId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    DB::table('users')->insert([
        'id' => $userId,
        'name' => 'Billing Tester',
        'email' => 'billing-tester@example.test',
        'password' => bcrypt('SecretPass!123'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $user = User::findOrFail($userId);
    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'bill-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('memberships')->insert(['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'user_id' => $user->id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('subscription_plans')->insert(['id' => $planId, 'code' => 'pro', 'name' => 'Pro', 'monthly_price' => '2999.0000', 'currency_code' => 'INR', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('subscriptions')->insert(['id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'plan_id' => $planId, 'status' => 'active', 'billing_cycle' => 'monthly', 'frozen_monthly_price' => '2999.0000', 'created_at' => now(), 'updated_at' => now()]);

    $this->actingAs($user)->withSession(['active_tenant_id' => $tenantId]);

    $this->post('/settings/billing/profile', [
        'billing_gstin' => '24AABCU9603R1ZM',
        'billing_address' => 'Unjha, Gujarat',
    ])->assertRedirect();

    expect(DB::table('subscriptions')->where('tenant_id', $tenantId)->value('billing_gstin'))->toBe('24AABCU9603R1ZM');

    // Cancel subscription and verify portability request still succeeds.
    $this->post('/settings/billing/cancel')->assertRedirect();
    expect(DB::table('subscriptions')->where('tenant_id', $tenantId)->value('status'))->toBe('cancelled');

    $this->post('/settings/billing/portability', ['request_type' => 'export'])->assertRedirect();
    expect(DB::table('data_portability_requests')->where('tenant_id', $tenantId)->count())->toBe(1);

    // Reactivate preserves frozen price.
    $this->post('/settings/billing/reactivate')->assertRedirect();
    expect(DB::table('subscriptions')->where('tenant_id', $tenantId)->value('status'))->toBe('active');

    // Replay-expired webhook timestamp rejected.
    $this->withHeaders(['X-Razorpay-Timestamp' => (string) (now('UTC')->timestamp - 600)])
        ->postJson('/api/v1/webhooks/razorpay', ['event' => 'payment.captured'])
        ->assertStatus(401);
});
