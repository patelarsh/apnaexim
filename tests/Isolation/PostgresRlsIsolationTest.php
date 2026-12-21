<?php

declare(strict_types=1);

use App\Support\TenantAwareJob;
use App\Support\TenantContext;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Runtime PostgreSQL RLS & least-privilege verification using the RESTRICTED `apnaexim_app` role
 * (never superuser). Uses synthetic UUIDs cleaned up inside explicit teardown/transactions.
 */
function runtimeAppConnection(): Connection
{
    Config::set('database.connections.pgsql_rls_verify', [
        'driver' => 'pgsql',
        'host' => env('DB_HOST', 'postgres'),
        'port' => env('DB_PORT', '5432'),
        'database' => env('DB_DATABASE', 'apnaexim'),
        'username' => 'apnaexim_app',
        'password' => env('APP_ROLE_PASSWORD', 'local_app_change_me'),
        'charset' => 'utf8',
        'prefix' => '',
        'search_path' => 'public',
    ]);
    DB::purge('pgsql_rls_verify');

    return DB::connection('pgsql_rls_verify');
}

it('verifies runtime DB role is least-privilege without SUPERUSER or BYPASSRLS', function (): void {
    $role = DB::selectOne(
        "SELECT rolsuper, rolbypassrls, rolcreatedb, rolcreaterole FROM pg_roles WHERE rolname = 'apnaexim_app'",
    );

    expect($role)->not->toBeNull()
        ->and((bool) $role->rolsuper)->toBeFalse()
        ->and((bool) $role->rolbypassrls)->toBeFalse()
        ->and((bool) $role->rolcreatedb)->toBeFalse()
        ->and((bool) $role->rolcreaterole)->toBeFalse();
});

it('enables and forces RLS on all required tenant-owned tables', function (): void {
    $expected = [
        'organizations', 'branches', 'financial_years', 'document_sequences',
        'org_bank_accounts', 'org_signatories', 'memberships', 'invitations',
        'membership_roles', 'approval_workflows', 'approval_requests',
        'support_access_grants', 'subscriptions', 'feature_entitlements',
        'subscription_invoices', 'subscription_payments', 'notifications',
        // Phase 3 tenant-owned tables
        'shipments', 'shipment_items', 'shipment_milestones', 'containers', 'container_load_plans',
        'container_vgm_records', 'container_detention_demurrage', 'freight_quotes', 'freight_contracts', 'freight_expenses',
        'shipment_document_checklists',
        'purchase_requisitions', 'purchase_requisition_items', 'supplier_rfqs', 'supplier_rfq_items',
        'purchase_orders', 'purchase_order_items', 'import_orders', 'import_duty_records',
        'goods_receipt_notes', 'goods_receipt_items', 'supplier_invoices', 'purchase_returns',
        'landed_cost_worksheets', 'landed_cost_expenses', 'landed_cost_allocations',
        'warehouses', 'warehouse_locations', 'inventory_batches', 'stock_movements',
        'stock_reservations', 'inventory_valuation_logs',
        'quality_parameters', 'quality_specifications', 'quality_inspections', 'quality_inspection_results',
        'quality_ncrs', 'processing_batches',
        // Phase 4 tenant-owned tables
        'partner_finance_profiles', 'finance_payments', 'finance_payment_allocations',
        'finance_write_offs', 'three_way_match_results',
        'bank_transactions', 'letters_of_credit', 'lc_presentations', 'fx_rate_snapshots',
        'export_realizations', 'import_settlements', 'operational_expenses',
        'compliance_registrations', 'regulatory_rules', 'gst_tax_records',
        'export_incentive_claims', 'compliance_calendar_items', 'trade_screening_records',
        // Phase 5 tenant-owned tables
        'tenant_addons', 'usage_meters', 'subscription_refunds', 'data_portability_requests',
        'portal_invitations', 'portal_accounts', 'portal_submissions', 'document_comments',
        'notification_preferences', 'communication_logs', 'messaging_consents', 'shipment_partner_assignments',
        'integration_connections', 'accounting_mappings', 'accounting_exports', 'api_credentials',
        'webhook_endpoints', 'webhook_deliveries', 'carrier_tracking_events',
        'import_jobs', 'automation_rules', 'automation_executions', 'operational_tasks', 'operational_task_comments',
        'ai_configurations', 'document_extractions', 'ai_audit_logs',
        'support_tickets', 'support_ticket_replies',
    ];

    $rows = DB::select(
        "SELECT c.relname, c.relrowsecurity, c.relforcerowsecurity
         FROM pg_class c
         JOIN pg_namespace n ON n.oid = c.relnamespace
         WHERE n.nspname = 'public' AND c.relkind = 'r'",
    );

    $map = [];
    foreach ($rows as $row) {
        $map[$row->relname] = [(bool) $row->relrowsecurity, (bool) $row->relforcerowsecurity];
    }

    foreach ($expected as $table) {
        expect($map)->toHaveKey($table)
            ->and($map[$table][0])->toBeTrue()
            ->and($map[$table][1])->toBeTrue();
    }
});

