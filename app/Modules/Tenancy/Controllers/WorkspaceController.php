<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Controllers;

use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final readonly class WorkspaceController
{
    public function __construct(private AuditLogger $audit) {}

    public function switchTenant(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'uuid'],
        ]);

        $user = $request->user();
        $targetTenantId = $validated['tenant_id'];

        // Verify membership strictly server-side via SECURITY DEFINER lookup.
        if (DB::connection()->getDriverName() === 'pgsql') {
            $membership = DB::selectOne(
                'SELECT tenant_id FROM public.fn_resolve_user_membership(?, ?)',
                [(string) $user?->id, $targetTenantId],
            );
        } else {
            $membership = DB::table('memberships')
                ->where('user_id', $user?->id)
                ->where('tenant_id', $targetTenantId)
                ->where('status', 'active')
                ->first();
        }

        if ($membership === null) {
            abort(403, 'You do not have active access to that organization.');
        }

        $request->session()->put('active_tenant_id', $targetTenantId);

        $this->audit->record(
            action: 'workspace.switched',
            resourceType: 'tenant',
            resourceId: $targetTenantId,
            tenantId: $targetTenantId,
            actorUserId: (string) $user?->id,
        );

        return redirect()->route('dashboard')->with('success', 'Switched active organization.');
    }
}
