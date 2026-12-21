<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('neutralizes spreadsheet formula injection in CSV exports and isolates reporting center across tenants', function (): void {
    $tenantA = (string) Str::uuid7();
    $tenantB = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        ['id' => $tenantA, 'slug' => 'rep-a-'.Str::random(5), 'status' => 'active', 'data_region' => 'oci-in', 'created_at' => $now, 'updated_at' => $now],
        ['id' => $tenantB, 'slug' => 'rep-b-'.Str::random(5), 'status' => 'active', 'data_region' => 'oci-in', 'created_at' => $now, 'updated_at' => $now],
    ]);

    $userA = User::create(['name' => 'Rep A', 'email' => 'repa-'.Str::random(4).'@example.test', 'password' => 'StrongTrade#2026']);
    $userB = User::create(['name' => 'Rep B', 'email' => 'repb-'.Str::random(4).'@example.test', 'password' => 'StrongTrade#2026']);
    foreach ([[$userA, $tenantA], [$userB, $tenantB]] as [$u, $t]) {
        $u->forceFill(['email_verified_at' => $now])->save();
        DB::table('memberships')->insert(['id' => (string) Str::uuid7(), 'tenant_id' => $t, 'user_id' => $u->id, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
    }

    // Inject formula payload into registration number
    DB::table('compliance_registrations')->insert([
        'id' => (string) Str::uuid7(),
        'tenant_id' => $tenantA,
        'registration_type' => 'IEC',
        'registration_number' => '=CMD|calc!A0',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $csvResp = $this->actingAs($userA)->get('/reports/center/export?report=compliance_status');
    $csvResp->assertOk();
    expect($csvResp->getContent())->toContain('"\'=CMD|calc!A0"');

    // Tenant B export must NOT contain Tenant A's record
    $csvB = $this->actingAs($userB)->get('/reports/center/export?report=compliance_status');
    $csvB->assertOk();
    expect($csvB->getContent())->not->toContain('=CMD|calc!A0');
});
