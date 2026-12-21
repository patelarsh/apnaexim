<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\AccessControl\Services\MakerCheckerGuard;
use App\Modules\Billing\Services\EntitlementService;
use App\Modules\Identity\Services\TotpService;
use App\Modules\Platform\Services\SupportAccessService;
use App\Modules\Tenancy\Services\DocumentSequenceService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('registers a tenant with Argon2id password hashing and blocks duplicate emails', function (): void {
    $response = $this->post('/register', [
        'name' => 'Asha Patel',
        'company_name' => 'Kutch Spice Exports',
        'email' => 'asha@example.com',
        'password' => 'StrongTrade#2026',
        'password_confirmation' => 'StrongTrade#2026',
    ]);

    $response->assertRedirect('/onboarding');

    $user = User::where('email', 'asha@example.com')->firstOrFail();
    expect($user->password)->toStartWith('$argon2id$')
        ->and(DB::table('tenants')->count())->toBe(1)
        ->and(DB::table('organizations')->count())->toBe(1)
        ->and(DB::table('subscriptions')->count())->toBe(1);
});

it('rate limits brute-force login attempts after 5 invalid tries', function (): void {
    User::create([
        'name' => 'Test Exporter',
        'email' => 'throttle@example.com',
        'password' => 'CorrectPass#2026',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->from('/login')->post('/login', [
            'email' => 'throttle@example.com',
            'password' => 'WrongPass#'.$i,
        ])->assertSessionHasErrors('email');
    }

    $response = $this->from('/login')->post('/login', [
        'email' => 'throttle@example.com',
        'password' => 'CorrectPass#2026',
    ]);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Too many sign-in attempts');
});

it('enforces TOTP MFA on platform admins and rejects reused recovery codes', function (): void {
    $totp = new TotpService;
    $secret = $totp->generateSecret();
    $plainRecovery = 'ABCDE-12345';

    $admin = new User([
        'name' => 'Spaceon Admin',
        'email' => 'plat-admin@example.com',
        'password' => 'PlatformPass#2026',
    ]);
    $admin->is_platform_staff = true;
    $admin->totp_secret_encrypted = Crypt::encryptString($secret);
    $admin->totp_confirmed_at = now('UTC');
    $admin->save();

    DB::table('mfa_recovery_codes')->insert([
        'id' => (string) Str::uuid7(),
        'user_id' => $admin->id,
        'code_hash' => Hash::make($plainRecovery),
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ]);

    // Direct access without MFA session verification redirects to challenge.
    $this->actingAs($admin)->get('/admin')->assertRedirect('/mfa/challenge');

    // First recovery code use succeeds.
    $this->actingAs($admin)
        ->post('/mfa/challenge', ['code' => $plainRecovery])
        ->assertRedirect('/admin');

    $this->actingAs($admin)->get('/admin')->assertOk();

    // Second reuse of the same recovery code must fail.
    $this->actingAs($admin)
        ->post('/mfa/challenge', ['code' => $plainRecovery])
        ->assertSessionHasErrors('code');
});

it('validates Indian identifiers on onboarding without claiming govt verification', function (): void {
    $this->post('/register', [
        'name' => 'Rohan Mehta',
        'company_name' => 'Mehta Exports',
        'email' => 'rohan@example.com',
        'password' => 'StrongTrade#2026',
        'password_confirmation' => 'StrongTrade#2026',
    ])->assertRedirect('/onboarding');

    $this->post('/onboarding', [
        'legal_name' => 'Mehta Exports Pvt Ltd',
        'country_code' => 'IN',
        'gstin' => 'INVALID-GSTIN',
        'iec' => 'BAD',
        'pan' => '12345',
        'default_currency' => 'INR',
        'timezone' => 'Asia/Kolkata',
        'financial_year_label' => 'FY 2026-27',
    ])->assertSessionHasErrors(['gstin', 'iec', 'pan']);

    $this->post('/onboarding', [
        'legal_name' => 'Mehta Exports Pvt Ltd',
        'country_code' => 'IN',
        'gstin' => '24ABCDE1234F1Z5',
        'iec' => 'ABCDE1234F',
        'pan' => 'ABCDE1234F',
        'ad_code' => '0240012',
        'default_currency' => 'INR',
        'timezone' => 'Asia/Kolkata',
        'financial_year_label' => 'FY 2026-27',
    ])->assertRedirect('/dashboard');

    expect(DB::table('branches')->count())->toBe(1)
        ->and(DB::table('financial_years')->count())->toBe(1);
});

it('blocks maker-checker self-approval and allows distinct checker', function (): void {
    $tenantId = (string) Str::uuid7();
    $maker = (string) Str::uuid7();
    $checker = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId, 'slug' => 'mc-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
    ]);
    DB::table('approval_workflows')->insert([
        'id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'module' => 'documents', 'action' => 'approve',
        'require_distinct_checker' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
    ]);

    $guard = new MakerCheckerGuard(new AuditLogger(app(TenantContext::class)));

    expect(fn () => $guard->assertDistinctChecker($tenantId, 'documents', 'approve', $maker, $maker, 'document', (string) Str::uuid7()))
        ->toThrow(ValidationException::class);

    // Distinct checker passes without exception.
    $guard->assertDistinctChecker($tenantId, 'documents', 'approve', $maker, $checker, 'document', (string) Str::uuid7());
    expect(true)->toBeTrue();
});

