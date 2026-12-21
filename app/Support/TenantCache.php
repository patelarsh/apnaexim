<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Enforces tenant-prefixed cache keys so cached entries never leak across tenants.
 */
final readonly class TenantCache
{
    public function __construct(private TenantContext $context) {}

    public function key(string $suffix): string
    {
        $tenantId = $this->context->tenantId();

        return sprintf('t:%s:%s', $tenantId, ltrim($suffix, ':'));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $suffix, int $ttlSeconds, Closure $callback): mixed
    {
        return Cache::remember($this->key($suffix), $ttlSeconds, $callback);
    }

    public function put(string $suffix, mixed $value, int $ttlSeconds): bool
    {
        return Cache::put($this->key($suffix), $value, $ttlSeconds);
    }

    public function get(string $suffix, mixed $default = null): mixed
    {
        return Cache::get($this->key($suffix), $default);
    }

    public function forget(string $suffix): bool
    {
        return Cache::forget($this->key($suffix));
    }
}
