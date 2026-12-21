<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('sku', 64);
            $table->string('product_code', 64)->nullable();
            $table->string('name', 200);
            $table->string('category_code', 48)->nullable();
            $table->string('hs_code', 16)->nullable();
            $table->string('hsn_code', 16)->nullable();
            $table->text('description')->nullable();
            $table->char('origin_country_code', 2)->default('IN');
            $table->string('grade', 80)->nullable();
            $table->jsonb('specifications')->nullable(); // Flexible multi-industry attributes
            $table->decimal('purchase_price', 18, 4)->default('0.0000');
            $table->decimal('selling_price', 18, 4)->default('0.0000');
            $table->char('currency_code', 3)->default('USD');
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('moq', 18, 4)->nullable();
            $table->unsignedInteger('shelf_life_days')->nullable();
            $table->string('storage_instructions', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletesTz();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'sku'], 'uq_products_tenant_sku');
            $table->unique(['tenant_id', 'id'], 'uq_products_tenant_id');
            $table->index(['tenant_id', 'name'], 'idx_products_tenant_name');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        // Multiple packaging configurations per product (used directly by costing & container calcs).
        Schema::create('product_packagings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->string('label', 120); // e.g. "25 kg PP Woven Bag"
            $table->string('packaging_type_code', 40)->nullable();
            $table->decimal('units_per_pack', 18, 4)->default('1.0000');
            $table->decimal('net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('tare_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('gross_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('length_cm', 10, 2)->default('0.00');
            $table->decimal('width_cm', 10, 2)->default('0.00');
            $table->decimal('height_cm', 10, 2)->default('0.00');
            $table->decimal('cbm', 18, 6)->default('0.000000');
            $table->unsignedInteger('packs_per_pallet')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_prod_pack_tenant_id');
            $table->foreign(['tenant_id', 'product_id'])
                ->references(['tenant_id', 'id'])->on('products')->cascadeOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['products', 'product_packagings'] as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                DB::statement("CREATE POLICY tenant_isolation_{$tbl} ON {$tbl}
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_packagings');
        Schema::dropIfExists('products');
    }
};
