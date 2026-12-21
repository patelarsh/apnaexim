<?php

declare(strict_types=1);

namespace App\Modules\Billing\Contracts;

/**
 * Decouples SaaS subscription domain from payment gateway specifics (ADR-006).
 * Razorpay is the primary provider for India; Stripe remains deferred.
 */
interface PaymentGatewayInterface
{
    public function providerName(): string;

    public function isConfigured(): bool;

    /**
     * @param  array<string, mixed>  $metadata
     * @return array{gateway_subscription_id: string, checkout_url: string|null}
     */
    public function createSubscription(
        string $tenantId,
        string $planCode,
        string $billingCycle,
        array $metadata = [],
    ): array;

    public function cancelSubscription(string $gatewaySubscriptionId, bool $atPeriodEnd = true): void;

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool;
}
