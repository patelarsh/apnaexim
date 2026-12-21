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
        Schema::create('shipments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('export_order_id')->nullable();

            // Shipment identification
            $table->string('shipment_number', 64);
            $table->string('transport_mode', 24); // sea, air, road, rail, multimodal
            $table->string('pol_code', 48);
            $table->string('pod_code', 48);
            $table->string('place_of_receipt', 120)->nullable();
            $table->string('final_destination', 200)->nullable();

            // Vessel / Air / Transit details
            $table->string('vessel_name', 120)->nullable();
            $table->string('voyage_number', 32)->nullable();
            $table->string('flight_number', 32)->nullable();
            $table->date('etd')->nullable();
            $table->date('eta')->nullable();
            $table->date('actual_departure')->nullable();
            $table->date('actual_arrival')->nullable();

            // Booking references
            $table->string('booking_ref', 64)->nullable();
            $table->string('bl_awb_ref', 64)->nullable();

            // Status
            $table->string('status', 32)->default('pending');

            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_shipments_tenant_id');
            $table->unique(['tenant_id', 'shipment_number'], 'uq_shipments_tenant_number');
            $table->index(['tenant_id', 'status'], 'idx_shipments_tenant_status');
            $table->index(['tenant_id', 'export_order_id'], 'idx_shipments_export_order');
        });

        Schema::create('shipment_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');

            $table->uuid('product_id')->nullable();
            $table->string('product_sku', 64)->nullable();
            $table->string('product_name', 200)->nullable();

            $table->decimal('quantity', 18, 4)->default('0.0000');
            $table->decimal('unit_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('total_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('unit_volume_cbm', 18, 4)->default('0.0000');
            $table->decimal('total_volume_cbm', 18, 4)->default('0.0000');

            $table->string('package_type', 32)->nullable();
            $table->decimal('units_per_package', 18, 4)->nullable();
            $table->decimal('number_of_packages', 18, 4)->default('0.0000');

            $table->string('incoterm_code', 16)->nullable();
            $table->integer('sort_order')->default(0);

            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_shipment_items_tenant_id');
            $table->foreign(['tenant_id', 'shipment_id'], 'fk_shipment_items_shipment')
                ->references(['tenant_id', 'id'])
                ->on('shipments')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'shipment_id'], 'idx_shipment_items_tenant_shipment');
            $table->index(['tenant_id', 'product_id'], 'idx_shipment_items_tenant_product');
        });

        Schema::create('shipment_milestones', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');

            $table->string('milestone', 48);
            $table->text('notes')->nullable();
            $table->uuid('author_user_id')->nullable();
            $table->string('reason_override', 255)->nullable();
            $table->date('milestone_date')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'shipment_id'], 'fk_shipment_milestones_shipment')
                ->references(['tenant_id', 'id'])
                ->on('shipments')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'shipment_id'], 'idx_milestones_tenant_shipment');
            $table->index(['tenant_id', 'milestone'], 'idx_milestones_tenant_milestone');
        });

        Schema::create('containers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');

            $table->string('container_number', 24);
            $table->string('seal_number', 32)->nullable();
            $table->string('container_type', 16);
            $table->string('container_size', 8);

            $table->decimal('tare_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('max_gross_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('max_payload_kg', 18, 4)->default('0.0000');

            $table->decimal('verified_gross_mass_kg', 18, 4)->nullable();
            $table->decimal('cargo_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('cbm', 18, 4)->default('0.0000');

            $table->string('stuffing_location', 200)->nullable();
            $table->date('stuffing_date')->nullable();
            $table->text('loading_photographs')->nullable();
            $table->text('loading_checklist')->nullable();
            $table->text('container_movement_history')->nullable();

            $table->boolean('is_allocated')->default(false);
            $table->boolean('is_stuffed')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_containers_tenant_id');
            $table->foreign(['tenant_id', 'shipment_id'], 'fk_containers_shipment')
                ->references(['tenant_id', 'id'])
                ->on('shipments')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'shipment_id'], 'idx_containers_tenant_shipment');
            $table->index(['tenant_id', 'container_number'], 'idx_containers_number');
        });

        Schema::create('container_load_plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('container_id');

            $table->uuid('product_id')->nullable();
            $table->decimal('quantity_in_container', 18, 4)->default('0.0000');
            $table->decimal('cbm_in_container', 18, 4)->default('0.0000');
            $table->decimal('weight_kg_in_container', 18, 4)->default('0.0000');

            $table->string('position_row', 16)->nullable();
            $table->string('position_tier', 16)->nullable();
            $table->string('position_side', 16)->nullable();
            $table->text('packing_instructions')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'container_id'], 'fk_load_plans_container')
                ->references(['tenant_id', 'id'])
                ->on('containers')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'container_id'], 'idx_load_plan_tenant_container');
            $table->index(['tenant_id', 'product_id'], 'idx_load_plan_tenant_product');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            $rlsTables = [
                'shipments',
                'shipment_items',
                'shipment_milestones',
                'containers',
                'container_load_plans',
            ];

            foreach ($rlsTables as $tbl) {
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
        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'container_load_plans',
                'containers',
                'shipment_milestones',
                'shipment_items',
                'shipments',
            ] as $tbl) {
                DB::statement("DROP POLICY IF EXISTS tenant_isolation_{$tbl} ON {$tbl}");
            }
        }

        Schema::dropIfExists('container_load_plans');
        Schema::dropIfExists('containers');
        Schema::dropIfExists('shipment_milestones');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
