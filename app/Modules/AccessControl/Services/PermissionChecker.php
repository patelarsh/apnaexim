<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Services;

use Illuminate\Support\Facades\DB;

/**
 * Server-side permission evaluator for organization and platform roles.
 */
final class PermissionChecker
{
    /**
     * @return list<string>
     */
    public function permissionsForMembership(string $tenantId, string $userId): array
    {
        $membershipId = DB::table('memberships')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->value('id');

        if (! $membershipId) {
            return [];
        }

        $slugs = DB::table('membership_roles')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'membership_roles.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('membership_roles.tenant_id', $tenantId)
            ->where('membership_roles.membership_id', $membershipId)
            ->where('permissions.scope', 'organization')
            ->distinct()
            ->pluck('permissions.slug')
            ->map(static fn ($s): string => (string) $s)
            ->all();

        return array_values($slugs);
    }

    public function hasOrgPermission(string $tenantId, string $userId, string $permissionSlug): bool
    {
        return in_array($permissionSlug, $this->permissionsForMembership($tenantId, $userId), true);
    }

    public function assertOrgPermission(string $tenantId, string $userId, string $permissionSlug): void
    {
        if (! $this->hasOrgPermission($tenantId, $userId, $permissionSlug)) {
            abort(403, "Missing required permission: {$permissionSlug}");
        }
    }
}
