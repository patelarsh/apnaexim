<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Enforces time-limited (max 60 min), customer-consented, audited support access.
 */
final readonly class SupportAccessService
{
    private const MAX_DURATION_MINUTES = 60;

    public function __construct(private AuditLogger $audit) {}

    public function requestAccess(string $tenantId, string $platformUserId, string $reason): string
    {
        $id = (string) Str::uuid7();

        DB::table('support_access_grants')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'requested_by_platform_user_id' => $platformUserId,
            'reason' => trim($reason),
            'status' => 'requested',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record(
            action: 'support_access.requested',
            resourceType: 'support_access_grant',
            resourceId: $id,
            after: ['reason' => trim($reason)],
            tenantId: $tenantId,
            actorUserId: $platformUserId,
        );

        return $id;
    }

    public function approveGrant(string $tenantId, string $grantId, string $tenantOwnerUserId, int $durationMinutes = 30): void
    {
        if ($durationMinutes < 5 || $durationMinutes > self::MAX_DURATION_MINUTES) {
            throw ValidationException::withMessages([
                'duration_minutes' => ['Support access duration must be between 5 and 60 minutes.'],
            ]);
        }

        $now = now('UTC');
        $updated = DB::table('support_access_grants')
            ->where('id', $grantId)
            ->where('tenant_id', $tenantId)
            ->where('status', 'requested')
            ->update([
                'status' => 'approved',
                'approved_by_tenant_user_id' => $tenantOwnerUserId,
                'approved_at' => $now,
                'expires_at' => $now->copy()->addMinutes($durationMinutes),
                'updated_at' => $now,
            ]);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'grant' => ['Grant request was not found or is no longer pending approval.'],
            ]);
        }

        $this->audit->record(
            action: 'support_access.approved',
            resourceType: 'support_access_grant',
            resourceId: $grantId,
            after: ['duration_minutes' => $durationMinutes],
            tenantId: $tenantId,
            actorUserId: $tenantOwnerUserId,
        );
    }

    public function revokeGrant(string $tenantId, string $grantId, string $actorUserId): void
    {
        DB::table('support_access_grants')
            ->where('id', $grantId)
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['requested', 'approved'])
            ->update([
                'status' => 'revoked',
                'revoked_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

        $this->audit->record(
            action: 'support_access.revoked',
            resourceType: 'support_access_grant',
            resourceId: $grantId,
            tenantId: $tenantId,
            actorUserId: $actorUserId,
        );
    }

    public function hasActiveGrant(string $tenantId, string $platformUserId): bool
    {
        return DB::table('support_access_grants')
            ->where('tenant_id', $tenantId)
            ->where('requested_by_platform_user_id', $platformUserId)
            ->where('status', 'approved')
            ->where('expires_at', '>', now('UTC'))
            ->exists();
    }
}
