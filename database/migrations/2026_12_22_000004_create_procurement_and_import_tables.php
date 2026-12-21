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
        Schema::create('purchase_requisitions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('requisition_number', 64);
            $table->uuid('export_order_id')->nullable();
            $table->uuid('requested_by')->nullable();
            $table->date('required_by_date')->nullable();
            $table->string('procurement_type', 24)->default('domestic'); // domestic, international
            $table->string('status', 32)->default('draft'); // draft, submitted, approved, converted, cancelled
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_pr_tenant_id');
            $table->unique(['tenant_id', 'requisition_number'], 'uq_pr_tenant_num');
        });

        Schema::create('purchase_requisition_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('requisition_id');
            $table->uuid('product_id')->nullable();
            $table->string('description', 500);
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('target_unit_price', 18, 4)->default('0.0000');
            $table->char('currency_code', 3)->default('INR');
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'requisition_id'], 'fk_pri_req')
                ->references(['tenant_id', 'id'])
                ->on('purchase_requisitions')
                ->cascadeOnDelete();
        });

        Schema::create('supplier_rfqs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('rfq_number', 64);
            $table->uuid('requisition_id')->nullable();
            $table->uuid('supplier_id');
            $table->date('rfq_date');
            $table->date('due_date')->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->string('incoterm', 16)->default('EXW');
            $table->string('status', 24)->default('sent'); // sent, quoted, selected, rejected
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_rfq_tenant_id');
            $table->unique(['tenant_id', 'rfq_number'], 'uq_rfq_tenant_num');
            $table->foreign(['tenant_id', 'supplier_id'], 'fk_rfq_supplier')
                ->references(['tenant_id', 'id'])
                ->on('business_partners');
        });

        Schema::create('supplier_rfq_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('rfq_id');
            $table->uuid('product_id')->nullable();
            $table->string('description', 500);
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('quoted_unit_price', 18, 4)->default('0.0000');
            $table->decimal('quoted_total', 18, 4)->default('0.0000');
            $table->integer('lead_time_days')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'rfq_id'], 'fk_rfqi_rfq')
                ->references(['tenant_id', 'id'])
                ->on('supplier_rfqs')
                ->cascadeOnDelete();
        });

        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('po_number', 64);
            $table->uuid('requisition_id')->nullable();
            $table->uuid('rfq_id')->nullable();
            $table->uuid('export_order_id')->nullable();
            $table->uuid('supplier_id');
            $table->string('procurement_type', 24)->default('domestic'); // domestic, international
            $table->date('po_date');
            $table->date('expected_delivery_date')->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->string('incoterm', 16)->default('EXW');
            $table->string('payment_terms', 160)->nullable();
            $table->decimal('subtotal', 18, 4)->default('0.0000');
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4)->default('0.0000');
            $table->decimal('received_amount', 18, 4)->default('0.0000');
            $table->string('status', 32)->default('draft'); // draft, pending_approval, approved, partially_received, received, closed, cancelled
            $table->unsignedInteger('amendment_count')->default(0);
            $table->uuid('created_by')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_po_tenant_id');
            $table->unique(['tenant_id', 'po_number'], 'uq_po_tenant_num');
            $table->foreign(['tenant_id', 'supplier_id'], 'fk_po_supplier')
                ->references(['tenant_id', 'id'])
                ->on('business_partners');
        });

        Schema::create('purchase_order_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('purchase_order_id');
            $table->uuid('product_id')->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->decimal('received_quantity', 18, 4)->default('0.0000');
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('unit_price', 18, 4);
            $table->decimal('line_total', 18, 4);
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_poi_tenant_id');
            $table->foreign(['tenant_id', 'purchase_order_id'], 'fk_poi_po')
                ->references(['tenant_id', 'id'])
                ->on('purchase_orders')
                ->cascadeOnDelete();
        });

        Schema::create('import_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('import_number', 64);
            $table->uuid('purchase_order_id');
            $table->uuid('supplier_id');
            $table->uuid('customs_broker_id')->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->string('incoterm', 16)->default('CIF');
            $table->string('pol_code', 48)->nullable();
            $table->string('pod_code', 48)->nullable();
            $table->string('bl_awb_number', 64)->nullable();
            $table->string('bill_of_entry_number', 64)->nullable();
            $table->date('bill_of_entry_date')->nullable();
            $table->string('import_license_ref', 80)->nullable();
            $table->date('etd')->nullable();
            $table->date('eta')->nullable();
            $table->timestampTz('cleared_at')->nullable();
            $table->string('status', 32)->default('ordered'); // ordered, in_transit, customs_filed, duty_assessed, cleared, received, closed
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_imp_tenant_id');
            $table->unique(['tenant_id', 'import_number'], 'uq_imp_tenant_num');
            $table->foreign(['tenant_id', 'purchase_order_id'], 'fk_imp_po')
                ->references(['tenant_id', 'id'])
                ->on('purchase_orders');
            $table->foreign(['tenant_id', 'supplier_id'], 'fk_imp_supplier')
                ->references(['tenant_id', 'id'])
                ->on('business_partners');
        });

        Schema::create('import_duty_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('import_order_id');
            $table->string('component_code', 32); // BCD, SWS, IGST, AIDC, OTHER
            $table->string('component_name', 120);
            $table->decimal('rate_percent', 8, 4)->default('0.0000');
            $table->decimal('assessable_value', 18, 4)->default('0.0000');
            $table->decimal('duty_amount', 18, 4)->default('0.0000');
            $table->char('currency_code', 3)->default('INR');
            $table->boolean('is_estimated')->default(true);
            $table->boolean('is_recoverable')->default(false);
            $table->date('effective_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'import_order_id'], 'fk_idr_imp')
                ->references(['tenant_id', 'id'])
                ->on('import_orders')
                ->cascadeOnDelete();
        });

        Schema::create('goods_receipt_notes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('grn_number', 64);
            $table->uuid('purchase_order_id');
            $table->uuid('import_order_id')->nullable();
            $table->uuid('warehouse_id')->nullable();
            $table->date('receipt_date');
            $table->string('supplier_challan_ref', 80)->nullable();
            $table->string('status', 24)->default('posted'); // draft, inspected, posted
            $table->uuid('received_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_grn_tenant_id');
            $table->unique(['tenant_id', 'grn_number'], 'uq_grn_tenant_num');
            $table->foreign(['tenant_id', 'purchase_order_id'], 'fk_grn_po')
                ->references(['tenant_id', 'id'])
                ->on('purchase_orders');
        });

        Schema::create('goods_receipt_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('grn_id');
            $table->uuid('purchase_order_item_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->decimal('quantity_received', 18, 4);
            $table->decimal('quantity_accepted', 18, 4);
            $table->decimal('quantity_rejected', 18, 4)->default('0.0000');
            $table->string('batch_number', 64)->nullable();
            $table->decimal('unit_cost', 18, 4)->default('0.0000');
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'grn_id'], 'fk_gri_grn')
                ->references(['tenant_id', 'id'])
                ->on('goods_receipt_notes')
                ->cascadeOnDelete();
        });

        Schema::create('supplier_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('invoice_number', 64);
            $table->uuid('supplier_id');
            $table->uuid('purchase_order_id')->nullable();
            $table->uuid('grn_id')->nullable();
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->decimal('subtotal', 18, 4);
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4);
            $table->string('status', 24)->default('recorded'); // recorded, approved, paid, disputed
            $table->timestampsTz();

            $table->unique(['tenant_id', 'supplier_id', 'invoice_number'], 'uq_sup_inv_num');
            $table->foreign(['tenant_id', 'supplier_id'], 'fk_sinv_supplier')
                ->references(['tenant_id', 'id'])
                ->on('business_partners');
        });

        Schema::create('purchase_returns', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('return_number', 64);
            $table->uuid('supplier_id');
            $table->uuid('purchase_order_id')->nullable();
            $table->uuid('grn_id')->nullable();
            $table->date('return_date');
            $table->string('reason', 255);
            $table->char('currency_code', 3)->default('INR');
            $table->decimal('total_amount', 18, 4)->default('0.0000');
            $table->string('credit_note_ref', 80)->nullable();
            $table->string('status', 24)->default('recorded');
            $table->timestampsTz();

            $table->unique(['tenant_id', 'return_number'], 'uq_pret_tenant_num');
            $table->foreign(['tenant_id', 'supplier_id'], 'fk_pret_supplier')
                ->references(['tenant_id', 'id'])
                ->on('business_partners');
        });

        Schema::create('landed_cost_worksheets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('worksheet_number', 64);
            $table->uuid('import_order_id')->nullable();
            $table->uuid('purchase_order_id')->nullable();
            $table->uuid('grn_id')->nullable();
            $table->string('cost_basis', 16)->default('estimated'); // estimated, actual
            $table->string('allocation_method', 16)->default('value'); // quantity, weight, volume, value, custom
            $table->char('base_currency', 3)->default('INR');
            $table->decimal('exchange_rate_snapshot', 18, 6)->default('1.000000');
            $table->decimal('total_product_cost', 18, 4)->default('0.0000');
            $table->decimal('total_freight_insurance', 18, 4)->default('0.0000');
            $table->decimal('total_duties_non_recoverable', 18, 4)->default('0.0000');
            $table->decimal('total_duties_recoverable', 18, 4)->default('0.0000');
            $table->decimal('total_other_charges', 18, 4)->default('0.0000');
            $table->decimal('total_landed_cost', 18, 4)->default('0.0000');
            $table->string('status', 32)->default('draft'); // draft, approved, posted_to_inventory
            $table->unsignedInteger('revision_number')->default(1);
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_lcw_tenant_id');
            $table->unique(['tenant_id', 'worksheet_number'], 'uq_lcw_tenant_num');
        });

        Schema::create('landed_cost_expenses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('worksheet_id');
            $table->string('expense_category', 48);
            $table->string('description', 255);
            $table->decimal('amount', 18, 4);
            $table->char('currency_code', 3)->default('INR');
            $table->decimal('exchange_rate', 18, 6)->default('1.000000');
            $table->decimal('amount_base', 18, 4);
            $table->boolean('is_recoverable')->default(false);
            $table->string('reference_hash', 64)->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'worksheet_id', 'reference_hash'], 'uq_lce_dedup');
            $table->foreign(['tenant_id', 'worksheet_id'], 'fk_lce_ws')
                ->references(['tenant_id', 'id'])
                ->on('landed_cost_worksheets')
                ->cascadeOnDelete();
        });

        Schema::create('landed_cost_allocations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('worksheet_id');
            $table->uuid('product_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 18, 4)->default('0.0000');
            $table->decimal('weight_kg', 18, 4)->default('0.0000');
            $table->decimal('volume_cbm', 18, 4)->default('0.0000');
            $table->decimal('product_value_base', 18, 4)->default('0.0000');
            $table->decimal('allocated_overhead_base', 18, 4)->default('0.0000');
            $table->decimal('total_landed_cost_base', 18, 4)->default('0.0000');
            $table->decimal('unit_landed_cost_base', 18, 4)->default('0.0000');
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'worksheet_id'], 'fk_lca_ws')
                ->references(['tenant_id', 'id'])
                ->on('landed_cost_worksheets')
                ->cascadeOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            $tables = [
                'purchase_requisitions',
                'purchase_requisition_items',
                'supplier_rfqs',
                'supplier_rfq_items',
                'purchase_orders',
                'purchase_order_items',
                'import_orders',
                'import_duty_records',
                'goods_receipt_notes',
                'goods_receipt_items',
                'supplier_invoices',
                'purchase_returns',
                'landed_cost_worksheets',
                'landed_cost_expenses',
                'landed_cost_allocations',
            ];

            foreach ($tables as $tbl) {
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
            'landed_cost_allocations',
            'landed_cost_expenses',
            'landed_cost_worksheets',
            'purchase_returns',
            'supplier_invoices',
            'goods_receipt_items',
            'goods_receipt_notes',
            'import_duty_records',
            'import_orders',
            'purchase_order_items',
            'purchase_orders',
            'supplier_rfq_items',
            'supplier_rfqs',
            'purchase_requisition_items',
            'purchase_requisitions',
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
