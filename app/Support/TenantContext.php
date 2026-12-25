<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Holds the server-verified tenant context for the current request or queued job.
 * Never populate from client-supplied tenant_id / organization_id parameters.
 */
final class TenantContext
{
    private ?string $tenantId = null;

    private ?string $organizationId = null;

    private ?string $branchId = null;

    private ?string $actorUserId = null;

    private ?string $supportGrantId = null;

    private bool $isReadOnly = false;

    public function set(
        string $tenantId,
        ?string $organizationId = null,
        ?string $branchId = null,
        ?string $actorUserId = null,
        bool $isReadOnly = false,
        ?string $supportGrantId = null,
    ): void {
        $this->tenantId = $tenantId;
        $this->organizationId = $organizationId;
        $this->branchId = $branchId;
        $this->actorUserId = $actorUserId;
        $this->isReadOnly = $isReadOnly;
        $this->supportGrantId = $supportGrantId;

        $this->applyPostgresRlsContext($tenantId);
    }

    public function tenantId(): string
    {
        if ($this->tenantId === null) {
            throw new RuntimeException('Tenant context is not resolved for the current execution.');
        }

        return $this->tenantId;
    }

    public function tenantIdOrNull(): ?string
    {
        return $this->tenantId;
    }

    public function organizationId(): ?string
    {
        return $this->organizationId;
    }

    public function branchId(): ?string
    {
        return $this->branchId;
    }

    public function actorUserId(): ?string
    {
        return $this->actorUserId;
    }

    public function supportGrantId(): ?string
    {
        return $this->supportGrantId;
    }

    public function isReadOnly(): bool
    {
        return $this->isReadOnly;
    }

    public function isResolved(): bool
    {
        return $this->tenantId !== null;
    }

    public function clear(): void
    {
        $this->tenantId = null;
        $this->organizationId = null;
        $this->branchId = null;
        $this->actorUserId = null;
        $this->supportGrantId = null;
        $this->isReadOnly = false;

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("SELECT set_config('app.current_tenant_id', '', false)");
        }
    }

    private function applyPostgresRlsContext(string $tenantId): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Session-scoped (false) because ResolveTenantContext executes outside a single DB transaction;
        // always paired with clear() in ResolveTenantContext's finally block to avoid connection leakage.
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenantId]);
    }
}
