<?php

declare(strict_types=1);

use App\Modules\Billing\BillingServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    BillingServiceProvider::class,
];
