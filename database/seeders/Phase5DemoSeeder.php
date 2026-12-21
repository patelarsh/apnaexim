<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Isolated Phase 5 synthetic SaaS, Portal, Integration, Automation, OCR & Support demo data.
 * NEVER invoked by DatabaseSeeder.php.
 */
final class Phase5DemoSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = (string) DB::table('tenants')->orderBy('created_at')->value('id');
        $userId = (string) DB::table('users')->orderBy('created_at')->value('id');

        if ($tenantId === '' || $userId === '') {
            return;
        }

        $partnerId = (string) DB::table('business_partners')->where('tenant_id', $tenantId)->value('id');

        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenantId]);

        $addonId = (string) Str::uuid7();
        DB::table('subscription_addons')->insertOrIgnore([
            'id' => $addonId,
            'code' => 'demo-extra-storage',
            'name' => 'Extra 50 GB Document Vault',
            'feature_key' => 'storage.bytes',
            'quantity_increment' => 53687091200,
            'currency_code' => 'INR',
            'is_active' => true,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        if ($partnerId !== '') {
            DB::table('portal_invitations')->insertOrIgnore([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'partner_id' => $partnerId,
                'portal_type' => 'buyer',
                'email' => 'buyer-demo@alnoorspices.example.test',
                'token_hash' => hash('sha256', 'demo-buyer-token-only'),
                'status' => 'pending',
                'expires_at' => now('UTC')->addDays(7),
                'invited_by' => $userId,
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
        }

        DB::table('accounting_mappings')->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'provider' => 'tally',
            'apnaexim_account_key' => 'sales_export',
            'external_ledger_name' => 'Spice Export Sales',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        DB::table('automation_rules')->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'name' => 'Overdue Export Invoice Follow-up',
            'trigger_event' => 'invoice.overdue',
            'action_type' => 'create_task',
            'is_enabled' => true,
            'created_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        DB::table('support_tickets')->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'ticket_number' => 'SUP-DEMO0001',
            'category' => 'integrations',
            'priority' => 'medium',
            'subject' => 'Verify Tally XML voucher ledger mapping',
            'description' => 'Synthetic demo ticket for local Phase 5 walkthrough.',
            'status' => 'open',
            'created_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);
    }
}
