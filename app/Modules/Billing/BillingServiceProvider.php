<?php

declare(strict_types=1);

namespace App\Modules\Billing;

use App\Modules\Billing\Contracts\PaymentGatewayInterface;
use App\Modules\Billing\Gateways\RazorpayGateway;
use App\Modules\Billing\Gateways\UnconfiguredGateway;
use Illuminate\Support\ServiceProvider;

final class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayInterface::class, static function (): PaymentGatewayInterface {
            $gateway = (string) config('billing.gateway', 'null');
            $keyId = (string) config('billing.razorpay.key_id', '');
            $keySecret = (string) config('billing.razorpay.key_secret', '');
            $webhookSecret = (string) config('billing.razorpay.webhook_secret', '');

            if ($gateway === 'razorpay' && $keyId !== '' && $keySecret !== '') {
                return new RazorpayGateway($keyId, $keySecret, $webhookSecret);
            }

            return new UnconfiguredGateway;
        });
    }
}
