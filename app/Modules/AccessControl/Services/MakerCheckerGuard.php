<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Services;

use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enforces separation of duties (maker != checker) for sensitive actions.
 */
final readonly class MakerCheckerGuard
{
    public function __construct(private AuditLogger $audit) {}

    public function assertDistinctChecker(
        string $tenantId,
        string $module,
        string $action,
        string $makerUserId,
        string $checkerUserId,
        string $resourceType,
        string $resourceId,
    ): void {
        $workflow = DB::table('approval_workflows')
            ->where('tenant_id', $tenantId)
            ->where('module', $module)
            ->where('action', $action)
            ->where('is_active', true)
            ->first();

        if ($workflow === null || ! $workflow->require_distinct_checker) {
            return;
        }

        if (hash_equals($makerUserId, $checkerUserId)) {
            $this->audit->record(
                action: 'approval.self_approval_blocked',
                resourceType: $resourceType,
                resourceId: $resourceId,
                after: ['module' => $module, 'action' => $action],
                tenantId: $tenantId,
                actorUserId: $checkerUserId,
            );

            throw ValidationException::withMessages([
                'approval' => ['Separation of duties requires a different authorized user to approve this record.'],
            ]);
        }
    }
}
