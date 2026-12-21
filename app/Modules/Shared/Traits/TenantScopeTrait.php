<?php

declare(strict_types=1);

namespace App\Modules\Shared\Traits;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

/**
 * Trait for tenant-scoped query filtering.
 * Automatically adds tenant_id scope to all queries unless global/master data.
 */
trait TenantScopeTrait
{
    /**
     * Apply tenant scope to the query.
     * If tenant_id is NULL, query returns global/master records.
     * If tenant_id is set, query is scoped to that tenant only.
     */
    public function scopeWithTenant(EloquentBuilder $query): EloquentBuilder
    {
        // Check if tenant context is set in the request
        $tenantId = $query->getModel()->getTenantIdFromContext();

        if ($tenantId === null) {
            // Global/master data query - no tenant filtering
            // Returns records where tenant_id IS NULL or matches no one (reads globally)
            $query->whereNull('tenant_id');
        } else {
            // Tenant-scoped query
            $query->where('tenant_id', $tenantId);
        }

        return $query;
    }

    /**
     * Get the tenant ID from the current context.
     * Subclasses should implement this to resolve from auth/session.
     *
     * @return uuid|null Null means global/master data
     */
    protected function getTenantIdFromContext(): ?string
    {
        // Default implementation - should be overridden per module
        // or resolved from the request context
        return null;
    }
}
