<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use App\Modules\Billing\Gateways\UnconfiguredGateway;
use App\Support\AuditLogger;
use App\Support\TenantContext;

it('keeps payment gateway explicitly unconfigured until Razorpay credentials exist', function (): void {
    $gateway = app(PaymentGatewayInterface::class);

    expect($gateway)->toBeInstanceOf(UnconfiguredGateway::class)
        ->and($gateway->isConfigured())->toBeFalse()
        ->and(fn () => $gateway->createSubscription('t1', 'starter', 'monthly'))
        ->toThrow(RuntimeException::class);
});

it('redacts sensitive fields from audit log payloads', function (): void {
    $logger = new AuditLogger(new TenantContext());
    $redacted = $logger->redact([
        'legal_name' => 'Acme Exports',
        'password' => 'SuperSecret123!',
        'nested' => [
            'api_key' => 'rzp_live_secret',
            'country_code' => 'IN',
        ],
    ]);

    expect($redacted['legal_name'])->toBe('Acme Exports')
        ->and($redacted['password'])->toBe('[REDACTED]')
        ->and($redacted['nested']['api_key'])->toBe('[REDACTED]')
        ->and($redacted['nested']['country_code'])->toBe('IN');
});
