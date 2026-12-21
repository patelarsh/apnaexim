<?php

declare(strict_types=1);

namespace App\Modules\Platform\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Platform\Services\SupportAccessService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final readonly class SupportAccessController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private SupportAccessService $supportAccess,
        private AuditLogger $audit,
    ) {}

    public function tenantIndex(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.view');

        $grants = DB::table('support_access_grants')
            ->leftJoin('users', 'users.id', '=', 'support_access_grants.requested_by_platform_user_id')
            ->where('support_access_grants.tenant_id', $tenantId)
            ->select([
                'support_access_grants.id',
                'support_access_grants.reason',
                'support_access_grants.status',
                'support_access_grants.expires_at',
                'support_access_grants.created_at',
                'users.name as requested_by_name',
            ])
            ->orderByDesc('support_access_grants.created_at')
            ->get()
            ->all();

        return Inertia::render('Settings/SupportAccess', ['grants' => $grants]);
    }

    public function approve(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate([
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:60'],
        ]);

        $this->supportAccess->approveGrant($tenantId, $id, $userId, (int) $validated['duration_minutes']);

        return redirect()->route('settings.support-access')->with('success', 'Time-limited support access approved.');
    }

    public function revoke(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $this->supportAccess->revokeGrant($tenantId, $id, $userId);

        return redirect()->route('settings.support-access')->with('success', 'Support access revoked.');
    }

    public function adminOverview(): Response
    {
        return Inertia::render('Admin/Overview', [
            'totals' => [
                'tenants' => DB::table('tenants')->count(),
                'active_subscriptions' => DB::table('subscriptions')->where('status', 'active')->count(),
                'trial_tenants' => DB::table('tenants')->where('status', 'trial')->count(),
                'pending_support_grants' => DB::table('support_access_grants')->where('status', 'requested')->count(),
            ],
        ]);
    }

    public function adminOrganizations(): Response
    {
        $orgs = DB::table('tenants')
            ->leftJoin('organizations', 'organizations.tenant_id', '=', 'tenants.id')
            ->select([
                'tenants.id',
                'tenants.slug',
                'tenants.status',
                'tenants.data_region',
                'tenants.created_at',
                'organizations.legal_name',
                'organizations.country_code',
            ])
            ->orderByDesc('tenants.created_at')
            ->limit(100)
            ->get()
            ->all();

        return Inertia::render('Admin/Organizations', ['organizations' => $orgs]);
    }

    public function adminSubscriptions(): Response
    {
        $plans = DB::table('subscription_plans')->orderBy('sort_order')->get()->all();

        return Inertia::render('Admin/Subscriptions', [
            'plans' => $plans,
            'gateway_configured' => false,
        ]);
    }

    public function updatePlan(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'monthly_price' => ['nullable', 'numeric', 'min:0'],
            'annual_price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $plan = DB::table('subscription_plans')->where('id', $id)->first();
        if ($plan === null) {
            abort(404);
        }

        DB::table('subscription_plans')->where('id', $id)->update([
            'monthly_price' => $validated['monthly_price'],
            'annual_price' => $validated['annual_price'],
            'is_active' => $validated['is_active'],
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record(
            action: 'plan.updated',
            resourceType: 'subscription_plan',
            resourceId: $id,
            before: ['monthly_price' => $plan->monthly_price, 'annual_price' => $plan->annual_price],
            after: $validated,
            actorUserId: (string) $request->user()?->id,
        );

        return redirect()->route('admin.subscriptions')->with('success', 'Subscription plan updated.');
    }

    public function adminAuditLogs(): Response
    {
        $logs = DB::table('audit_logs')
            ->select(['id', 'tenant_id', 'action', 'resource_type', 'resource_id', 'ip_address', 'occurred_at'])
            ->orderByDesc('occurred_at')
            ->limit(100)
            ->get()
            ->all();

        return Inertia::render('Admin/AuditLogs', ['logs' => $logs]);
    }
}
