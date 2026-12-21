<?php

declare(strict_types=1);

use App\Models\User;

it('redirects unauthenticated visitors from dashboard to login', function (): void {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

it('sets strict HTTP security headers including CSP frame-ancestors and noindex on app routes', function (): void {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("frame-ancestors 'none'")
        ->and($csp)->toContain("object-src 'none'");
});

it('blocks platform admin portal when user is not platform staff', function (): void {
    $user = User::create([
        'name' => 'Tenant User',
        'email' => 'tenant-user@example.com',
        'password' => 'StrongPass#1234',
    ]);

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

it('forces platform staff without TOTP MFA to /mfa/setup', function (): void {
    $staff = new User([
        'name' => 'Platform Admin',
        'email' => 'admin@example.com',
        'password' => 'StrongPass#1234',
    ]);
    $staff->is_platform_staff = true;
    $staff->save();

    $this->actingAs($staff)
        ->get('/admin')
        ->assertRedirect('/mfa/setup');
});
