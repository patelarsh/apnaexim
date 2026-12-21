<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use RuntimeException;

/**
 * Honest disabled gateway used during Phase 1 before Razorpay merchant KYC & sandbox keys.
 * Never fabricates fake payment success responses.
 */
final class UnconfiguredGateway implements PaymentGatewayInterface
{
    public function providerName(): string
    {
        return 'unconfigured';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function createSubscription(
        string $tenantId,
        string $planCode,
        string $billingCycle,
        array $metadata = [],
    ): array {
        throw new RuntimeException(
            'Payment gateway is not configured yet. Configure Razorpay sandbox/live credentials before initiating checkout.',
        );
    }

    public function cancelSubscription(string $gatewaySubscriptionId, bool $atPeriodEnd = true): void
    {
        throw new RuntimeException('Payment gateway is not configured yet.');
    }

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        return false;
    }
}
