<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Isolated Origintra Exim Pilot Seeder (synthetic spice export demonstration).
 * NEVER invoked by DatabaseSeeder.php or production seeders.
 */
final class OrigintraPilotSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = (string) Str::uuid7();
        $ownerId = (string) Str::uuid7();

        DB::table('tenants')->insertOrIgnore([
            'id' => $tenantId,
            'slug' => 'origintra-exim-pilot',
            'status' => 'active',
            'data_region' => 'ap-south-1',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $actualTenantId = (string) DB::table('tenants')->where('slug', 'origintra-exim-pilot')->value('id');

        DB::table('organizations')->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $actualTenantId,
            'legal_name' => 'Origintra Exim (Synthetic Pilot)',
            'trade_name' => 'Origintra Exim',
            'country_code' => 'IN',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        DB::table('users')->insertOrIgnore([
            'id' => $ownerId,
            'name' => 'Origintra Pilot Owner',
            'email' => 'pilot-owner@origintra.example.test',
            'password' => Hash::make('PilotDemo!2026'),
            'email_verified_at' => now('UTC'),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $actualUserId = (string) DB::table('users')->where('email', 'pilot-owner@origintra.example.test')->value('id');
        DB::table('memberships')->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $actualTenantId,
            'user_id' => $actualUserId,
            'status' => 'active',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$actualTenantId]);

        $buyerId = (string) Str::uuid7();
        $supplierId = (string) Str::uuid7();
        DB::table('business_partners')->insertOrIgnore([
            ['id' => $buyerId, 'tenant_id' => $actualTenantId, 'company_name' => 'Al Barakah Spice Trading LLC', 'country_code' => 'AE', 'created_at' => now('UTC'), 'updated_at' => now('UTC')],
            ['id' => $supplierId, 'tenant_id' => $actualTenantId, 'company_name' => 'Unjha Agro Processors', 'country_code' => 'IN', 'created_at' => now('UTC'), 'updated_at' => now('UTC')],
        ]);

        DB::table('products')->insertOrIgnore([
            ['id' => (string) Str::uuid7(), 'tenant_id' => $actualTenantId, 'sku' => 'ORG-JEERA-99', 'name' => 'Cumin Seeds Singapore 99% Machine Clean', 'hs_code' => '09093129', 'uom_code' => 'KG', 'created_at' => now('UTC'), 'updated_at' => now('UTC')],
            ['id' => (string) Str::uuid7(), 'tenant_id' => $actualTenantId, 'sku' => 'ORG-HALDI-3P', 'name' => 'Turmeric Finger Salem Grade 3% Curcumin', 'hs_code' => '09103020', 'uom_code' => 'KG', 'created_at' => now('UTC'), 'updated_at' => now('UTC')],
        ]);
    }
}
