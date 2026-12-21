<?php

declare(strict_types=1);

use App\Support\TenantCache;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

it('isolates cache keys strictly by resolved tenant context', function (): void {
    Cache::flush();

    $context = app(TenantContext::class);
    $cache = new TenantCache($context);

    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();

    $context->set($tenantA);
    $cache->put('dashboard_summary', 'tenant-a-secret', 60);
    expect($cache->get('dashboard_summary'))->toBe('tenant-a-secret');

    $context->set($tenantB);
    expect($cache->get('dashboard_summary'))->toBeNull();
    $cache->put('dashboard_summary', 'tenant-b-secret', 60);

    $context->set($tenantA);
    expect($cache->get('dashboard_summary'))->toBe('tenant-a-secret');

    $context->clear();
});

it('throws when accessing tenant context before server-side resolution', function (): void {
    $context = new TenantContext();
    expect(fn () => $context->tenantId())->toThrow(RuntimeException::class);
});