it('enforces cross-tenant RLS isolation, fail-closed context, WITH CHECK, and reset under apnaexim_app', function (): void {
    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();
    $orgA = (string) Str::uuid7();
    $orgB = (string) Str::uuid7();
    $branchA = (string) Str::uuid7();
    $branchB = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        ['id' => $tenantA, 'slug' => 'rls-a-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ['id' => $tenantB, 'slug' => 'rls-b-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
    ]);
    DB::table('organizations')->insert([
        ['id' => $orgA, 'tenant_id' => $tenantA, 'legal_name' => 'Tenant A Exports', 'country_code' => 'IN', 'default_currency' => 'INR', 'timezone' => 'Asia/Kolkata', 'created_at' => $now, 'updated_at' => $now],
        ['id' => $orgB, 'tenant_id' => $tenantB, 'legal_name' => 'Tenant B Imports', 'country_code' => 'IN', 'default_currency' => 'INR', 'timezone' => 'Asia/Kolkata', 'created_at' => $now, 'updated_at' => $now],
    ]);
    DB::table('branches')->insert([
        ['id' => $branchA, 'tenant_id' => $tenantA, 'organization_id' => $orgA, 'code' => 'HO', 'name' => 'A HO', 'is_head_office' => true, 'created_at' => $now, 'updated_at' => $now],
        ['id' => $branchB, 'tenant_id' => $tenantB, 'organization_id' => $orgB, 'code' => 'HO', 'name' => 'B HO', 'is_head_office' => true, 'created_at' => $now, 'updated_at' => $now],
    ]);

    // Drop privileges inside this transaction to the actual restricted runtime role (`apnaexim_app`).
    DB::statement('SET LOCAL ROLE apnaexim_app');
    $currentUser = DB::selectOne('SELECT current_user AS usr');
    expect($currentUser->usr)->toBe('apnaexim_app');

    // 1. Missing tenant context must fail closed (0 rows visible).
    DB::statement("SELECT set_config('app.current_tenant_id', '', true)");
    expect(DB::table('organizations')->count())->toBe(0);
    expect(DB::table('branches')->count())->toBe(0);

    // 2. Tenant A sees only Tenant A rows.
    DB::statement("SELECT set_config('app.current_tenant_id', ?, true)", [$tenantA]);
    $visibleOrgs = DB::table('organizations')->pluck('id')->all();
    expect($visibleOrgs)->toBe([$orgA]);

    // 3. Tenant A cannot read, update, or delete Tenant B records by exact UUID.
    expect(DB::table('organizations')->where('id', $orgB)->first())->toBeNull();
    expect(DB::table('organizations')->where('id', $orgB)->update(['legal_name' => 'HACKED']))->toBe(0);
    expect(DB::table('branches')->where('id', $branchB)->delete())->toBe(0);

    // 4. Tenant A cannot INSERT a row claiming Tenant B's tenant_id (WITH CHECK violation).
    $withCheckBlocked = false;
    DB::statement('SAVEPOINT sp_with_check');
    try {
        DB::table('branches')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantB,
            'organization_id' => $orgB,
            'code' => 'EVIL',
            'name' => 'Cross Tenant Inject',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    } catch (QueryException) {
        $withCheckBlocked = true;
        DB::statement('ROLLBACK TO SAVEPOINT sp_with_check');
    }
    expect($withCheckBlocked)->toBeTrue();

    // 5. Resetting context prevents connection-reuse leakage.
    DB::statement("SELECT set_config('app.current_tenant_id', '', true)");
    expect(DB::table('organizations')->count())->toBe(0);

    // Restore owner role so RefreshDatabase can roll back cleanly.
    DB::statement('RESET ROLE');
});

it('blocks cross-tenant composite foreign key relationships at the database layer', function (): void {
    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();
    $orgB = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        ['id' => $tenantA, 'slug' => 'fk-a-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ['id' => $tenantB, 'slug' => 'fk-b-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
    ]);
    DB::table('organizations')->insert([
        'id' => $orgB, 'tenant_id' => $tenantB, 'legal_name' => 'Org B', 'country_code' => 'IN', 'default_currency' => 'INR', 'timezone' => 'Asia/Kolkata', 'created_at' => $now, 'updated_at' => $now,
    ]);

    $blocked = false;
    try {
        DB::table('branches')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantA,
            'organization_id' => $orgB, // Cross-tenant organization!
            'code' => 'BAD',
            'name' => 'Cross Tenant Branch',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    } catch (QueryException) {
        $blocked = true;
    }

    expect($blocked)->toBeTrue();
});

it('prevents apnaexim_app from updating or deleting audit_logs', function (): void {
    $auditId = (string) Str::uuid7();
    DB::table('audit_logs')->insert([
        'id' => $auditId,
        'action' => 'verify.immutability',
        'resource_type' => 'system',
        'occurred_at' => now('UTC'),
    ]);

    $appConn = runtimeAppConnection();

    $updateBlocked = false;
    try {
        $appConn->table('audit_logs')->where('id', $auditId)->update(['action' => 'tampered']);
    } catch (QueryException) {
        $updateBlocked = true;
    }

    $deleteBlocked = false;
    try {
        $appConn->table('audit_logs')->where('id', $auditId)->delete();
    } catch (QueryException) {
        $deleteBlocked = true;
    }

    expect($updateBlocked)->toBeTrue()
        ->and($deleteBlocked)->toBeTrue();
});

it('hydrates and clears TenantContext around queued TenantAwareJob execution', function (): void {
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');
    DB::table('tenants')->insert([
        'id' => $tenantId, 'slug' => 'job-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
    ]);

    $context = app(TenantContext::class);
    $middleware = new TenantAwareJob($tenantId);

    $seenInside = null;
    $middleware->handle(new stdClass, function () use ($context, &$seenInside): string {
        $seenInside = $context->tenantId();

        return 'ok';
    });

    expect($seenInside)->toBe($tenantId)
        ->and($context->isResolved())->toBeFalse();
});
