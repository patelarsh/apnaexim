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
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('code', 32);
            $table->string('name', 160);
            $table->string('city', 120)->nullable();
            $table->char('country_code', 2)->default('IN');
            $table->uuid('manager_user_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_wh_tenant_id');
            $table->unique(['tenant_id', 'code'], 'uq_wh_tenant_code');
        });

        Schema::create('warehouse_locations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('warehouse_id');
            $table->string('code', 48);
            $table->string('zone', 32)->nullable();
            $table->string('rack', 32)->nullable();
            $table->string('bin', 32)->nullable();
            $table->boolean('is_quarantine')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_whl_tenant_id');
            $table->unique(['tenant_id', 'warehouse_id', 'code'], 'uq_whl_code');
            $table->foreign(['tenant_id', 'warehouse_id'], 'fk_whl_wh')
                ->references(['tenant_id', 'id'])
                ->on('warehouses')
                ->cascadeOnDelete();
        });

        Schema::create('inventory_batches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->uuid('warehouse_id');
            $table->uuid('location_id')->nullable();
            $table->string('internal_batch_number', 64);
            $table->string('supplier_batch_number', 64)->nullable();
            $table->uuid('supplier_id')->nullable();
            $table->uuid('grn_id')->nullable();
            $table->uuid('parent_batch_id')->nullable();
            $table->string('country_of_origin', 80)->default('India');
            $table->date('manufacturing_date')->nullable();
            $table->date('processing_date')->nullable();
            $table->date('packing_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->date('best_before_date')->nullable();
            $table->string('quality_status', 32)->default('pending_inspection'); // pending_inspection, approved, conditional, held, quarantined, rejected
            $table->decimal('available_qty', 18, 4)->default('0.0000');
            $table->decimal('reserved_qty', 18, 4)->default('0.0000');
            $table->decimal('in_transit_qty', 18, 4)->default('0.0000');
            $table->decimal('damaged_qty', 18, 4)->default('0.0000');
            $table->decimal('quarantined_qty', 18, 4)->default('0.0000');
            $table->decimal('exported_qty', 18, 4)->default('0.0000');
            $table->decimal('unit_cost_base', 18, 4)->default('0.0000');
            $table->decimal('total_value_base', 18, 4)->default('0.0000');
            $table->string('valuation_method', 24)->default('weighted_average'); // weighted_average, fifo
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_batch_tenant_id');
            $table->unique(['tenant_id', 'internal_batch_number'], 'uq_batch_tenant_num');
            $table->foreign(['tenant_id', 'product_id'], 'fk_batch_product')
                ->references(['tenant_id', 'id'])
                ->on('products');
            $table->foreign(['tenant_id', 'warehouse_id'], 'fk_batch_wh')
                ->references(['tenant_id', 'id'])
                ->on('warehouses');
            $table->index(['tenant_id', 'expiry_date'], 'idx_batch_expiry');
            $table->index(['tenant_id', 'quality_status'], 'idx_batch_qc');
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('movement_number', 64);
            $table->string('movement_type', 32); // opening, receipt, issue, transfer_out, transfer_in, reservation, release, adjustment_in, adjustment_out, damaged, return
            $table->uuid('product_id');
            $table->uuid('batch_id');
            $table->uuid('warehouse_id');
            $table->uuid('location_id')->nullable();
            $table->uuid('to_warehouse_id')->nullable();
            $table->string('reference_type', 48)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->string('idempotency_key', 120)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_cost_base', 18, 4)->default('0.0000');
            $table->decimal('total_cost_base', 18, 4)->default('0.0000');
            $table->decimal('running_qty_after', 18, 4)->default('0.0000');
            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('created_at');

            $table->unique(['tenant_id', 'idempotency_key'], 'uq_sm_idempotency');
            $table->foreign(['tenant_id', 'batch_id'], 'fk_sm_batch')
                ->references(['tenant_id', 'id'])
                ->on('inventory_batches');
            $table->foreign(['tenant_id', 'warehouse_id'], 'fk_sm_wh')
                ->references(['tenant_id', 'id'])
                ->on('warehouses');
            $table->index(['tenant_id', 'product_id', 'created_at'], 'idx_sm_product_time');
        });

        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('export_order_id')->nullable();
            $table->uuid('shipment_id')->nullable();
            $table->uuid('batch_id');
            $table->uuid('product_id');
            $table->uuid('warehouse_id');
            $table->decimal('reserved_qty', 18, 4);
            $table->decimal('fulfilled_qty', 18, 4)->default('0.0000');
            $table->string('status', 24)->default('active'); // active, partial, fulfilled, released
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'batch_id'], 'fk_res_batch')
                ->references(['tenant_id', 'id'])
                ->on('inventory_batches');
            $table->index(['tenant_id', 'export_order_id'], 'idx_res_eo');
        });

        Schema::create('inventory_valuation_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->uuid('batch_id');
            $table->string('event_type', 48); // receipt, landed_cost_adjustment, issue_cogs, adjustment
            $table->string('reference_type', 48)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->decimal('qty_delta', 18, 4)->default('0.0000');
            $table->decimal('old_unit_cost', 18, 4)->default('0.0000');
            $table->decimal('new_unit_cost', 18, 4)->default('0.0000');
            $table->decimal('cogs_amount', 18, 4)->default('0.0000');
            $table->uuid('authorized_by')->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestampTz('created_at');

            $table->foreign(['tenant_id', 'batch_id'], 'fk_ivl_batch')
                ->references(['tenant_id', 'id'])
                ->on('inventory_batches');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'warehouses',
                'warehouse_locations',
                'inventory_batches',
                'stock_movements',
                'stock_reservations',
                'inventory_valuation_logs',
            ] as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                DB::statement("CREATE POLICY tenant_isolation_{$tbl} ON {$tbl}
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }

            // Database-level immutability for stock_movements (cannot be updated or deleted)
            DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_block_stock_movement_mutation()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    RAISE EXCEPTION 'Stock movement ledger records are immutable and cannot be modified or deleted (id: %).', OLD.id
        USING ERRCODE = '23514';
END;
$$;
SQL);
            DB::statement('CREATE TRIGGER trg_immutable_stock_movements BEFORE UPDATE OR DELETE ON stock_movements FOR EACH ROW EXECUTE FUNCTION public.fn_block_stock_movement_mutation()');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_immutable_stock_movements ON stock_movements');
            DB::statement('DROP FUNCTION IF EXISTS public.fn_block_stock_movement_mutation()');
            foreach ([
                'inventory_valuation_logs',
                'stock_reservations',
                'stock_movements',
                'inventory_batches',
                'warehouse_locations',
                'warehouses',
            ] as $tbl) {
                DB::statement("DROP POLICY IF EXISTS tenant_isolation_{$tbl} ON {$tbl}");
            }
        }

        Schema::dropIfExists('inventory_valuation_logs');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('warehouse_locations');
        Schema::dropIfExists('warehouses');
    }
};
