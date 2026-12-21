<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Billing\Services\EntitlementService;
use App\Support\AuditLogger;
use App\Support\IndianIdentifierValidator;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final readonly class BranchController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private EntitlementService $entitlements,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.view');

        $branches = DB::table('branches')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_head_office')
            ->orderBy('name')
            ->get()
            ->all();

        $maxLimit = $this->entitlements->valueFor($tenantId, 'branches.max');

        return Inertia::render('Settings/Branches', [
            'branch_list' => $branches,
            'branch_limit' => $maxLimit,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $activeCount = DB::table('branches')->where('tenant_id', $tenantId)->where('is_active', true)->count();
        if (! $this->entitlements->withinLimit($tenantId, 'branches.max', $activeCount)) {
            throw ValidationException::withMessages([
                'name' => ['Branch limit reached for your current subscription plan. Upgrade to add more branches.'],
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:24', 'alpha_dash'],
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'state' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'max:15'],
        ]);

        if (! empty($validated['gstin']) && ! IndianIdentifierValidator::isValidGstin($validated['gstin'])) {
            throw ValidationException::withMessages([
                'gstin' => ['GSTIN format is invalid (expected 15-character alphanumeric format).'],
            ]);
        }

        $code = strtoupper($validated['code']);
        $exists = DB::table('branches')->where('tenant_id', $tenantId)->where('code', $code)->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'code' => ['A branch with this code already exists in your organization.'],
            ]);
        }

        $orgId = DB::table('organizations')->where('tenant_id', $tenantId)->value('id');
        if (! $orgId) {
            throw ValidationException::withMessages([
                'name' => ['Complete organization onboarding before adding branches.'],
            ]);
        }

        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('branches')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'organization_id' => $orgId,
            'code' => $code,
            'name' => trim($validated['name']),
            'address' => $validated['address'] ?? null,
            'state' => $validated['state'] ?? null,
            'gstin' => ! empty($validated['gstin']) ? strtoupper($validated['gstin']) : null,
            'is_head_office' => false,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record(
            action: 'branch.created',
            resourceType: 'branch',
            resourceId: $id,
            after: ['code' => $code, 'name' => trim($validated['name'])],
        );

        return redirect()->route('settings.branches')->with('success', 'Branch created.');
    }

    public function toggleActive(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $branch = DB::table('branches')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if ($branch === null) {
            abort(404);
        }

        if ($branch->is_head_office) {
            throw ValidationException::withMessages([
                'branch' => ['The head office branch cannot be deactivated.'],
            ]);
        }

        $next = ! (bool) $branch->is_active;
        DB::table('branches')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->update(['is_active' => $next, 'updated_at' => now('UTC')]);

        $this->audit->record(
            action: $next ? 'branch.activated' : 'branch.deactivated',
            resourceType: 'branch',
            resourceId: $id,
            before: ['is_active' => (bool) $branch->is_active],
            after: ['is_active' => $next],
        );

        return redirect()->route('settings.branches')->with('success', $next ? 'Branch activated.' : 'Branch deactivated.');
    }
}
