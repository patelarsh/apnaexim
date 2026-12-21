<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Shipments\Services\ShipmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function createShipmentTestTenantUser(string $slug): array
{
    $tenantId = (string) Str::uuid7();
    $now = now('UTC');

    DB::table('tenants')->insert([
        'id' => $tenantId,
        'slug' => $slug.'-'.Str::random(5),
        'status' => 'active',
        'data_region' => 'oci-in',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('organizations')->insert([
        'id' => (string) Str::uuid7(),
        'tenant_id' => $tenantId,
        'legal_name' => "Org {$slug} Exports Pvt Ltd",
        'default_currency' => 'USD',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $user = User::create([
        'name' => "User {$slug}",
        'email' => "{$slug}-".Str::random(5).'@example.test',
        'password' => 'StrongTrade#2026',
    ]);
    $user->forceFill(['email_verified_at' => $now])->save();

    $membershipId = (string) Str::uuid7();
    DB::table('memberships')->insert([
        'id' => $membershipId,
        'tenant_id' => $tenantId,
        'user_id' => $user->id,
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->value('id');
    if ($ownerRoleId !== null) {
        DB::table('membership_roles')->insert([
            'tenant_id' => $tenantId,
            'membership_id' => $membershipId,
            'role_id' => $ownerRoleId,
        ]);
    }

    return ['tenant_id' => $tenantId, 'user' => $user];
}

it('validates ISO 6346 container check digits accurately', function (): void {
    expect(ShipmentService::validateIso6346('CSQU3054383'))->toBeTrue()
        ->and(ShipmentService::validateIso6346('CSQU3054380'))->toBeFalse()
        ->and(ShipmentService::validateIso6346('INVALID1234'))->toBeFalse();
});

it('executes Phase 3.1-3.4 shipment, container, VGM, freight, and shipping document workflows with strict tenant isolation', function (): void {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    Storage::fake('private');

    $a = createShipmentTestTenantUser('alpha-ship');
    $b = createShipmentTestTenantUser('beta-ship');

    /** @var User $userA */
    $userA = $a['user'];
    /** @var User $userB */
    $userB = $b['user'];

    // 1. Create shipment as Tenant A
    $resp = $this->actingAs($userA)->post('/shipments', [
        'transport_mode' => 'sea',
        'pol_code' => 'INMUN',
        'pod_code' => 'AEJEA',
        'vessel_name' => 'MSC ANNA',
        'voyage_number' => '412W',
        'booking_ref' => 'BKG-2026-001',
    ]);
    $resp->assertRedirect();

    $shipmentId = (string) DB::table('shipments')->where('tenant_id', $a['tenant_id'])->value('id');
    expect($shipmentId)->not->toBeEmpty();

    // Checklist auto-initialized for sea mode
    $checklistCount = DB::table('shipment_document_checklists')
        ->where('tenant_id', $a['tenant_id'])
        ->where('shipment_id', $shipmentId)
        ->count();
    expect($checklistCount)->toBeGreaterThanOrEqual(10);

    // 2. Out-of-sequence milestone without reason fails; with reason succeeds
    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/milestone", ['milestone' => 'freight_booked'])
        ->assertSessionHasErrors('milestone');

    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/milestone", [
            'milestone' => 'freight_booked',
            'reason_override' => 'Confirmed direct carrier allocation',
        ])
        ->assertSessionHasNoErrors();

    // 3. Container allocation enforces ISO 6346 & payload limit
    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/allocate-container", [
            'container_number' => 'CSQU3054380',
            'container_type' => 'GP',
            'container_size' => '20',
            'tare_weight_kg' => 2200,
            'max_gross_weight_kg' => 30480,
            'max_payload_kg' => 28280,
            'cargo_weight_kg' => 18000,
            'cbm' => 24,
        ])
        ->assertSessionHasErrors('container_number');

    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/allocate-container", [
            'container_number' => 'CSQU3054383',
            'seal_number' => 'SL-99881',
            'container_type' => 'GP',
            'container_size' => '20',
            'tare_weight_kg' => 2200,
            'max_gross_weight_kg' => 30480,
            'max_payload_kg' => 28280,
            'cargo_weight_kg' => 18000,
            'cbm' => 24,
        ])
        ->assertSessionHasNoErrors();

    $containerId = (string) DB::table('containers')->where('tenant_id', $a['tenant_id'])->value('id');
    expect($containerId)->not->toBeEmpty();

    // 4. Record SOLAS VGM
    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/record-vgm", [
            'container_id' => $containerId,
            'vgm_method' => 'weighed',
            'vgm_weight_kg' => 20200,
            'recorded_by' => 'Mundra Weighbridge #4',
            'recorded_on' => '2026-12-21',
        ])
        ->assertSessionHasNoErrors();

    // 5. Log Freight Expense
    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/expenses", [
            'expense_type' => 'ocean_freight',
            'estimated_amount' => 1450.00,
            'expense_amount' => 1480.00,
            'expense_currency' => 'USD',
            'allocation_method' => 'shipment',
        ])
        ->assertSessionHasNoErrors();

    // 6. Generate shipping document PDF & link to checklist
    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/documents/generate", ['template_code' => 'shipping_instructions'])
        ->assertSessionHasNoErrors();

    $siItem = DB::table('shipment_document_checklists')
        ->where('tenant_id', $a['tenant_id'])
        ->where('shipment_id', $shipmentId)
        ->where('document_code', 'shipping_instructions')
        ->first();
    expect($siItem)->not->toBeNull()
        ->and($siItem->status)->toBe('draft_prepared')
        ->and($siItem->document_record_id)->not->toBeNull();

    // 7. Update checklist item & attach private file
    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/checklist/{$siItem->id}", [
            'status' => 'verified',
            'reference_number' => 'SI-2026-001',
            'issuer_name' => 'Exporter Operations',
            'issued_date' => '2026-12-21',
            'expiry_date' => '2027-01-21',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($userA)
        ->post("/shipments/{$shipmentId}/checklist/{$siItem->id}/attach", [
            'file' => UploadedFile::fake()->create('signed-si.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($userA)
        ->get("/shipments/{$shipmentId}/checklist/{$siItem->id}/download")
        ->assertOk();

    // 8. Cross-tenant isolation: Tenant B cannot view shipment or download Tenant A attachment
    $this->actingAs($userB)->get("/shipments/{$shipmentId}")->assertNotFound();
    $this->actingAs($userB)->get("/shipments/{$shipmentId}/checklist/{$siItem->id}/download")->assertNotFound();
});
