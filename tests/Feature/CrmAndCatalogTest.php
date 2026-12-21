<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('creates multi-role partners, masks bank details, and isolates across tenants', function (): void {
    Mail::fake();

    $this->post('/register', [
        'name' => 'Tenant A',
        'company_name' => 'Alpha Exports',
        'email' => 'a-crm@example.com',
        'password' => 'StrongTrade#2026',
        'password_confirmation' => 'StrongTrade#2026',
    ])->assertRedirect('/onboarding');

    $this->post('/partners', [
        'company_name' => 'Gulf Foods LLC',
        'country_code' => 'AE',
        'preferred_currency' => 'USD',
        'lead_status' => 'active',
        'roles' => ['buyer', 'consignee'],
        'bank_details' => 'IBAN-AE0012345678909876',
    ])->assertRedirect();

    $partner = DB::table('business_partners')->first();
    expect($partner)->not->toBeNull()
        ->and($partner->bank_last4)->toBe('9876')
        ->and($partner->bank_details_encrypted)->not->toContain('IBAN-AE0012345678909876')
        ->and(DB::table('partner_roles')->where('partner_id', $partner->id)->count())->toBe(2);

    // Tenant B must receive 404 when attempting to read Tenant A's partner.
    $tenantB = (string) Str::uuid7();
    $userB = User::create(['name' => 'Tenant B', 'email' => 'b-crm@example.com', 'password' => 'StrongTrade#2026']);
    $now = now('UTC');
    DB::table('tenants')->insert(['id' => $tenantB, 'slug' => 'tb-'.Str::random(6), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
    $memB = (string) Str::uuid7();
    DB::table('memberships')->insert(['id' => $memB, 'tenant_id' => $tenantB, 'user_id' => $userB->id, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
    $ownerRoleId = DB::table('roles')->whereNull('tenant_id')->where('slug', 'owner')->value('id');
    DB::table('membership_roles')->insert(['tenant_id' => $tenantB, 'membership_id' => $memB, 'role_id' => $ownerRoleId]);

    $this->actingAs($userB)->get("/partners/{$partner->id}")->assertNotFound();
});

it('computes exact decimal gross weight and CBM for product packaging', function (): void {
    Mail::fake();

    $this->post('/register', [
        'name' => 'Catalog User',
        'company_name' => 'Spice House',
        'email' => 'cat@example.com',
        'password' => 'StrongTrade#2026',
        'password_confirmation' => 'StrongTrade#2026',
    ])->assertRedirect('/onboarding');

    $this->post('/products', [
        'sku' => 'CMN-99',
        'name' => 'Cumin Seeds 99% Singapore Quality',
        'origin_country_code' => 'IN',
        'hs_code' => '090931',
        'purchase_price' => '210.5000',
        'selling_price' => '3.2500',
        'currency_code' => 'USD',
        'uom_code' => 'KG',
    ])->assertRedirect();

    $product = DB::table('products')->where('sku', 'CMN-99')->first();
    $this->post("/products/{$product->id}/packagings", [
        'label' => '25 kg PP Bag',
        'units_per_pack' => '1',
        'net_weight_kg' => '25',
        'tare_weight_kg' => '0.25',
        'length_cm' => '60',
        'width_cm' => '40',
        'height_cm' => '18',
    ])->assertSessionHas('success');

    $pk = DB::table('product_packagings')->where('product_id', $product->id)->first();
    expect($pk->gross_weight_kg)->toBe('25.2500')
        ->and($pk->cbm)->toBe('0.043200'); // 60*40*18 / 1,000,000 = 0.043200 exact
});
