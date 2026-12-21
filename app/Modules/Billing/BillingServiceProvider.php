<?php

declare(strict_types=1);

namespace App\Modules\Billing;

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use App\Modules\Billing\Gateways\UnconfiguredGateway;
use Illuminate\Support\ServiceProvider;

final class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayInterface::class, static function (): PaymentGatewayInterface {
            $gateway = (string) config('billing.gateway', 'null');

            // Razorpay adapter ships in Commercial MVP billing milestone once sandbox credentials are ready.
            return match ($gateway) {
                default => new UnconfiguredGateway(),
            };
        });
    }
}
