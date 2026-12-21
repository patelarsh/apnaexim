<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Isolated local-only synthetic spice export demonstration dataset.
 * Never invoked by DatabaseSeeder; strictly refuses to run outside local environment.
 */
final class LocalSpiceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('LocalSpiceDemoSeeder may only run in the local environment.');
        }

        $demoPassword = (string) env('APNAEXIM_DEMO_PASSWORD', 'DemoLocalOnly!2026');
        $now = now('UTC');

        $existingTenant = DB::table('tenants')->where('slug', 'demo-saffron-spices')->first();
        if ($existingTenant !== null) {
            $this->command?->info('Demo tenant demo-saffron-spices already exists; skipping duplicate seed.');

            return;
        }

        $tenantId = (string) Str::uuid7();
        $orgId = (string) Str::uuid7();
        $branchId = (string) Str::uuid7();

        DB::table('tenants')->insert([
            'id' => $tenantId,
            'slug' => 'demo-saffron-spices',
            'status' => 'trial',
            'data_region' => 'oci-in',
            'trial_ends_at' => $now->copy()->addDays(14),
            'onboarded_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        /** @var TenantContext $ctx */
        $ctx = app(TenantContext::class);
        $ctx->set($tenantId);

        try {
            DB::table('organizations')->insert([
                'id' => $orgId,
                'tenant_id' => $tenantId,
                'legal_name' => 'Demo Gujarat Spices Export Pvt Ltd (SYNTHETIC)',
                'trade_name' => 'Demo Spices Export',
                'organization_type' => 'merchant_exporter',
                'registered_address' => 'Plot 14, GIDC Spice Park, Unjha, Gujarat 384170, India',
                'country_code' => 'IN',
                'state' => 'Gujarat',
                'contact_email' => 'exports@demo.apnaexim.local',
                'contact_phone' => '+91-2767-000000',
                'default_currency' => 'USD',
                'timezone' => 'Asia/Kolkata',
                'default_incoterm' => 'FOB',
                'default_payment_terms' => '30% advance, 70% against copy of BL',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('branches')->insert([
                'id' => $branchId,
                'tenant_id' => $tenantId,
                'organization_id' => $orgId,
                'code' => 'HO',
                'name' => 'Unjha Head Office',
                'state' => 'Gujarat',
                'is_head_office' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $owner = User::query()->firstOrCreate(
                ['email' => 'owner@demo.apnaexim.local'],
                [
                    'name' => 'Demo Exporter Owner',
                    'password' => Hash::make($demoPassword),
                    'email_verified_at' => $now,
                    'is_platform_staff' => false,
                ],
            );

            $membershipId = (string) Str::uuid7();
            DB::table('memberships')->insert([
                'id' => $membershipId,
                'tenant_id' => $tenantId,
                'user_id' => (string) $owner->id,
                'default_branch_id' => $branchId,
                'status' => 'active',
                'is_external_partner' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $ownerRoleId = DB::table('roles')
                ->whereNull('tenant_id')
                ->where('slug', 'owner')
                ->where('scope', 'organization')
                ->value('id');
            if ($ownerRoleId !== null) {
                DB::table('membership_roles')->insert([
                    'tenant_id' => $tenantId,
                    'membership_id' => $membershipId,
                    'role_id' => (string) $ownerRoleId,
                ]);
            }

            $trialPlanId = DB::table('subscription_plans')->where('code', 'trial')->value('id');
            if ($trialPlanId !== null) {
                DB::table('subscriptions')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'plan_id' => (string) $trialPlanId,
                    'gateway_provider' => 'razorpay',
                    'status' => 'trial',
                    'billing_cycle' => 'monthly',
                    'trial_ends_at' => $now->copy()->addDays(14),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Synthetic buyer & supplier
            $buyerId = (string) Str::uuid7();
            DB::table('business_partners')->insert([
                'id' => $buyerId,
                'tenant_id' => $tenantId,
                'company_name' => 'Demo EuroSpice Foods GmbH (SYNTHETIC)',
                'legal_name' => 'Demo EuroSpice Foods GmbH',
                'country_code' => 'DE',
                'email' => 'procurement@eurospice.example',
                'preferred_currency' => 'USD',
                'lead_status' => 'customer',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('partner_roles')->insert([
                'tenant_id' => $tenantId,
                'partner_id' => $buyerId,
                'role_code' => 'buyer',
            ]);
            DB::table('partner_addresses')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'partner_id' => $buyerId,
                'address_type' => 'billing',
                'address_line' => 'Speicherstadt 42',
                'city' => 'Hamburg',
                'postal_code' => '20457',
                'country_code' => 'DE',
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $supplierId = (string) Str::uuid7();
            DB::table('business_partners')->insert([
                'id' => $supplierId,
                'tenant_id' => $tenantId,
                'company_name' => 'Demo Kutch Agri Growers Co-op (SYNTHETIC)',
                'country_code' => 'IN',
                'preferred_currency' => 'INR',
                'lead_status' => 'active',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('partner_roles')->insert([
                'tenant_id' => $tenantId,
                'partner_id' => $supplierId,
                'role_code' => 'supplier',
            ]);

            // Synthetic spice products (cumin, coriander, turmeric, fennel)
            $products = [
                ['sku' => 'SPC-CUMIN-995', 'name' => 'Cumin Seeds Machine Clean 99.5% (Jeera)', 'hs_code' => '09093129', 'purchase' => '210.0000', 'sell' => '3.1500'],
                ['sku' => 'SPC-CORI-SPL', 'name' => 'Coriander Seeds Split Eagle Grade', 'hs_code' => '09092190', 'purchase' => '95.0000', 'sell' => '1.5200'],
                ['sku' => 'SPC-TURM-SLM', 'name' => 'Turmeric Finger Salem Double Polished', 'hs_code' => '09103020', 'purchase' => '145.0000', 'sell' => '2.2800'],
                ['sku' => 'SPC-FENN-990', 'name' => 'Fennel Seeds Green 99% Bold', 'hs_code' => '09096119', 'purchase' => '165.0000', 'sell' => '2.5500'],
            ];

            $productIds = [];
            foreach ($products as $p) {
                $pid = (string) Str::uuid7();
                $productIds[] = $pid;
                DB::table('products')->insert([
                    'id' => $pid,
                    'tenant_id' => $tenantId,
                    'sku' => $p['sku'],
                    'name' => $p['name'],
                    'hs_code' => $p['hs_code'],
                    'origin_country_code' => 'IN',
                    'uom_code' => 'KG',
                    'purchase_price' => $p['purchase'],
                    'selling_price' => $p['sell'],
                    'currency_code' => 'USD',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('product_packagings')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'product_id' => $pid,
                    'label' => '25 kg PP woven bag',
                    'packaging_type_code' => 'BAG',
                    'units_per_pack' => '1.0000',
                    'net_weight_kg' => '25.0000',
                    'tare_weight_kg' => '0.2000',
                    'gross_weight_kg' => '25.2000',
                    'length_cm' => '75.00',
                    'width_cm' => '45.00',
                    'height_cm' => '18.00',
                    'cbm' => '0.060750',
                    'is_default' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Full synthetic export chain: Quotation -> PI -> Export Order -> Commercial Invoice -> Packing List
            /** @var CommercialWorkflowService $wf */
            $wf = app(CommercialWorkflowService::class);
            $qtId = $wf->createQuotation($tenantId, (string) $owner->id, [
                'partner_id' => $buyerId,
                'quotation_date' => $now->toDateString(),
                'currency_code' => 'USD',
                'incoterm' => 'FOB',
                'named_place' => 'Mundra Port',
                'shipment_mode' => 'sea',
                'payment_terms' => '30% advance, 70% against copy of BL',
                'port_of_loading' => 'INMUN1 (Mundra)',
                'port_of_discharge' => 'DEHAM (Hamburg)',
                'final_destination' => 'Hamburg, Germany',
                'country_of_destination' => 'Germany',
            ], [
                [
                    'product_id' => $productIds[0],
                    'sku' => 'SPC-CUMIN-995',
                    'description' => 'Cumin Seeds Machine Clean 99.5% (Jeera)',
                    'hs_code' => '09093129',
                    'quantity' => '10000',
                    'uom_code' => 'KG',
                    'unit_price' => '3.1500',
                    'package_count' => 400,
                    'packaging_type' => '25 kg PP Bag',
                    'net_weight_kg' => '10000',
                    'gross_weight_kg' => '10080',
                ],
                [
                    'product_id' => $productIds[2],
                    'sku' => 'SPC-TURM-SLM',
                    'description' => 'Turmeric Finger Salem Double Polished',
                    'hs_code' => '09103020',
                    'quantity' => '4000',
                    'uom_code' => 'KG',
                    'unit_price' => '2.2800',
                    'package_count' => 160,
                    'packaging_type' => '25 kg PP Bag',
                    'net_weight_kg' => '4000',
                    'gross_weight_kg' => '4032',
                ],
            ]);

            $piId = $wf->convertQuotationToPi($tenantId, $qtId, (string) $owner->id);
            $orderId = $wf->convertPiToExportOrder($tenantId, $piId, (string) $owner->id, 'ES-PO-2026-081');
            $invId = $wf->convertOrderToInvoice($tenantId, $orderId, (string) $owner->id, 'commercial_invoice');
            $plId = $wf->generatePackingListFromInvoice($tenantId, $invId, (string) $owner->id);
            $wf->finalizeInvoice($tenantId, $invId, (string) $owner->id);
            $wf->finalizePackingList($tenantId, $plId, (string) $owner->id);

            $this->command?->info('Seeded local synthetic spice export tenant: demo-saffron-spices (user: owner@demo.apnaexim.local).');
        } finally {
            $ctx->clear();
        }
    }
}
