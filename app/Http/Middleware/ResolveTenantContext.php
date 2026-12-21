<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves tenant context strictly from server-side membership/token state.
 * Ignores any client-supplied tenant_id or organization_id values.
 */
final readonly class ResolveTenantContext
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        // Enforce server-side session revocation immediately.
        $sessionHash = hash('sha256', $request->session()->getId());
        $revoked = DB::table('user_sessions')
            ->where('session_id_hash', $sessionHash)
            ->whereNotNull('revoked_at')
            ->exists();
        if ($revoked) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Your session has been revoked.');
        }

        $activeTenantId = $request->session()->get('active_tenant_id');

        if (DB::connection()->getDriverName() === 'pgsql') {
            $preferred = is_string($activeTenantId) && $activeTenantId !== '' ? $activeTenantId : null;
            $membership = DB::selectOne(
                'SELECT tenant_id, default_branch_id, is_external_partner, tenant_status FROM public.fn_resolve_user_membership(?, ?)',
                [(string) $user->id, $preferred],
            );
        } else {
            $membershipQuery = DB::table('memberships')
                ->join('tenants', 'tenants.id', '=', 'memberships.tenant_id')
                ->where('memberships.user_id', $user->id)
                ->where('memberships.status', 'active')
                ->select([
                    'memberships.tenant_id',
                    'memberships.default_branch_id',
                    'memberships.is_external_partner',
                    'tenants.status as tenant_status',
                ]);

            if (is_string($activeTenantId) && $activeTenantId !== '') {
                $membershipQuery->where('memberships.tenant_id', $activeTenantId);
            }

            $membership = $membershipQuery->first();
        }

        if ($membership === null) {
            $request->session()->forget('active_tenant_id');

            return $next($request);
        }

        $organization = DB::table('organizations')
            ->where('tenant_id', $membership->tenant_id)
            ->select(['id'])
            ->first();

        $isReadOnly = in_array($membership->tenant_status, ['grace', 'expired', 'suspended'], true);

        $this->context->set(
            tenantId: (string) $membership->tenant_id,
            organizationId: $organization?->id !== null ? (string) $organization->id : null,
            branchId: $membership->default_branch_id !== null ? (string) $membership->default_branch_id : null,
            actorUserId: (string) $user->id,
            isReadOnly: $isReadOnly,
        );

        try {
            if ($isReadOnly && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                if (! $request->is('settings/billing*', 'logout', 'account/*', 'privacy/exports*')) {
                    abort(423, 'Subscription is read-only. Renew your plan to make changes.');
                }
            }

            return $next($request);
        } finally {
            $this->context->clear();
        }
    }
}
