<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Queue middleware that hydrates and cleans up TenantContext for background workers.
 */
final readonly class TenantAwareJob
{
    public function __construct(
        private string $tenantId,
        private ?string $actorUserId = null,
        private ?string $branchId = null,
    ) {}

    public function handle(object $job, Closure $next): mixed
    {
        $tenant = DB::table('tenants')
            ->select(['id', 'status'])
            ->where('id', $this->tenantId)
            ->first();

        if ($tenant === null) {
            throw new RuntimeException("Cannot execute job for missing tenant [{$this->tenantId}].");
        }

        $context = app(TenantContext::class);
        $context->set(
            tenantId: (string) $tenant->id,
            branchId: $this->branchId,
            actorUserId: $this->actorUserId,
            isReadOnly: in_array($tenant->status, ['grace', 'suspended', 'expired'], true),
        );

        try {
            return $next($job);
        } finally {
            $context->clear();
        }
    }
}