it('enforces max 60-min consented support access grants and revocation', function (): void {
    $tenantId = (string) Str::uuid7();
    $staffId = (string) Str::uuid7();
    $ownerId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId, 'slug' => 'sup-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
    ]);

    $service = new SupportAccessService(new AuditLogger(app(TenantContext::class)));
    $grantId = $service->requestAccess($tenantId, $staffId, 'Investigate PDF queue timeout');

    expect($service->hasActiveGrant($tenantId, $staffId))->toBeFalse();
    expect(fn () => $service->approveGrant($tenantId, $grantId, $ownerId, 120))->toThrow(ValidationException::class);

    $service->approveGrant($tenantId, $grantId, $ownerId, 30);
    expect($service->hasActiveGrant($tenantId, $staffId))->toBeTrue();

    $service->revokeGrant($tenantId, $grantId, $ownerId);
    expect($service->hasActiveGrant($tenantId, $staffId))->toBeFalse();
});

it('allocates sequential gap-free document numbers and evaluates plan entitlements', function (): void {
    $tenantId = (string) Str::uuid7();
    $fyId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId, 'slug' => 'seq-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
    ]);
    DB::table('financial_years')->insert([
        'id' => $fyId, 'tenant_id' => $tenantId, 'label' => 'FY 2026-27',
        'starts_on' => '2026-04-01', 'ends_on' => '2027-03-31', 'is_current' => true, 'created_at' => $now, 'updated_at' => $now,
    ]);

    $seq = new DocumentSequenceService;
    $n1 = $seq->nextNumber($tenantId, $fyId, 'commercial_invoice', 'INV/26-27/');
    $n2 = $seq->nextNumber($tenantId, $fyId, 'commercial_invoice', 'INV/26-27/');
    expect($n1)->toBe('INV/26-27/0001')
        ->and($n2)->toBe('INV/26-27/0002');

    $starterPlanId = DB::table('subscription_plans')->where('code', 'starter')->value('id');
    DB::table('subscriptions')->insert([
        'id' => (string) Str::uuid7(), 'tenant_id' => $tenantId, 'plan_id' => $starterPlanId,
        'status' => 'active', 'billing_cycle' => 'monthly', 'created_at' => $now, 'updated_at' => $now,
    ]);

    $ent = new EntitlementService;
    expect($ent->withinLimit($tenantId, 'users.max', 4))->toBeTrue()
        ->and($ent->withinLimit($tenantId, 'users.max', 5))->toBeFalse();
});

it('ignores client-supplied tenant_id and blocks mutations on grace/expired read-only tenants', function (): void {
    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        ['id' => $tenantA, 'slug' => 'ro-a-'.Str::random(6), 'status' => 'grace', 'created_at' => $now, 'updated_at' => $now],
        ['id' => $tenantB, 'slug' => 'ro-b-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
    ]);

    $user = User::create([
        'name' => 'Grace User',
        'email' => 'grace@example.com',
        'password' => 'StrongPass#2026',
    ]);

    DB::table('memberships')->insert([
        'id' => (string) Str::uuid7(), 'tenant_id' => $tenantA, 'user_id' => $user->id, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
    ]);

    // Attempting to bypass read-only or switch tenant by passing tenant_id=tenantB in body must return 423.
    $this->actingAs($user)
        ->post('/onboarding', [
            'tenant_id' => $tenantB,
            'legal_name' => 'Sneaky Update',
            'country_code' => 'IN',
            'default_currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'financial_year_label' => 'FY 2026-27',
        ])
        ->assertStatus(423);
});
