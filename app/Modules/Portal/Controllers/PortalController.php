<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Portal\Services\PortalAndCommsService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final readonly class PortalController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private PortalAndCommsService $portal,
    ) {}

    public function manage(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'partners.view');

        $invitations = DB::table('portal_invitations as pi')
            ->join('business_partners as bp', 'bp.id', '=', 'pi.partner_id')
            ->where('pi.tenant_id', $tenantId)
            ->select(['pi.id', 'pi.portal_type', 'pi.email', 'pi.status', 'pi.expires_at', 'bp.company_name'])
            ->orderByDesc('pi.created_at')
            ->limit(30)
            ->get()
            ->all();

        $submissions = DB::table('portal_submissions as ps')
            ->join('business_partners as bp', 'bp.id', '=', 'ps.partner_id')
            ->where('ps.tenant_id', $tenantId)
            ->select(['ps.id', 'ps.portal_type', 'ps.submission_type', 'ps.review_status', 'ps.payload', 'ps.created_at', 'bp.company_name'])
            ->orderByDesc('ps.created_at')
            ->limit(30)
            ->get()
            ->all();

        $partners = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->select(['id', 'company_name'])
            ->orderBy('company_name')
            ->get()
            ->all();

        return Inertia::render('Portals/Manage', [
            'invitations' => $invitations,
            'submissions' => $submissions,
            'partners' => $partners,
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'partners.manage');

        $validated = $request->validate([
            'partner_id' => ['required', 'uuid'],
            'portal_type' => ['required', 'in:buyer,supplier,partner'],
            'email' => ['required', 'email', 'max:160'],
        ]);

        $this->portal->invitePartner($tenantId, $validated['partner_id'], $validated['portal_type'], $validated['email'], $userId);

        return back()->with('success', 'Portal invitation sent via Mailpit.');
    }

    public function reviewSubmission(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'partners.manage');

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->portal->reviewSubmission($tenantId, $id, $validated['decision'], $userId, $validated['notes'] ?? null);

        return back()->with('success', 'Portal submission reviewed.');
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $userId = (string) $request->user()?->id;
        $inv = $this->portal->acceptInvitation($token, $userId);

        return redirect()->route("portal.{$inv->portal_type}")->with('success', 'Portal access activated.');
    }

    public function buyer(Request $request): Response
    {
        $account = $this->resolvePortalAccount($request, 'buyer');

        return Inertia::render('Portals/Buyer', [
            'portal_type' => 'buyer',
            'data' => $this->portal->buyerPortalData((string) $account->tenant_id, (string) $account->partner_id),
        ]);
    }

    public function supplier(Request $request): Response
    {
        $account = $this->resolvePortalAccount($request, 'supplier');

        return Inertia::render('Portals/Supplier', [
            'portal_type' => 'supplier',
            'data' => $this->portal->supplierPortalData((string) $account->tenant_id, (string) $account->partner_id),
        ]);
    }

    public function partner(Request $request): Response
    {
        $account = $this->resolvePortalAccount($request, 'partner');

        return Inertia::render('Portals/Partner', [
            'portal_type' => 'partner',
            'data' => $this->portal->servicePartnerPortalData((string) $account->tenant_id, (string) $account->partner_id),
        ]);
    }

    public function submit(Request $request, string $portalType): RedirectResponse
    {
        $account = $this->resolvePortalAccount($request, $portalType);
        $validated = $request->validate([
            'submission_type' => ['required', 'string', 'max:48'],
            'reference_type' => ['nullable', 'string', 'max:48'],
            'reference_id' => ['nullable', 'uuid'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $this->portal->submitPortalAction(
            tenantId: (string) $account->tenant_id,
            portalType: $portalType,
            partnerId: (string) $account->partner_id,
            userId: (string) $request->user()?->id,
            submissionType: $validated['submission_type'],
            referenceType: $validated['reference_type'] ?? null,
            referenceId: $validated['reference_id'] ?? null,
            payload: ['notes' => $validated['notes']],
        );

        return back()->with('success', 'Submission queued for internal verification.');
    }

    private function resolvePortalAccount(Request $request, string $portalType): object
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;

        $account = DB::table('portal_accounts')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('portal_type', $portalType)
            ->where('status', 'active')
            ->first();

        abort_if($account === null, 403, 'No active portal access for this partner role.');

        return $account;
    }
}
