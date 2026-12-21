<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use App\Modules\Billing\Gateways\RazorpayGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('verifies Razorpay HMAC webhook signatures, enforces idempotency, and transitions grace period on payment failure', function (): void {
    config([
        'billing.gateway' => 'razorpay',
        'billing.razorpay.key_id' => 'rzp_test_dummy_key',
        'billing.razorpay.key_secret' => 'rzp_test_dummy_secret',
        'billing.razorpay.webhook_secret' => 'whsec_test_secret_123',
    ]);

    app()->forgetInstance(PaymentGatewayInterface::class);

    $tenantId = (string) Str::uuid7();
    $planId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => 'billing-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('subscription_plans')->insert([
        'id' => $planId,
        'code' => 'test_pro_'.Str::random(4),
        'name' => 'Test Pro',
        'monthly_price' => '1999.0000',
        'annual_price' => '19990.0000',
        'currency_code' => 'INR',
        'is_active' => true,
        'is_public' => true,
        'sort_order' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('subscriptions')->insert([
        'id' => (string) Str::uuid7(),
        'tenant_id' => $tenantId,
        'plan_id' => $planId,
        'gateway_provider' => 'razorpay',
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $payload = json_encode([
        'event' => 'payment.failed',
        'payload' => [
            'payment' => [
                'entity' => [
                    'id' => 'pay_test_001',
                    'amount' => 199900,
                    'currency' => 'INR',
                    'notes' => ['tenant_id' => $tenantId],
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    // Spoofed signature must fail closed with 401.
    $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => 'bad_signature',
        'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_001',
    ], $payload)->assertStatus(401);

    $validSig = hash_hmac('sha256', $payload, 'whsec_test_secret_123');

    // First valid webhook processes and moves subscription to grace.
    $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_001',
    ], $payload)->assertOk()->assertJson(['status' => 'processed']);

    // Duplicate replay must be ignored idempotently.
    $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_001',
    ], $payload)->assertOk()->assertJson(['status' => 'duplicate_ignored']);

    expect(DB::table('subscription_payments')->where('tenant_id', $tenantId)->count())->toBe(1)
        ->and(DB::table('subscriptions')->where('tenant_id', $tenantId)->value('status'))->toBe('grace');

    // Mocked Razorpay HTTP subscription creation.
    Http::fake([
        'https://api.razorpay.com/v1/subscriptions' => Http::response([
            'id' => 'sub_mock_123',
            'short_url' => 'https://rzp.io/i/mock123',
        ], 200),
    ]);

    $gw = new RazorpayGateway('rzp_test_dummy_key', 'rzp_test_dummy_secret', 'whsec_test_secret_123');
    $res = $gw->createSubscription($tenantId, 'starter', 'monthly', ['razorpay_plan_id' => 'plan_test_1']);
    expect($res['gateway_subscription_id'])->toBe('sub_mock_123');
});
