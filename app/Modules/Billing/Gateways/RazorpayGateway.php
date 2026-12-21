<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Razorpay subscription adapter for India (sandbox-first per ADR-006).
 * Never emits simulated success responses; fails explicitly when unconfigured or rejected by Razorpay.
 */
final class RazorpayGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $keyId,
        private readonly string $keySecret,
        private readonly string $webhookSecret,
    ) {}

    public function providerName(): string
    {
        return 'razorpay';
    }

    public function isConfigured(): bool
    {
        return $this->keyId !== '' && $this->keySecret !== '';
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array{gateway_subscription_id: string, checkout_url: string|null}
     */
    public function createSubscription(
        string $tenantId,
        string $planCode,
        string $billingCycle,
        array $metadata = [],
    ): array {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Razorpay credentials are not configured.');
        }

        $providerPlanId = (string) ($metadata['razorpay_plan_id'] ?? '');
        if ($providerPlanId === '') {
            throw new RuntimeException('Missing mapped Razorpay plan_id for plan '.$planCode.'.');
        }

        $response = Http::withBasicAuth($this->keyId, $this->keySecret)
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/subscriptions', [
                'plan_id' => $providerPlanId,
                'total_count' => $billingCycle === 'annual' ? 5 : 60,
                'customer_notify' => 1,
                'notes' => [
                    'tenant_id' => $tenantId,
                    'plan_code' => $planCode,
                    'billing_cycle' => $billingCycle,
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Razorpay subscription creation failed (HTTP '.$response->status().').');
        }

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];
        $subId = (string) ($body['id'] ?? '');
        if ($subId === '') {
            throw new RuntimeException('Razorpay returned no subscription identifier.');
        }

        return [
            'gateway_subscription_id' => $subId,
            'checkout_url' => isset($body['short_url']) ? (string) $body['short_url'] : null,
        ];
    }

    public function cancelSubscription(string $gatewaySubscriptionId, bool $atPeriodEnd = true): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Razorpay credentials are not configured.');
        }

        $response = Http::withBasicAuth($this->keyId, $this->keySecret)
            ->timeout(15)
            ->post("https://api.razorpay.com/v1/subscriptions/{$gatewaySubscriptionId}/cancel", [
                'cancel_at_cycle_end' => $atPeriodEnd ? 1 : 0,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Razorpay cancellation failed (HTTP '.$response->status().').');
        }
    }

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        if ($this->webhookSecret === '' || $signatureHeader === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        return hash_equals($expected, trim($signatureHeader));
    }
}
