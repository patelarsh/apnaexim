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
        Schema::create('container_vgm_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('container_id');
            $table->string('vgm_method', 24)->default('weighed'); // weighed, summed
            $table->decimal('vgm_weight_kg', 18, 4);
            $table->string('recorded_by', 160);
            $table->date('recorded_on');
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'container_id'], 'fk_vgm_container')
                ->references(['tenant_id', 'id'])
                ->on('containers')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'container_id'], 'idx_vgm_tenant_container');
        });

        Schema::create('container_detention_demurrage', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('container_id');
            $table->date('arrival_date');
            $table->date('gate_out_date')->nullable();
            $table->date('free_time_expiry_date');
            $table->date('charge_start_date')->nullable();
            $table->decimal('free_days_allotted', 18, 4)->default('0.0000');
            $table->decimal('chargeable_days', 18, 4)->default('0.0000');
            $table->decimal('daily_rate', 18, 4)->default('0.0000');
            $table->decimal('total_charges', 18, 4)->default('0.0000');
            $table->char('currency_code', 3)->default('USD');
            $table->string('payment_status', 24)->default('unpaid'); // unpaid, partial, paid
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'container_id'], 'fk_dd_container')
                ->references(['tenant_id', 'id'])
                ->on('containers')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'container_id'], 'idx_dd_tenant_container');
        });

        Schema::create('freight_quotes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');
            $table->uuid('carrier_id')->nullable();
            $table->string('carrier_name', 160);
            $table->string('transport_mode', 24);
            $table->decimal('quoted_freight_rate', 18, 4);
            $table->char('quoted_currency', 3)->default('USD');
            $table->date('valid_until')->nullable();
            $table->string('quotation_type', 24)->default('fcl'); // fcl, lcl, air, road, rail
            $table->boolean('is_selected')->default(false);
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'shipment_id'], 'fk_fq_shipment')
                ->references(['tenant_id', 'id'])
                ->on('shipments')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'shipment_id'], 'idx_fq_tenant_shipment');
        });

        Schema::create('freight_contracts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('carrier_id')->nullable();
            $table->string('carrier_name', 160);
            $table->string('contract_number', 64);
            $table->string('contract_type', 32)->default('master_contract'); // master_contract, trip_contract, ad_hoc
            $table->decimal('negotiated_rate', 18, 4);
            $table->char('negotiated_currency', 3)->default('USD');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->text('terms_conditions')->nullable();
            $table->string('status', 24)->default('active'); // active, expired, terminated
            $table->timestampsTz();

            $table->unique(['tenant_id', 'contract_number'], 'uq_fc_tenant_number');
            $table->index(['tenant_id', 'status'], 'idx_fc_tenant_status');
        });

        Schema::create('freight_expenses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');
            $table->uuid('container_id')->nullable();
            $table->string('expense_type', 48);
            $table->decimal('estimated_amount', 18, 4)->default('0.0000');
            $table->decimal('expense_amount', 18, 4)->default('0.0000');
            $table->char('expense_currency', 3)->default('USD');
            $table->string('allocation_method', 24)->default('shipment'); // shipment, container, weight, volume, value
            $table->uuid('reference_id')->nullable();
            $table->string('reference_type', 48)->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'shipment_id'], 'fk_fe_shipment')
                ->references(['tenant_id', 'id'])
                ->on('shipments')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'shipment_id'], 'idx_fe_tenant_shipment');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'container_vgm_records',
                'container_detention_demurrage',
                'freight_quotes',
                'freight_contracts',
                'freight_expenses',
            ] as $tbl) {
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
                'freight_expenses',
                'freight_contracts',
                'freight_quotes',
                'container_detention_demurrage',
                'container_vgm_records',
            ] as $tbl) {
                DB::statement("DROP POLICY IF EXISTS tenant_isolation_{$tbl} ON {$tbl}");
            }
        }

        Schema::dropIfExists('freight_expenses');
        Schema::dropIfExists('freight_contracts');
        Schema::dropIfExists('freight_quotes');
        Schema::dropIfExists('container_detention_demurrage');
        Schema::dropIfExists('container_vgm_records');
    }
};
