<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final readonly class RoleController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'users.view');

        $roles = DB::table('roles')
            ->where('scope', 'organization')
            ->where(function ($q) use ($tenantId): void {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
            })
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get()
            ->map(function (object $role): array {
                $permSlugs = DB::table('role_permissions')
                    ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                    ->where('role_permissions.role_id', $role->id)
                    ->pluck('permissions.slug')
                    ->all();

                return [
                    'id' => (string) $role->id,
                    'slug' => (string) $role->slug,
                    'name' => (string) $role->name,
                    'is_system' => (bool) $role->is_system,
                    'permissions' => $permSlugs,
                ];
            })
            ->all();

        $allPermissions = DB::table('permissions')
            ->where('scope', 'organization')
            ->select(['id', 'slug', 'module', 'action'])
            ->orderBy('module')
            ->orderBy('action')
            ->get()
            ->all();

        return Inertia::render('Settings/Roles', [
            'roles' => $roles,
            'available_permissions' => $allPermissions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $actorId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $actorId, 'users.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string'],
        ]);

        // Prevent privilege escalation: actor cannot grant permissions they do not hold.
        $actorPerms = $this->permissions->permissionsForMembership($tenantId, $actorId);
        $requested = array_values(array_unique($validated['permissions']));
        $unauthorized = array_diff($requested, $actorPerms);

        if ($unauthorized !== []) {
            throw ValidationException::withMessages([
                'permissions' => ['Cannot grant permissions you do not hold: '.implode(', ', $unauthorized)],
            ]);
        }

        $slug = Str::slug($validated['name']);
        $exists = DB::table('roles')
            ->where('tenant_id', $tenantId)
            ->where('slug', $slug)
            ->where('scope', 'organization')
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['name' => ['A custom role with this name already exists.']]);
        }

        $roleId = (string) Str::uuid7();
        $now = now('UTC');

        DB::transaction(function () use ($tenantId, $roleId, $slug, $validated, $requested, $now): void {
            DB::table('roles')->insert([
                'id' => $roleId,
                'tenant_id' => $tenantId,
                'slug' => $slug,
                'name' => trim($validated['name']),
                'scope' => 'organization',
                'is_system' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $permIds = DB::table('permissions')
                ->where('scope', 'organization')
                ->whereIn('slug', $requested)
                ->pluck('id');

            foreach ($permIds as $permId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ]);
            }
        });

        $this->audit->record(
            action: 'role.created',
            resourceType: 'role',
            resourceId: $roleId,
            after: ['name' => trim($validated['name']), 'permissions' => $requested],
        );

        return redirect()->route('settings.roles')->with('success', 'Custom role created.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $actorId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $actorId, 'users.manage');

        $role = DB::table('roles')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('is_system', false)
            ->first();

        if ($role === null) {
            abort(404, 'Custom role not found or system roles cannot be deleted.');
        }

        DB::table('roles')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        $this->audit->record(action: 'role.deleted', resourceType: 'role', resourceId: $id, before: ['name' => $role->name]);

        return redirect()->route('settings.roles')->with('success', 'Custom role deleted.');
    }
}
