<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('seeds verified foundational global master data with zero fabricated FX rates', function (): void {
    expect(DB::table('countries')->count())->toBeGreaterThanOrEqual(20)
        ->and(DB::table('currencies')->count())->toBeGreaterThanOrEqual(8)
        ->and(DB::table('locations')->whereNull('tenant_id')->count())->toBeGreaterThanOrEqual(15)
        ->and(DB::table('master_records')->where('record_type', 'incoterm')->count())->toBe(11)
        ->and(DB::table('master_records')->where('record_type', 'container_type')->count())->toBe(4)
        ->and(DB::table('exchange_rates')->count())->toBe(0); // Never fabricate live FX rates.
});

it('enforces dual-visibility RLS on master tables under apnaexim_app', function (): void {
    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        ['id' => $tenantA, 'slug' => 'm-a-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ['id' => $tenantB, 'slug' => 'm-b-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::table('hs_codes')->insert([
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantA, 'scheme' => 'ITC-HS', 'code' => '090931', 'description' => 'Cumin seed A', 'source_reference' => 'test', 'created_at' => $now, 'updated_at' => $now],
        ['id' => (string) Str::uuid7(), 'tenant_id' => $tenantB, 'scheme' => 'ITC-HS', 'code' => '091030', 'description' => 'Turmeric B', 'source_reference' => 'test', 'created_at' => $now, 'updated_at' => $now],
    ]);

    DB::statement('SET LOCAL ROLE apnaexim_app');
    DB::statement("SELECT set_config('app.current_tenant_id', ?, true)", [$tenantA]);

    // Can read global Incoterms (11) + own HS code, NOT Tenant B's HS code.
    expect(DB::table('master_records')->where('record_type', 'incoterm')->count())->toBe(11);
    expect(DB::table('hs_codes')->pluck('code')->all())->toBe(['090931']);

    // Cannot insert global record (tenant_id IS NULL) as runtime app role.
    $globalInsertBlocked = false;
    DB::statement('SAVEPOINT sp_global_insert');
    try {
        DB::table('hs_codes')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => null,
            'scheme' => 'HS',
            'code' => '999999',
            'description' => 'Poison global',
            'source_reference' => 'evil',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    } catch (QueryException) {
        $globalInsertBlocked = true;
        DB::statement('ROLLBACK TO SAVEPOINT sp_global_insert');
    }
    expect($globalInsertBlocked)->toBeTrue();

    DB::statement('RESET ROLE');
});
