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
        Schema::create('export_realizations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('export_invoice_id');
            $table->uuid('shipment_id')->nullable();
            $table->string('shipping_bill_ref', 80)->nullable();
            $table->date('expected_realization_date');
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('invoice_amount', 18, 4);
            $table->decimal('realized_amount', 18, 4)->default('0.0000');
            $table->decimal('bank_charges_deducted', 18, 4)->default('0.0000');
            $table->string('firc_fira_ref', 100)->nullable();
            $table->string('ebrc_ref', 100)->nullable();
            $table->string('regulatory_deadline_ref', 160)->nullable();
            $table->string('status', 24)->default('pending'); // pending, partial, realized, overdue, extended
            $table->date('extension_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'export_invoice_id'], 'fk_er_ci')
                ->references(['tenant_id', 'id'])
                ->on('commercial_invoices');
            $table->index(['tenant_id', 'status'], 'idx_er_status');
        });

        Schema::create('import_settlements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('import_order_id');
            $table->uuid('supplier_invoice_id')->nullable();
            $table->string('bill_of_entry_ref', 80)->nullable();
            $table->string('idpms_ref', 100)->nullable();
            $table->string('idpms_status', 32)->default('pending'); // pending, submitted, closed_verified
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('invoice_amount', 18, 4)->default('0.0000');
            $table->decimal('settled_amount', 18, 4)->default('0.0000');
            $table->decimal('bank_charges', 18, 4)->default('0.0000');
            $table->string('status', 24)->default('pending'); // pending, partial, settled
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'import_order_id'], 'fk_is_imp')
                ->references(['tenant_id', 'id'])
                ->on('import_orders');
        });

        Schema::create('operational_expenses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('expense_number', 64);
            $table->string('expense_category', 48);
            $table->date('expense_date');
            $table->uuid('supplier_id')->nullable();
            $table->uuid('export_order_id')->nullable();
            $table->uuid('shipment_id')->nullable();
            $table->uuid('container_id')->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->decimal('estimated_amount', 18, 4)->default('0.0000');
            $table->decimal('actual_amount', 18, 4);
            $table->decimal('actual_amount_base', 18, 4);
            $table->string('cost_stage', 24)->default('incurred'); // estimated, committed, incurred, settled
            $table->string('source_dedup_hash', 64)->nullable();
            $table->string('status', 24)->default('pending_approval'); // pending_approval, approved, paid
            $table->uuid('created_by')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'expense_number'], 'uq_oe_tenant_num');
            $table->unique(['tenant_id', 'source_dedup_hash'], 'uq_oe_dedup');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'export_realizations',
                'import_settlements',
                'operational_expenses',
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
        $tables = ['operational_expenses', 'import_settlements', 'export_realizations'];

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
