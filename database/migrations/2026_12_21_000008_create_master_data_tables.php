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
        Schema::create('countries', function (Blueprint $table): void {
            $table->char('code', 2)->primary();
            $table->char('iso3', 3)->nullable();
            $table->string('name', 120);
            $table->string('phone_code', 16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('source_reference', 160)->nullable();
            $table->string('dataset_version', 40)->default('2026.1');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestampsTz();
        });

        Schema::create('regions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->char('country_code', 2);
            $table->string('code', 20);
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['country_code', 'code'], 'uq_regions_country_code');
            $table->foreign('country_code')->references('code')->on('countries')->cascadeOnDelete();
        });

        Schema::create('currencies', function (Blueprint $table): void {
            $table->char('code', 3)->primary();
            $table->string('name', 100);
            $table->string('symbol', 12);
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->boolean('is_active')->default(true);
            $table->string('source_reference', 160)->nullable();
            $table->timestampsTz();
        });

        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable(); // null = platform reference (if loaded), uuid = tenant entry
            $table->char('base_currency', 3);
            $table->char('quote_currency', 3);
            $table->decimal('rate', 18, 6);
            $table->date('effective_date');
            $table->string('source_reference', 160)->default('manual_entry');
            $table->boolean('is_verified')->default(false);
            $table->timestampsTz();

            $table->index(['tenant_id', 'base_currency', 'quote_currency', 'effective_date'], 'idx_fx_lookup');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('base_currency')->references('code')->on('currencies');
            $table->foreign('quote_currency')->references('code')->on('currencies');
        });

        Schema::create('locations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->string('location_type', 24); // seaport | airport | icd
            $table->char('country_code', 2);
            $table->string('un_locode', 12)->nullable();
            $table->string('code', 24);
            $table->string('name', 160);
            $table->boolean('is_active')->default(true);
            $table->string('source_reference', 160)->nullable();
            $table->string('dataset_version', 40)->default('2026.1');
            $table->timestampsTz();

            $table->index(['location_type', 'country_code'], 'idx_locations_type_country');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('country_code')->references('code')->on('countries');
        });

        Schema::create('hs_codes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->string('scheme', 16); // HS | ITC-HS | HSN
            $table->string('code', 16);
            $table->string('chapter', 4)->nullable();
            $table->text('description');
            $table->boolean('is_active')->default(true);
            $table->string('source_reference', 160)->nullable();
            $table->string('dataset_version', 40)->default('2026.1');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestampsTz();

            $table->index(['scheme', 'code'], 'idx_hs_scheme_code');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('uoms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->string('code', 16);
            $table->string('name', 80);
            $table->string('category', 24); // mass | volume | count | length | area
            $table->string('base_uom_code', 16)->nullable();
            $table->decimal('conversion_factor', 18, 6)->default('1.000000');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['code', 'category'], 'idx_uoms_code_cat');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        // Unified typed registry for packaging, containers, incoterms, payment terms, shipment modes,
        // document types, tax/charge/expense/product categories, and industry classifications.
        Schema::create('master_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->string('record_type', 40);
            $table->string('code', 48);
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->jsonb('attributes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('source_reference', 160)->nullable();
            $table->string('dataset_version', 40)->default('2026.1');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestampsTz();

            $table->index(['record_type', 'code'], 'idx_master_type_code');
            $table->index(['tenant_id', 'record_type', 'is_active'], 'idx_master_tenant_type');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['exchange_rates', 'locations', 'hs_codes', 'uoms', 'master_records'] as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                // Dual-visibility: read global (tenant_id IS NULL) + own tenant; write strictly own tenant.
                DB::statement("CREATE POLICY master_read_{$tbl} ON {$tbl} FOR SELECT
                    USING (tenant_id IS NULL OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
                DB::statement("CREATE POLICY master_insert_{$tbl} ON {$tbl} FOR INSERT
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
                DB::statement("CREATE POLICY master_update_{$tbl} ON {$tbl} FOR UPDATE
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
                DB::statement("CREATE POLICY master_delete_{$tbl} ON {$tbl} FOR DELETE
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_records');
        Schema::dropIfExists('uoms');
        Schema::dropIfExists('hs_codes');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('currencies');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('countries');
    }
};
