<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // === shipments table ===
        Schema::create('shipments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable(); // NULL = global/master data
            $table->uuid('export_order_id')->nullable();

            // Shipment identification
            $table->varchar('shipment_number', 64);
            $table->varchar('transport_mode', 24); // sea, air, road, rail, multimodal
            $table->varchar('pol_code', 48); // Port of Loading code
            $table->varchar('pod_code', 48); // Port of Discharge code
            $table->varchar('place_of_receipt', 120)->nullable();
            $table->varchar('final_destination', 200)->nullable();

            // Vessel / Air / Transit details
            $table->varchar('vessel_name', 120)->nullable();
            $table->varchar('voyage_number', 32)->nullable();
            $table->varchar('flight_number', 32)->nullable();
            $table->date('etd')->nullable(); // Estimated Time of Departure
            $table->date('eta')->nullable(); // Estimated Time of Arrival
            $table->date('actual_departure')->nullable();
            $table->date('actual_arrival')->nullable();

            // Booking references
            $table->varchar('booking_ref', 64)->nullable();
            $table->varchar('bl_awb_ref', 64)->nullable(); // Bill of Lading / Air Waybill reference

            // Status
            $table->varchar('status', 32)->default('pending'); // pending, confirmed, in_transit, cleared, delivered, closed

            // Timestamps
            $table->timestampsTz();

            $table->index(['tenant_id', 'status'], 'idx_shipments_tenant_status');
            $table->index(['tenant_id', 'export_order_id'], 'idx_shipments_export_order');
        });

        // === shipment_items table ===
        Schema::create('shipment_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->uuid('shipment_id')->nullable();

            // Product and quantity
            $table->uuid('product_id')->nullable();
            $table->varchar('product_sku', 64)->nullable();
            $table->varchar('product_name', 200)->nullable();

            // Quantity and weight
            $table->numeric('quantity', 18, 4)->default(0);
            $table->numeric('unit_weight_kg', 18, 4)->default(0); // per unit
            $table->numeric('total_weight_kg', 18, 4)->default(0);
            $table->numeric('unit_volume_cbm', 18, 4)->default(0); // per unit
            $table->numeric('total_volume_cbm', 18, 4)->default(0);

            // Package details
            $table->varchar('package_type', 32)->nullable();
            $table->numeric('units_per_package', 18, 4)->nullable();
            $table->numeric('number_of_packages', 18, 4)->default(0);

            // Incoterm-specific
            $table->varchar('incoterm_code', 16)->nullable();

            $table->timestampsTz();

            $table->index(['tenant_id', 'shipment_id'], 'idx_shipment_items_tenant_shipment');
            $table->index(['tenant_id', 'product_id'], 'idx_shipment_items_tenant_product');
        });

        // === shipment_milestones table ===
        Schema::create('shipment_milestones', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->uuid('shipment_id')->nullable();

            // Milestone definition
            $table->varchar('milestone', 48); // order_confirmed, production_scheduled, goods_ready,
            // quality_inspected, packing_completed, freight_booked, container_allocated,
            // cargo_dispatched, customs_cleared, cargo_loaded, shipment_departed,
            // shipment_arrived, delivery_closed

            // Milestone metadata
            $table->text('notes')->nullable();
            $table->uuid('author_user_id')->nullable();
            $table->varchar('reason_override', 255)->nullable(); // for authorized exceptions

            // Timing
            $table->date('milestone_date')->nullable();
            $table->timestampsTz();

            // Valid workflow transitions enforcement will be in service layer
            $table->index(['tenant_id', 'shipment_id'], 'idx_milestones_tenant_shipment');
            $table->index(['tenant_id', 'milestone'], 'idx_milestones_tenant_milestone');
        });

        // === containers table ===
        Schema::create('containers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->uuid('shipment_id')->nullable();

            // ISO 6346 container identification
            $table->varchar('container_number', 24); // e.g., MSKU1234567
            $table->varchar('seal_number', 32)->nullable();
            $table->varchar('container_type', 16); // e.g., FE, HC, OT, RF
            $table->varchar('container_size', 8); // e.g., 20, 40, 40HQ

            // Weight specifications (brick/math precise)
            $table->numeric('tare_weight_kg', 18, 4)->default(0); // empty container weight
            $table->numeric('max_gross_weight_kg', 18, 4)->default(0); // max payload + tare
            $table->numeric('max_payload_kg', 18, 4)->default(0); // max cargo weight

            // Cargo specifications
            $table->numeric('verified_gross_mass_kg', 18, 4)->nullable(); // VGM per SOLAS
            $table->numeric('cargo_weight_kg', 18, 4)->default(0);
            $table->numeric('cbm', 18, 4)->default(0); // calculated CBM

            // Loading details
            $table->varchar('stuffing_location', 200)->nullable();
            $table->date('stuffing_date')->nullable();
            $table->text('loading_photographs')->nullable(); // comma-separated URLs or local paths
            $table->text('loading_checklist')->nullable(); // JSON or text checklist

            // Movement tracking
            $table->text('container movement history')->nullable(); // JSON array of events

            // Allocation status
            $table->boolean('is_allocated')->default(false);
            $table->boolean('is_stuffed')->default(false);
            $table->timestampsTz();

            $table->index(['tenant_id', 'shipment_id'], 'idx_containers_tenant_shipment');
            $table->index(['tenant_id', 'container_number'], 'idx_containers_number');
        });

        // === container_load_plans table ===
        Schema::create('container_load_plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->uuid('container_id')->nullable();

            // Product allocation within container
            $table->uuid('product_id')->nullable();
            $table->numeric('quantity_in_container', 18, 4)->default(0);
            $table->numeric('cbm_in_container', 18, 4)->default(0);
            $table->numeric('weight_kg_in_container', 18, 4)->default(0);

            // Position within container
            $table->varchar('position_row', 16)->nullable();
            $table->varchar('position_tier', 16)->nullable();
            $table->varchar('position_side', 16)->nullable();

            // Packing instructions
            $table->text('packing_instructions')->nullable();

            $table->timestampsTz();

            $table->index(['tenant_id', 'container_id'], 'idx_load_plan_tenant_container');
            $table->index(['tenant_id', 'product_id'], 'idx_load_plan_tenant_product');
        });

        // RLS policies
        if (Schema::connection()->getDriverName() === 'pgsql') {
            // Enable FORCE RLS on all new tables
            Schema::connection()->statement('ALTER TABLE shipments ENABLE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE shipments FORCE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE shipment_items ENABLE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE shipment_items FORCE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE shipment_milestones ENABLE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE shipment_milestones FORCE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE containers ENABLE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE containers FORCE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE container_load_plans ENABLE ROW LEVEL SECURITY');
            Schema::connection()->statement('ALTER TABLE container_load_plans FORCE ROW LEVEL SECURITY');

            // Dual-visibility policies: global reads when tenant_id IS NULL, tenant-scoped writes
            Schema::connection()->statement("CREATE POLICY dual_visibility_shipments ON shipments
                FOR SELECT USING (tenant_id IS NULL OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_write_shipments ON shipments
                FOR INSERT WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_update_shipments ON shipments
                FOR UPDATE USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");

            Schema::connection()->statement("CREATE POLICY dual_visibility_shipment_items ON shipment_items
                FOR SELECT USING (tenant_id IS NULL OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_write_shipment_items ON shipment_items
                FOR INSERT WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_update_shipment_items ON shipment_items
                FOR UPDATE USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");

            Schema::connection()->statement("CREATE POLICY dual_visibility_milestones ON shipment_milestones
                FOR SELECT USING (tenant_id IS NULL OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_write_milestones ON shipment_milestones
                FOR INSERT WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_update_milestones ON shipment_milestones
                FOR UPDATE USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");

            Schema::connection()->statement("CREATE POLICY dual_visibility_containers ON containers
                FOR SELECT USING (tenant_id IS NULL OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_write_containers ON containers
                FOR INSERT WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_update_containers ON containers
                FOR UPDATE USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");

            Schema::connection()->statement("CREATE POLICY dual_visibility_load_plans ON container_load_plans
                FOR SELECT USING (tenant_id IS NULL OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_write_load_plans ON container_load_plans
                FOR INSERT WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            Schema::connection()->statement("CREATE POLICY tenant_update_load_plans ON container_load_plans
                FOR UPDATE USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
        }
    }

    public function down(): void
    {
        if (Schema::connection()->getDriverName() === 'pgsql') {
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_update_load_plans ON container_load_plans');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_write_load_plans ON container_load_plans');
            Schema::connection()->statement('DROP POLICY IF EXISTS dual_visibility_load_plans ON container_load_plans');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_update_containers ON containers');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_write_containers ON containers');
            Schema::connection()->statement('DROP POLICY IF EXISTS dual_visibility_containers ON containers');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_update_milestones ON shipment_milestones');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_write_milestones ON shipment_milestones');
            Schema::connection()->statement('DROP POLICY IF EXISTS dual_visibility_milestones ON shipment_milestones');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_update_shipment_items ON shipment_items');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_write_shipment_items ON shipment_items');
            Schema::connection()->statement('DROP POLICY IF EXISTS dual_visibility_shipment_items ON shipment_items');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_update_shipments ON shipments');
            Schema::connection()->statement('DROP POLICY IF EXISTS tenant_write_shipments ON shipments');
            Schema::connection()->statement('DROP POLICY IF EXISTS dual_visibility_shipments ON shipments');
        }

        Schema::dropIfExists('container_load_plans');
        Schema::dropIfExists('containers');
        Schema::dropIfExists('shipment_milestones');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
