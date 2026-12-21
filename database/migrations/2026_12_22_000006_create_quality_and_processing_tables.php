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
        Schema::create('quality_parameters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('code', 48);
            $table->string('name', 120);
            $table->string('unit', 32)->nullable();
            $table->string('category', 32)->default('physical'); // physical, chemical, microbiological, contaminant
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_qp_tenant_id');
            $table->unique(['tenant_id', 'code'], 'uq_qp_tenant_code');
        });

        Schema::create('quality_specifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id');
            $table->uuid('parameter_id');
            $table->uuid('customer_id')->nullable();
            $table->char('destination_country', 2)->nullable();
            $table->string('standard_name', 120)->nullable();
            $table->decimal('min_value', 18, 4)->nullable();
            $table->decimal('max_value', 18, 4)->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'product_id'], 'fk_qs_prod')
                ->references(['tenant_id', 'id'])
                ->on('products');
            $table->foreign(['tenant_id', 'parameter_id'], 'fk_qs_param')
                ->references(['tenant_id', 'id'])
                ->on('quality_parameters');
        });

        Schema::create('quality_inspections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('inspection_number', 64);
            $table->string('inspection_type', 32); // incoming, pre_dispatch, pre_shipment, in_process
            $table->uuid('batch_id');
            $table->uuid('product_id');
            $table->uuid('shipment_id')->nullable();
            $table->uuid('grn_id')->nullable();
            $table->string('sampled_by', 120)->nullable();
            $table->date('sampled_at')->nullable();
            $table->string('lab_name', 160)->nullable();
            $table->boolean('is_external_lab')->default(false);
            $table->string('coa_reference', 80)->nullable();
            $table->date('coa_issued_date')->nullable();
            $table->string('attachment_disk', 32)->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->string('attachment_filename', 255)->nullable();
            $table->string('status', 32)->default('pending'); // pending, approved, conditional, held, quarantined, rejected
            $table->uuid('authorized_by')->nullable();
            $table->timestampTz('authorized_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_qi_tenant_id');
            $table->unique(['tenant_id', 'inspection_number'], 'uq_qi_tenant_num');
            $table->foreign(['tenant_id', 'batch_id'], 'fk_qi_batch')
                ->references(['tenant_id', 'id'])
                ->on('inventory_batches');
        });

        Schema::create('quality_inspection_results', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('inspection_id');
            $table->uuid('parameter_id')->nullable();
            $table->string('parameter_name', 120);
            $table->decimal('measured_value', 18, 4)->nullable();
            $table->string('measured_text', 120)->nullable();
            $table->string('unit', 32)->nullable();
            $table->decimal('spec_min', 18, 4)->nullable();
            $table->decimal('spec_max', 18, 4)->nullable();
            $table->boolean('is_within_spec')->default(true);
            $table->string('remarks', 255)->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'inspection_id'], 'fk_qir_insp')
                ->references(['tenant_id', 'id'])
                ->on('quality_inspections')
                ->cascadeOnDelete();
        });

        Schema::create('quality_ncrs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('ncr_number', 64);
            $table->uuid('inspection_id')->nullable();
            $table->uuid('batch_id');
            $table->string('severity', 24)->default('major'); // minor, major, critical
            $table->text('description');
            $table->text('corrective_action')->nullable();
            $table->string('status', 24)->default('open'); // open, in_progress, closed
            $table->timestampsTz();

            $table->unique(['tenant_id', 'ncr_number'], 'uq_ncr_tenant_num');
            $table->foreign(['tenant_id', 'batch_id'], 'fk_ncr_batch')
                ->references(['tenant_id', 'id'])
                ->on('inventory_batches');
        });

        Schema::create('processing_batches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('processing_number', 64);
            $table->string('operation_type', 32); // cleaning, sorting, grading, repacking, blending
            $table->uuid('input_batch_id');
            $table->uuid('output_product_id');
            $table->uuid('warehouse_id');
            $table->decimal('input_qty', 18, 4);
            $table->decimal('output_qty', 18, 4);
            $table->decimal('wastage_qty', 18, 4);
            $table->decimal('yield_percent', 8, 4);
            $table->string('packaging_material_notes', 255)->nullable();
            $table->uuid('output_batch_id')->nullable();
            $table->uuid('export_order_id')->nullable();
            $table->string('status', 24)->default('completed');
            $table->uuid('processed_by')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'processing_number'], 'uq_pb_tenant_num');
            $table->foreign(['tenant_id', 'input_batch_id'], 'fk_pb_in_batch')
                ->references(['tenant_id', 'id'])
                ->on('inventory_batches');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'quality_parameters',
                'quality_specifications',
                'quality_inspections',
                'quality_inspection_results',
                'quality_ncrs',
                'processing_batches',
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
        $tables = [
            'processing_batches',
            'quality_ncrs',
            'quality_inspection_results',
            'quality_inspections',
            'quality_specifications',
            'quality_parameters',
        ];

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ($tables as $tbl) {
                DB::statement("DROP POLICY IF EXISTS tenant_isolation_{$tbl} ON {$tbl}");
            }
        }

        foreach ($tables as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
