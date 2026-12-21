<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Modules\Billing\Controllers\BillingWebhookController;
use App\Modules\Integrations\Controllers\ApiV1Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health/live', [HealthController::class, 'live']);
    Route::get('/health/ready', [HealthController::class, 'ready']);
    Route::get('/openapi.json', [ApiV1Controller::class, 'openApi']);
    Route::get('/partners', [ApiV1Controller::class, 'partners'])->middleware('throttle:60,1');
    Route::get('/orders', [ApiV1Controller::class, 'orders'])->middleware('throttle:60,1');
    Route::post('/webhooks/razorpay', [BillingWebhookController::class, 'handleRazorpay'])->middleware('throttle:120,1');

    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
        Route::get('/me', function () {
            $user = request()->user();

            return response()->json([
                'data' => [
                    'id' => (string) $user->id,
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'mfa_enabled' => $user->totp_confirmed_at !== null,
                ],
                'meta' => [
                    'request_id' => request()->headers->get('X-Request-Id'),
                ],
            ]);
        });
    });
});
