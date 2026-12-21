<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $context = app(TenantContext::class);

        $tenant = null;
        $branches = [];
        $userTenants = [];
        $unreadNotifications = 0;

        if ($user !== null) {
            $userTenants = Cache::remember("inertia:user_tenants:{$user->id}", 15, static function () use ($user): array {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    return DB::select(
                        'SELECT tenant_id, slug, legal_name, trade_name, status FROM public.fn_list_user_tenants(?)',
                        [(string) $user->id],
                    );
                }

                return DB::table('memberships')
                    ->join('tenants', 'tenants.id', '=', 'memberships.tenant_id')
                    ->leftJoin('organizations', 'organizations.tenant_id', '=', 'tenants.id')
                    ->where('memberships.user_id', $user->id)
                    ->where('memberships.status', 'active')
                    ->select([
                        'tenants.id as tenant_id',
                        'tenants.slug',
                        'organizations.legal_name',
                        'organizations.trade_name',
                        'tenants.status',
                    ])
                    ->get()
                    ->all();
            });
        }

        if ($context->isResolved()) {
            $tenantId = $context->tenantId();
            $tenant = Cache::remember("inertia:tenant:{$tenantId}", 15, static fn () => DB::table('tenants')
                ->leftJoin('organizations', 'organizations.tenant_id', '=', 'tenants.id')
                ->where('tenants.id', $tenantId)
                ->select([
                    'tenants.id',
                    'tenants.slug',
                    'tenants.status',
                    'organizations.legal_name',
                    'organizations.trade_name',
                    'organizations.default_currency',
                ])
                ->first());

            $branches = Cache::remember("inertia:branches:{$tenantId}", 15, static fn () => DB::table('branches')
                ->where('tenant_id', $tenantId)
                ->select(['id', 'code', 'name', 'is_head_office'])
                ->orderByDesc('is_head_office')
                ->orderBy('name')
                ->get()
                ->all());

            $unreadNotifications = Cache::remember("inertia:unread:{$tenantId}:{$user?->id}", 15, static fn () => DB::table('notifications')
                ->where('tenant_id', $tenantId)
                ->where('notifiable_id', (string) $user?->id)
                ->whereNull('read_at')
                ->count());
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => (string) $user->id,
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'is_platform_staff' => (bool) $user->is_platform_staff,
                    'mfa_enabled' => $user->totp_confirmed_at !== null,
                    'email_verified' => $user->email_verified_at !== null,
                    'workspace_mode' => (string) ($user->workspace_mode ?? 'essential'),
                ] : null,
            ],
            'tenant' => $tenant ? [
                'id' => (string) $tenant->id,
                'slug' => (string) $tenant->slug,
                'status' => (string) $tenant->status,
                'name' => (string) ($tenant->trade_name ?: $tenant->legal_name ?: $tenant->slug),
                'default_currency' => (string) ($tenant->default_currency ?: 'INR'),
                'is_read_only' => $context->isReadOnly(),
                'active_branch_id' => $context->branchId(),
            ] : null,
            'branches' => $branches,
            'user_tenants' => $userTenants,
            'notifications' => [
                'unread_count' => $unreadNotifications,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
