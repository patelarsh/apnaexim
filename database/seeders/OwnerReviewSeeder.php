<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Isolated Phase 6.1 Owner Review Seeder.
 * Creates 11 role-specific synthetic demo accounts for localhost:8080 review.
 * NEVER invoked by DatabaseSeeder.php or production seeders.
 */
final class OwnerReviewSeeder extends Seeder
{
    public function run(): void
    {
        $now = now('UTC');
        $passwordHash = Hash::make('OwnerReview!2026');

        // 1. Ensure Origintra Exim Pilot tenant exists
        $this->call(OrigintraPilotSeeder::class);
        $tenantId = (string) DB::table('tenants')->where('slug', 'origintra-exim-pilot')->value('id');
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenantId]);

        // 2. Platform Super Administrator (MFA-ready synthetic account)
        $this->upsertUser('Platform Super Admin', 'superadmin@apnaexim.example.test', $passwordHash, true, $now);

        // 3. Organization Role Accounts (on Origintra Exim)
        $orgAccounts = [
            ['name' => 'Origintra Documentation Exec', 'email' => 'docs@origintra.example.test', 'role' => 'documentation_exec'],
            ['name' => 'Origintra Procurement Exec', 'email' => 'procurement@origintra.example.test', 'role' => 'purchase_exec'],
            ['name' => 'Origintra Warehouse Manager', 'email' => 'warehouse@origintra.example.test', 'role' => 'warehouse_manager'],
            ['name' => 'Origintra Quality Inspector', 'email' => 'quality@origintra.example.test', 'role' => 'quality_inspector'],
            ['name' => 'Origintra Finance Accountant', 'email' => 'finance@origintra.example.test', 'role' => 'accountant'],
            ['name' => 'Origintra Compliance Officer', 'email' => 'compliance@origintra.example.test', 'role' => 'compliance_officer'],
        ];

        foreach ($orgAccounts as $acc) {
            $uid = $this->upsertUser($acc['name'], $acc['email'], $passwordHash, false, $now);
            $membershipId = (string) DB::table('memberships')->where('tenant_id', $tenantId)->where('user_id', $uid)->value('id');
            if ($membershipId === '') {
                $membershipId = (string) Str::uuid7();
                DB::table('memberships')->insert([
                    'id' => $membershipId,
                    'tenant_id' => $tenantId,
                    'user_id' => $uid,
                    'status' => 'active',
                    'is_external_partner' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $roleId = DB::table('roles')->whereNull('tenant_id')->where('slug', $acc['role'])->where('scope', 'organization')->value('id');
            if ($roleId !== null) {
                DB::table('membership_roles')->insertOrIgnore([
                    'tenant_id' => $tenantId,
                    'membership_id' => $membershipId,
                    'role_id' => $roleId,
                ]);
            }
        }

        // Ensure pilot-owner also has owner role assigned
        $ownerUid = (string) DB::table('users')->where('email', 'pilot-owner@origintra.example.test')->value('id');
        if ($ownerUid !== '') {
            $ownerMemId = (string) DB::table('memberships')->where('tenant_id', $tenantId)->where('user_id', $ownerUid)->value('id');
            $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->where('scope', 'organization')->value('id');
            if ($ownerMemId !== '' && $ownerRoleId !== null) {
                DB::table('membership_roles')->insertOrIgnore([
                    'tenant_id' => $tenantId,
                    'membership_id' => $ownerMemId,
                    'role_id' => $ownerRoleId,
                ]);
            }
        }

        // 4. External Partner Portal Users (Buyer, Supplier, Freight Forwarder)
        $buyerPartnerId = (string) DB::table('business_partners')->where('tenant_id', $tenantId)->where('country_code', 'AE')->value('id');
        $supplierPartnerId = (string) DB::table('business_partners')->where('tenant_id', $tenantId)->where('country_code', 'IN')->value('id');

        $forwarderPartnerId = (string) DB::table('business_partners')->where('tenant_id', $tenantId)->where('company_name', 'Kaveri Freight Forwarders')->value('id');
        if ($forwarderPartnerId === '') {
            $forwarderPartnerId = (string) Str::uuid7();
            DB::table('business_partners')->insert([
                'id' => $forwarderPartnerId,
                'tenant_id' => $tenantId,
                'company_name' => 'Kaveri Freight Forwarders',
                'country_code' => 'IN',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $portals = [
            ['name' => 'Al Barakah Buyer Portal', 'email' => 'buyer@albarakah.example.test', 'partner_id' => $buyerPartnerId, 'type' => 'buyer'],
            ['name' => 'Unjha Agro Supplier Portal', 'email' => 'supplier@unjhaagro.example.test', 'partner_id' => $supplierPartnerId, 'type' => 'supplier'],
            ['name' => 'Kaveri Forwarder Portal', 'email' => 'forwarder@kaverifreight.example.test', 'partner_id' => $forwarderPartnerId, 'type' => 'partner'],
        ];

        foreach ($portals as $p) {
            if ($p['partner_id'] === '') {
                continue;
            }
            $uid = $this->upsertUser($p['name'], $p['email'], $passwordHash, false, $now);
            DB::table('memberships')->insertOrIgnore([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'user_id' => $uid,
                'status' => 'active',
                'is_external_partner' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('portal_accounts')->updateOrInsert(
                ['tenant_id' => $tenantId, 'user_id' => $uid, 'portal_type' => $p['type']],
                ['id' => (string) Str::uuid7(), 'partner_id' => $p['partner_id'], 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    private function upsertUser(string $name, string $email, string $passwordHash, bool $isPlatformStaff, mixed $now): string
    {
        $existing = DB::table('users')->where('email', $email)->value('id');
        if ($existing !== null) {
            return (string) $existing;
        }

        $id = (string) Str::uuid7();
        DB::table('users')->insert([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'password' => $passwordHash,
            'email_verified_at' => $now,
            'is_platform_staff' => $isPlatformStaff,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }
}
