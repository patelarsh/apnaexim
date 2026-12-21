<?php

declare(strict_types=1);

return [
    // Primary gateway for India is Razorpay (activated in Commercial MVP billing milestone
    // only after merchant KYC verification, credentials, and webhook testing).
    'gateway' => env('BILLING_GATEWAY', 'null'),
    'default_trial_days' => (int) env('BILLING_TRIAL_DAYS', 14),
    'grace_period_days' => (int) env('BILLING_GRACE_DAYS', 7),
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],
];
