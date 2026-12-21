<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds the 5 platform roles, 14 organization roles, and module/action permission catalog
 * defined in PERMISSIONS.md. Safe to run idempotently.
 */
final class PermissionSeeder extends Seeder
{
    /** @var list<string> */
    private const ACTIONS = ['view', 'create', 'edit', 'delete', 'approve', 'reject', 'download', 'export', 'share', 'manage'];

    /** @var list<string> */
    private const ORG_MODULES = [
        'organization', 'users', 'billing', 'masters', 'crm', 'partners', 'catalog', 'costing',
        'sales', 'purchasing', 'documents', 'shipments', 'inventory', 'quality',
        'finance', 'compliance', 'reports', 'audit_logs', 'integrations',
    ];

    /** @var list<string> */
    private const PLATFORM_MODULES = [
        'platform_overview', 'organizations', 'subscriptions', 'invoices',
        'feature_flags', 'support_tickets', 'announcements', 'global_masters',
        'system_health', 'security_events', 'retention',
    ];

    /** @var array<string, string> */
    private const PLATFORM_ROLES = [
        'super_admin' => 'Super Administrator',
        'platform_admin' => 'Platform Administrator',
        'billing_admin' => 'Billing Administrator',
        'support_exec' => 'Support Executive',
        'security_auditor' => 'Security Auditor',
    ];

    /** @var array<string, string> */
    private const ORG_ROLES = [
        'owner' => 'Organization Owner',
        'managing_director' => 'Managing Director',
        'export_manager' => 'Export Manager',
        'import_manager' => 'Import Manager',
        'documentation_exec' => 'Documentation Executive',
        'sales_exec' => 'Sales Executive',
        'purchase_exec' => 'Purchase Executive',
        'logistics_manager' => 'Logistics Manager',
        'warehouse_manager' => 'Warehouse Manager',
        'accountant' => 'Accountant',
        'compliance_officer' => 'Compliance Officer',
        'quality_inspector' => 'Quality Inspector',
        'viewer' => 'Viewer',
        'external_auditor' => 'External Auditor',
    ];

    public function run(): void
    {
        $now = now('UTC');

        foreach (self::ORG_MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $this->upsertPermission("{$module}.{$action}", $module, $action, 'organization', $now);
            }
        }

        foreach (self::PLATFORM_MODULES as $module) {
            foreach (['view', 'create', 'edit', 'approve', 'export', 'manage'] as $action) {
                $this->upsertPermission("platform.{$module}.{$action}", $module, $action, 'platform', $now);
            }
        }

        foreach (self::PLATFORM_ROLES as $slug => $name) {
            $this->upsertRole($slug, $name, 'platform', $now);
        }

        foreach (self::ORG_ROLES as $slug => $name) {
            $this->upsertRole($slug, $name, 'organization', $now);
        }

        // Grant full org permissions to owner and full platform permissions to super_admin.
        $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->where('scope', 'organization')->value('id');
        if ($ownerRoleId) {
            $orgPermIds = DB::table('permissions')->where('scope', 'organization')->pluck('id');
            foreach ($orgPermIds as $permId) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $ownerRoleId, 'permission_id' => $permId]);
            }
        }

        $superAdminId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->where('scope', 'platform')->value('id');
        if ($superAdminId) {
            $platPermIds = DB::table('permissions')->where('scope', 'platform')->pluck('id');
            foreach ($platPermIds as $permId) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $superAdminId, 'permission_id' => $permId]);
            }
        }
    }

    private function upsertPermission(string $slug, string $module, string $action, string $scope, mixed $now): void
    {
        $exists = DB::table('permissions')->where('slug', $slug)->exists();
        if (! $exists) {
            DB::table('permissions')->insert([
                'id' => (string) Str::uuid7(),
                'slug' => $slug,
                'module' => $module,
                'action' => $action,
                'scope' => $scope,
                'description' => ucfirst($action).' '.$module,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function upsertRole(string $slug, string $name, string $scope, mixed $now): void
    {
        $exists = DB::table('roles')->whereNull('tenant_id')->where('slug', $slug)->where('scope', $scope)->exists();
        if (! $exists) {
            DB::table('roles')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => null,
                'slug' => $slug,
                'name' => $name,
                'scope' => $scope,
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
