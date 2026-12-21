<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('sends verification email on registration and verifies via signed URL', function (): void {
    Mail::fake();

    $this->post('/register', [
        'name' => 'Meera Shah',
        'company_name' => 'Gujarat Spices',
        'email' => 'meera@example.com',
        'password' => 'StrongTrade#2026',
        'password_confirmation' => 'StrongTrade#2026',
    ])->assertRedirect('/onboarding');

    Mail::assertSentCount(1);

    $user = User::where('email', 'meera@example.com')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();

    $badUrl = URL::temporarySignedRoute('verification.verify', now('UTC')->addMinutes(30), [
        'id' => (string) $user->id,
        'hash' => 'invalid-hash',
    ]);
    $this->get($badUrl)->assertForbidden();

    $goodUrl = URL::temporarySignedRoute('verification.verify', now('UTC')->addMinutes(30), [
        'id' => (string) $user->id,
        'hash' => sha1($user->email),
    ]);
    $this->get($goodUrl)->assertRedirect('/dashboard');

    expect($user->fresh()?->email_verified_at)->not->toBeNull();
});

it('enforces branch entitlement limits and custom role privilege escalation guards', function (): void {
    Mail::fake();

    $this->post('/register', [
        'name' => 'Dev Patel',
        'company_name' => 'Patel Exports',
        'email' => 'dev@example.com',
        'password' => 'StrongTrade#2026',
        'password_confirmation' => 'StrongTrade#2026',
    ])->assertRedirect('/onboarding');

    $this->post('/onboarding', [
        'legal_name' => 'Patel Exports',
        'country_code' => 'IN',
        'default_currency' => 'INR',
        'timezone' => 'Asia/Kolkata',
        'financial_year_label' => 'FY 2026-27',
    ])->assertRedirect('/dashboard');

    // Trial plan allows branches.max = 1 (Head Office already exists), so adding a second branch must fail.
    $this->post('/settings/branches', [
        'code' => 'MUM-02',
        'name' => 'Second Branch',
    ])->assertSessionHasErrors('name');

    // Custom role using valid held permission succeeds.
    $this->post('/settings/roles', [
        'name' => 'Docs Viewer',
        'permissions' => ['documents.view'],
    ])->assertRedirect('/settings/roles');

    // Custom role requesting unheld platform permission fails escalation check.
    $this->post('/settings/roles', [
        'name' => 'Escalated Role',
        'permissions' => ['platform.organizations.manage'],
    ])->assertSessionHasErrors('permissions');
});

it('prevents workspace switching to a tenant the user does not belong to', function (): void {
    Mail::fake();

    $this->post('/register', [
        'name' => 'User One',
        'company_name' => 'Org One',
        'email' => 'one@example.com',
        'password' => 'StrongTrade#2026',
        'password_confirmation' => 'StrongTrade#2026',
    ])->assertRedirect('/onboarding');

    $otherTenant = (string) Str::uuid7();
    $now = now('UTC');
    DB::table('tenants')->insert([
        'id' => $otherTenant, 'slug' => 'other-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
    ]);

    $this->post('/workspace/switch-tenant', ['tenant_id' => $otherTenant])
        ->assertForbidden();
});

it('handles password reset and revokes prior active sessions', function (): void {
    Mail::fake();

    $user = User::create([
        'name' => 'Reset User',
        'email' => 'reset@example.com',
        'password' => 'OldPassword#2026',
    ]);

    DB::table('user_sessions')->insert([
        'id' => (string) Str::uuid7(),
        'user_id' => $user->id,
        'session_id_hash' => hash('sha256', 'old-session'),
        'last_seen_at' => now('UTC'),
        'created_at' => now('UTC'),
        'updated_at' => now('UTC'),
    ]);

    $this->post('/forgot-password', ['email' => 'reset@example.com'])
        ->assertSessionHas('success');

    Mail::assertSentCount(1);

    // Replace token with known value to verify reset end-to-end.
    DB::table('password_reset_tokens')->where('email', 'reset@example.com')->update([
        'token' => Hash::make('known-reset-token'),
        'created_at' => now('UTC'),
    ]);

    $this->post('/reset-password', [
        'token' => 'known-reset-token',
        'email' => 'reset@example.com',
        'password' => 'NewPassword#2026',
        'password_confirmation' => 'NewPassword#2026',
    ])->assertRedirect('/login');

    $activeSessions = DB::table('user_sessions')->where('user_id', $user->id)->whereNull('revoked_at')->count();
    expect($activeSessions)->toBe(0);
});
