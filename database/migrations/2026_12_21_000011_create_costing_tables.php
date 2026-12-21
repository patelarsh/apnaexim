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
        Schema::create('costing_sheets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('costing_number', 64);
            $table->unsignedInteger('revision')->default(1);
            $table->uuid('buyer_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->string('title', 200);
            $table->string('incoterm_code', 10);
            $table->string('named_place', 120)->nullable();
            $table->string('transport_mode', 24)->default('SEA');
            $table->char('base_currency', 3)->default('INR');
            $table->char('quote_currency', 3)->default('USD');
            $table->decimal('fx_rate_snapshot', 18, 6)->default('1.000000');
            $table->decimal('fx_buffer_percent', 8, 4)->default('0.0000');
            $table->decimal('quantity_kg', 18, 4)->default('1000.0000');
            $table->decimal('units_count', 18, 4)->default('1.0000');
            $table->decimal('cartons_count', 18, 4)->default('1.0000');
            $table->decimal('contingency_percent', 8, 4)->default('0.0000');
            $table->decimal('margin_percent', 8, 4)->default('0.0000');
            $table->string('pricing_mode', 16)->default('margin'); // margin | markup
            $table->decimal('total_seller_cost_base', 18, 4)->default('0.0000');
            $table->decimal('selling_price_base', 18, 4)->default('0.0000');
            $table->decimal('selling_price_quote', 18, 4)->default('0.0000');
            $table->jsonb('breakdown_snapshot')->nullable();
            $table->string('status', 24)->default('draft'); // draft, pending_approval, approved, rejected
            $table->uuid('created_by_user_id')->nullable();
            $table->uuid('approved_by_user_id')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_costing_tenant_id');
            $table->unique(['tenant_id', 'costing_number', 'revision'], 'uq_costing_num_rev');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('costing_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('costing_sheet_id');
            $table->string('cost_bucket', 40);
            $table->string('label', 160);
            $table->string('responsibility', 12)->default('seller'); // seller | buyer
            $table->boolean('is_fixed')->default(false);
            $table->decimal('amount_base', 18, 4)->default('0.0000');
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'costing_sheet_id'])
                ->references(['tenant_id', 'id'])->on('costing_sheets')->cascadeOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['costing_sheets', 'costing_items'] as $tbl) {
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
        Schema::dropIfExists('costing_items');
        Schema::dropIfExists('costing_sheets');
    }
};
