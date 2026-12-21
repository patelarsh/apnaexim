<?php

declare(strict_types=1);

namespace App\Modules\Billing\Controllers;

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use App\Support\TenantContext;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Handles signed, idempotent payment webhooks (e.g. Razorpay X-Razorpay-Signature).
 */
final class BillingWebhookController
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly TenantContext $context,
    ) {}

    public function handleRazorpay(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $timestampHeader = $request->header('X-Razorpay-Timestamp');
        if ($timestampHeader !== null && ctype_digit((string) $timestampHeader)) {
            if (abs(now('UTC')->timestamp - (int) $timestampHeader) > 300) {
                return response()->json(['error' => 'replay_window_exceeded'], 401);
            }
        }

        if (! $this->gateway->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json(['error' => 'invalid_signature'], 401);
        }

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['error' => 'invalid_json'], 400);
        }

        $event = (string) ($payload['event'] ?? '');
        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: ($payload['payload']['payment']['entity']['id'] ?? ''));
        $tenantId = (string) ($payload['payload']['subscription']['entity']['notes']['tenant_id']
            ?? $payload['payload']['payment']['entity']['notes']['tenant_id']
            ?? '');

        if ($eventId === '' || ! Str::isUuid($tenantId)) {
            return response()->json(['status' => 'ignored', 'reason' => 'missing_event_or_tenant'], 202);
        }

        $amountPaise = (string) ($payload['payload']['payment']['entity']['amount'] ?? '0');
        $amountDecimal = BigDecimal::of($amountPaise)->dividedBy(100, 4, RoundingMode::HalfUp);
        $currency = strtoupper((string) ($payload['payload']['payment']['entity']['currency'] ?? 'INR'));
        $paymentId = isset($payload['payload']['payment']['entity']['id'])
            ? (string) $payload['payload']['payment']['entity']['id']
            : null;

        $this->context->set($tenantId);
        try {
            $duplicate = false;
            DB::transaction(function () use ($tenantId, $event, $eventId, $paymentId, $amountDecimal, $currency, &$duplicate): void {
                // insertOrIgnore prevents PostgreSQL transaction abort on duplicate unique constraint (23505).
                $inserted = DB::table('subscription_payments')->insertOrIgnore([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'provider' => 'razorpay',
                    'provider_event_id' => $eventId,
                    'provider_payment_id' => $paymentId,
                    'amount' => (string) $amountDecimal,
                    'currency_code' => $currency,
                    'status' => $event === 'payment.failed' ? 'failed' : 'captured',
                    'metadata_redacted' => json_encode(['event' => $event], JSON_THROW_ON_ERROR),
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);

                if ($inserted === 0) {
                    $duplicate = true;

                    return;
                }

                if ($event === 'payment.failed' || $event === 'subscription.halted') {
                    DB::table('subscriptions')
                        ->where('tenant_id', $tenantId)
                        ->update([
                            'status' => 'grace',
                            'grace_ends_at' => now('UTC')->addDays((int) config('billing.grace_period_days', 7)),
                            'updated_at' => now('UTC'),
                        ]);
                } elseif ($event === 'subscription.cancelled') {
                    DB::table('subscriptions')
                        ->where('tenant_id', $tenantId)
                        ->update([
                            'status' => 'cancelled',
                            'cancelled_at' => now('UTC'),
                            'updated_at' => now('UTC'),
                        ]);
                } elseif (in_array($event, ['subscription.charged', 'subscription.activated', 'payment.captured', 'invoice.paid'], true)) {
                    DB::table('subscriptions')
                        ->where('tenant_id', $tenantId)
                        ->update([
                            'status' => 'active',
                            'current_period_start' => now('UTC'),
                            'current_period_end' => now('UTC')->addMonth(),
                            'grace_ends_at' => null,
                            'updated_at' => now('UTC'),
                        ]);
                }
            });

            return response()->json(['status' => $duplicate ? 'duplicate_ignored' : 'processed'], 200);
        } finally {
            $this->context->clear();
        }
    }
}
