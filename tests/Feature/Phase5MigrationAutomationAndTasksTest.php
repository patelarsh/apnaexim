<?php

declare(strict_types=1);

use App\Modules\Automation\Services\MigrationAutomationTaskService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('bulk import rejects spreadsheet formula prefixes and requires approval for opening balances', function (): void {
    $tenantId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'mig-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'Mig User', 'email' => 'mig@example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()]);
    app(TenantContext::class)->set($tenantId);

    $service = app(MigrationAutomationTaskService::class);
    $res = $service->processBulkImport(
        tenantId: $tenantId,
        entityType: 'opening_ar',
        fileName: 'opening-ar.csv',
        rows: [
            ['partner' => 'Al Noor Foods', 'amount' => '1500.00'],
            ['partner' => '=cmd|calc', 'amount' => '100.00'],
        ],
        dryRun: false,
        userId: $userId,
    );

    expect($res['valid_rows'])->toBe(1);
    expect($res['error_rows'])->toBe(1);
    expect($res['status'])->toBe('pending_approval');
});

test('automation engine prevents duplicate execution and loops and creates tasks safely', function (): void {
    $tenantId = (string) Str::uuid7();
    $userId = (string) Str::uuid7();
    $ruleId = (string) Str::uuid7();
    DB::table('tenants')->insert(['id' => $tenantId, 'slug' => 'auto-org', 'status' => 'active', 'data_region' => 'ap-south-1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('users')->insert(['id' => $userId, 'name' => 'Auto User', 'email' => 'auto@example.test', 'password' => bcrypt('Secret!123'), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('automation_rules')->insert([
        'id' => $ruleId,
        'tenant_id' => $tenantId,
        'name' => 'Follow up overdue invoice',
        'trigger_event' => 'invoice.overdue',
        'action_type' => 'create_task',
        'is_enabled' => true,
        'max_executions_per_hour' => 5,
        'created_by' => $userId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    app(TenantContext::class)->set($tenantId);

    $service = app(MigrationAutomationTaskService::class);
    $service->evaluateAndRunRule($tenantId, $ruleId, 'evt-1001', dryRun: false, actorUserId: $userId);

    expect(DB::table('operational_tasks')->where('tenant_id', $tenantId)->count())->toBe(1);
    expect(fn () => $service->evaluateAndRunRule($tenantId, $ruleId, 'evt-1001', dryRun: false, actorUserId: $userId))
        ->toThrow(DomainException::class);
});
