<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Modules\Identity\Controllers\AuthController;
use App\Modules\Tenancy\Controllers\OnboardingController;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', fn () => Inertia::render('Auth/Login'))->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', fn () => Inertia::render('Auth/Register'))->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', fn () => Inertia::render('Auth/ForgotPassword'))->name('password.request');
});

Route::middleware(['auth'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/mfa/setup', [AuthController::class, 'showMfaSetup'])->name('mfa.setup');
    Route::post('/mfa/setup', [AuthController::class, 'confirmMfaSetup'])->name('mfa.setup.confirm');
    Route::get('/mfa/challenge', [AuthController::class, 'showMfaChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [AuthController::class, 'verifyMfaChallenge'])->name('mfa.challenge.verify');
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::get('/dashboard', function (TenantContext $context) {
        $stats = [
            'branches' => 0,
            'members' => 0,
            'audit_events' => 0,
            'pending_approvals' => 0,
        ];

        $recentAudit = [];

        if ($context->isResolved()) {
            $tenantId = $context->tenantId();
            $stats = [
                'branches' => DB::table('branches')->where('tenant_id', $tenantId)->count(),
                'members' => DB::table('memberships')->where('tenant_id', $tenantId)->where('status', 'active')->count(),
                'audit_events' => DB::table('audit_logs')->where('tenant_id', $tenantId)->count(),
                'pending_approvals' => DB::table('approval_requests')->where('tenant_id', $tenantId)->where('status', 'pending')->count(),
            ];

            $recentAudit = DB::table('audit_logs')
                ->where('tenant_id', $tenantId)
                ->select(['id', 'action', 'resource_type', 'occurred_at'])
                ->orderByDesc('occurred_at')
                ->limit(10)
                ->get()
                ->all();
        }

        return Inertia::render('Dashboard/Index', [
            'stats' => $stats,
            'recent_audit' => $recentAudit,
        ]);
    })->name('dashboard');

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/organization', fn () => Inertia::render('Settings/Organization'))->name('organization');
        Route::get('/branches', fn () => Inertia::render('Settings/Branches'))->name('branches');
        Route::get('/users', fn () => Inertia::render('Settings/Users'))->name('users');
        Route::get('/roles', fn () => Inertia::render('Settings/Roles'))->name('roles');
        Route::get('/billing', fn () => Inertia::render('Settings/Billing', [
            'gateway_configured' => false,
            'gateway_name' => 'Razorpay (India)',
            'plans' => DB::table('subscription_plans')->orderBy('sort_order')->get()->all(),
        ]))->name('billing');
        Route::get('/security', fn () => Inertia::render('Settings/Security'))->name('security');
        Route::get('/support-access', fn () => Inertia::render('Settings/SupportAccess'))->name('support-access');
        Route::get('/audit-logs', fn () => Inertia::render('Settings/AuditLogs'))->name('audit-logs');
    });
});

// Restricted Platform Administration (requires platform_staff + verified TOTP MFA).
Route::middleware(['auth', 'platform.mfa'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', fn () => Inertia::render('Admin/Overview', [
        'totals' => [
            'tenants' => DB::table('tenants')->count(),
            'active_subscriptions' => DB::table('subscriptions')->where('status', 'active')->count(),
            'trial_tenants' => DB::table('tenants')->where('status', 'trial')->count(),
            'pending_support_grants' => DB::table('support_access_grants')->where('status', 'requested')->count(),
        ],
    ]))->name('overview');
    Route::get('/organizations', fn () => Inertia::render('Admin/Organizations'))->name('organizations');
    Route::get('/subscriptions', fn () => Inertia::render('Admin/Subscriptions'))->name('subscriptions');
    Route::get('/audit-logs', fn () => Inertia::render('Admin/AuditLogs'))->name('audit-logs');
    Route::get('/health', [HealthController::class, 'ready'])->name('health');
});
