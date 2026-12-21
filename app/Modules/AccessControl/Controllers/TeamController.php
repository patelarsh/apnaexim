<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Billing\Services\EntitlementService;
use App\Modules\Identity\Mail\TransactionalLinkMail;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final readonly class TeamController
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
        $this->permissions->assertOrgPermission($tenantId, $userId, 'users.view');

        $members = DB::table('memberships')
            ->join('users', 'users.id', '=', 'memberships.user_id')
            ->where('memberships.tenant_id', $tenantId)
            ->select([
                'memberships.id',
                'memberships.user_id',
                'memberships.status',
                'memberships.created_at',
                'users.name',
                'users.email',
                'users.totp_confirmed_at',
            ])
            ->orderBy('users.name')
            ->get()
            ->map(function (object $m) use ($tenantId): array {
                $roles = DB::table('membership_roles')
                    ->join('roles', 'roles.id', '=', 'membership_roles.role_id')
                    ->where('membership_roles.tenant_id', $tenantId)
                    ->where('membership_roles.membership_id', $m->id)
                    ->pluck('roles.name')
                    ->all();

                return [
                    'id' => (string) $m->id,
                    'user_id' => (string) $m->user_id,
                    'name' => (string) $m->name,
                    'email' => (string) $m->email,
                    'status' => (string) $m->status,
                    'mfa_enabled' => $m->totp_confirmed_at !== null,
                    'roles' => $roles,
                    'joined_at' => (string) $m->created_at,
                ];
            })
            ->all();

        $invitations = DB::table('invitations')
            ->leftJoin('roles', 'roles.id', '=', 'invitations.role_id')
            ->where('invitations.tenant_id', $tenantId)
            ->whereNull('invitations.accepted_at')
            ->select([
                'invitations.id',
                'invitations.email',
                'invitations.expires_at',
                'roles.name as role_name',
            ])
            ->orderByDesc('invitations.created_at')
            ->get()
            ->all();

        $roles = DB::table('roles')
            ->where('scope', 'organization')
            ->where(function ($q) use ($tenantId): void {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
            })
            ->select(['id', 'name', 'slug', 'is_system'])
            ->orderBy('name')
            ->get()
            ->all();

        return Inertia::render('Settings/Users', [
            'members' => $members,
            'invitations' => $invitations,
            'roles' => $roles,
            'user_limit' => $this->entitlements->valueFor($tenantId, 'users.max'),
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $actorId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $actorId, 'users.manage');

        $activeUsers = DB::table('memberships')->where('tenant_id', $tenantId)->where('status', 'active')->count();
        if (! $this->entitlements->withinLimit($tenantId, 'users.max', $activeUsers)) {
            throw ValidationException::withMessages([
                'email' => ['Active user limit reached for your current subscription plan.'],
            ]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:200'],
            'role_id' => ['required', 'uuid'],
        ]);

        $email = strtolower(trim($validated['email']));
        $role = DB::table('roles')
            ->where('id', $validated['role_id'])
            ->where('scope', 'organization')
            ->where(function ($q) use ($tenantId): void {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
            })
            ->first();

        if ($role === null) {
            throw ValidationException::withMessages(['role_id' => ['Select a valid organization role.']]);
        }

        $plainToken = Str::random(48);
        $tokenHash = hash('sha256', $plainToken);
        $inviteId = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('invitations')->insert([
            'id' => $inviteId,
            'tenant_id' => $tenantId,
            'email' => $email,
            'role_id' => $role->id,
            'token_hash' => $tokenHash,
            'invited_by_user_id' => $actorId,
            'expires_at' => $now->copy()->addDays(7),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $orgName = (string) (DB::table('organizations')->where('tenant_id', $tenantId)->value('legal_name') ?? 'ApnaExim Workspace');
        $acceptUrl = route('invitations.accept.show', ['token' => $plainToken]);

        Mail::to($email)->send(new TransactionalLinkMail(
            mailSubject: "Invitation to join {$orgName} on ApnaExim",
            heading: "Join {$orgName}",
            bodyText: "You have been invited to join {$orgName} with the role {$role->name}. This invitation expires in 7 days.",
            actionLabel: 'Accept invitation',
            actionUrl: $acceptUrl,
        ));

        $this->audit->record(
            action: 'user.invited',
            resourceType: 'invitation',
            resourceId: $inviteId,
            after: ['email' => $email, 'role' => $role->slug],
        );

        return redirect()->route('settings.users')->with('success', "Invitation sent to {$email}.");
    }

    public function revokeInvitation(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $actorId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $actorId, 'users.manage');

        $deleted = DB::table('invitations')->where('tenant_id', $tenantId)->where('id', $id)->delete();
        if ($deleted === 0) {
            abort(404);
        }

        $this->audit->record(action: 'invitation.revoked', resourceType: 'invitation', resourceId: $id);

        return redirect()->route('settings.users')->with('success', 'Invitation revoked.');
    }

    public function toggleMemberStatus(Request $request, string $membershipId): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $actorId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $actorId, 'users.manage');

        $membership = DB::table('memberships')->where('tenant_id', $tenantId)->where('id', $membershipId)->first();
        if ($membership === null) {
            abort(404);
        }

        if ((string) $membership->user_id === $actorId) {
            throw ValidationException::withMessages(['member' => ['You cannot suspend your own membership.']]);
        }

        $next = $membership->status === 'active' ? 'suspended' : 'active';
        DB::table('memberships')
            ->where('tenant_id', $tenantId)
            ->where('id', $membershipId)
            ->update(['status' => $next, 'updated_at' => now('UTC')]);

        $this->audit->record(
            action: $next === 'active' ? 'member.reactivated' : 'member.suspended',
            resourceType: 'membership',
            resourceId: $membershipId,
            before: ['status' => $membership->status],
            after: ['status' => $next],
        );

        return redirect()->route('settings.users')->with('success', $next === 'active' ? 'Member reactivated.' : 'Member suspended.');
    }

    public function showAcceptInvitation(string $token): Response
    {
        $invite = $this->findInvitationByToken($token);
        if ($invite === null || $invite->accepted_at !== null || now('UTC')->greaterThan($invite->expires_at)) {
            abort(404, 'Invitation is invalid or has expired.');
        }

        return Inertia::render('Auth/AcceptInvitation', [
            'token' => $token,
            'email' => (string) $invite->email,
            'tenant_name' => (string) $invite->tenant_name,
            'existing_user' => User::where('email', strtolower((string) $invite->email))->exists(),
        ]);
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $invite = $this->findInvitationByToken($token);
        if ($invite === null || $invite->accepted_at !== null || now('UTC')->greaterThan($invite->expires_at)) {
            throw ValidationException::withMessages(['invitation' => ['This invitation is invalid or has expired.']]);
        }

        $email = strtolower((string) $invite->email);
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:160'],
                'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $email,
                'password' => $validated['password'],
                'email_verified_at' => now('UTC'),
            ]);
        }

        $tenantId = (string) $invite->tenant_id;
        $this->context->set(tenantId: $tenantId, actorUserId: (string) $user->id);

        try {
            DB::transaction(function () use ($tenantId, $user, $invite): void {
                $now = now('UTC');
                $existing = DB::table('memberships')
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $user->id)
                    ->first();

                $membershipId = $existing !== null ? (string) $existing->id : (string) Str::uuid7();
                if ($existing === null) {
                    DB::table('memberships')->insert([
                        'id' => $membershipId,
                        'tenant_id' => $tenantId,
                        'user_id' => $user->id,
                        'status' => 'active',
                        'is_external_partner' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                if ($invite->role_id !== null) {
                    DB::table('membership_roles')->insertOrIgnore([
                        'tenant_id' => $tenantId,
                        'membership_id' => $membershipId,
                        'role_id' => $invite->role_id,
                    ]);
                }

                DB::table('invitations')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $invite->id)
                    ->update(['accepted_at' => $now, 'updated_at' => $now]);

                $this->audit->record(
                    action: 'invitation.accepted',
                    resourceType: 'invitation',
                    resourceId: (string) $invite->id,
                    tenantId: $tenantId,
                    actorUserId: (string) $user->id,
                );
            });
        } finally {
            $this->context->clear();
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_tenant_id', $tenantId);

        return redirect()->route('dashboard')->with('success', "Joined {$invite->tenant_name}.");
    }

    private function findInvitationByToken(string $plainToken): ?object
    {
        $hash = hash('sha256', $plainToken);

        if (DB::connection()->getDriverName() === 'pgsql') {
            return DB::selectOne(
                'SELECT id, tenant_id, email, role_id, expires_at, accepted_at, tenant_name FROM public.fn_find_invitation_by_token(?)',
                [$hash],
            );
        }

        return DB::table('invitations')
            ->join('tenants', 'tenants.id', '=', 'invitations.tenant_id')
            ->leftJoin('organizations', 'organizations.tenant_id', '=', 'tenants.id')
            ->where('invitations.token_hash', $hash)
            ->select([
                'invitations.id',
                'invitations.tenant_id',
                'invitations.email',
                'invitations.role_id',
                'invitations.expires_at',
                'invitations.accepted_at',
                DB::raw('COALESCE(organizations.trade_name, organizations.legal_name, tenants.slug) as tenant_name'),
            ])
            ->first();
    }
}
