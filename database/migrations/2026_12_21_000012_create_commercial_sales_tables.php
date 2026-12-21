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
        // Fix document_sequences NULL branch_id uniqueness so cold-start concurrent allocations cannot duplicate.
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE document_sequences DROP CONSTRAINT IF EXISTS uq_doc_seq_scope');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uq_doc_seq_scope_nnd ON document_sequences (tenant_id, branch_id, financial_year_id, document_type, prefix) NULLS NOT DISTINCT');
        }

        Schema::create('inquiries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('inquiry_number', 64);
            $table->uuid('partner_id');
            $table->uuid('contact_id')->nullable();
            $table->date('inquiry_date');
            $table->date('target_ship_date')->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->string('incoterm', 10)->nullable();
            $table->string('named_place', 160)->nullable();
            $table->string('shipment_mode', 24)->default('sea');
            $table->string('port_of_loading', 120)->nullable();
            $table->string('port_of_discharge', 120)->nullable();
            $table->string('final_destination', 160)->nullable();
            $table->string('status', 32)->default('open'); // open, costing, quoted, won, lost, cancelled
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_inquiries_tenant_id');
            $table->unique(['tenant_id', 'inquiry_number'], 'uq_inquiries_tenant_num');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('inquiry_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('inquiry_id');
            $table->uuid('product_id')->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('target_unit_price', 18, 4)->nullable();
            $table->string('packaging_note', 200)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'inquiry_id'])->references(['tenant_id', 'id'])->on('inquiries')->cascadeOnDelete();
        });

        Schema::create('quotations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('quotation_number', 64);
            $table->unsignedInteger('revision')->default(1);
            $table->uuid('parent_quotation_id')->nullable();
            $table->uuid('inquiry_id')->nullable();
            $table->uuid('costing_sheet_id')->nullable();
            $table->uuid('partner_id');
            $table->uuid('consignee_id')->nullable();
            $table->date('quotation_date');
            $table->date('valid_until')->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->string('incoterm', 10)->default('FOB');
            $table->string('named_place', 160)->nullable();
            $table->string('shipment_mode', 24)->default('sea');
            $table->string('payment_terms', 160)->nullable();
            $table->string('port_of_loading', 120)->nullable();
            $table->string('port_of_discharge', 120)->nullable();
            $table->string('final_destination', 160)->nullable();
            $table->string('country_of_origin', 80)->default('India');
            $table->string('country_of_destination', 80)->nullable();
            $table->string('delivery_schedule', 160)->nullable();
            $table->decimal('subtotal', 18, 4)->default('0.0000');
            $table->decimal('discount_amount', 18, 4)->default('0.0000');
            $table->decimal('additional_charges', 18, 4)->default('0.0000');
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4)->default('0.0000');
            $table->decimal('total_net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('total_gross_weight_kg', 18, 4)->default('0.0000');
            $table->string('status', 32)->default('draft'); // draft, under_review, approved, sent, accepted, rejected, expired, converted, cancelled
            $table->boolean('is_finalized')->default(false);
            $table->timestampTz('approved_at')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->jsonb('exporter_snapshot')->nullable();
            $table->jsonb('buyer_snapshot')->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_quotations_tenant_id');
            $table->unique(['tenant_id', 'quotation_number', 'revision'], 'uq_quotations_tenant_num_rev');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('quotation_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('quotation_id');
            $table->uuid('product_id')->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('unit_price', 18, 4);
            $table->decimal('discount_percent', 8, 4)->default('0.0000');
            $table->decimal('tax_percent', 8, 4)->default('0.0000');
            $table->decimal('line_subtotal', 18, 4);
            $table->decimal('line_discount', 18, 4)->default('0.0000');
            $table->decimal('line_tax', 18, 4)->default('0.0000');
            $table->decimal('line_total', 18, 4);
            $table->unsignedInteger('package_count')->nullable();
            $table->string('packaging_type', 80)->nullable();
            $table->decimal('net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('gross_weight_kg', 18, 4)->default('0.0000');
            $table->jsonb('product_snapshot')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'quotation_id'])->references(['tenant_id', 'id'])->on('quotations')->cascadeOnDelete();
        });

        Schema::create('proforma_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('pi_number', 64);
            $table->uuid('quotation_id')->nullable();
            $table->uuid('partner_id');
            $table->uuid('consignee_id')->nullable();
            $table->uuid('notify_party_id')->nullable();
            $table->date('pi_date');
            $table->date('valid_until')->nullable();
            $table->string('buyer_po_reference', 80)->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->string('incoterm', 10)->default('FOB');
            $table->string('named_place', 160)->nullable();
            $table->string('shipment_mode', 24)->default('sea');
            $table->string('payment_terms', 160)->nullable();
            $table->string('port_of_loading', 120)->nullable();
            $table->string('port_of_discharge', 120)->nullable();
            $table->string('final_destination', 160)->nullable();
            $table->string('country_of_origin', 80)->default('India');
            $table->string('country_of_destination', 80)->nullable();
            $table->string('delivery_schedule', 160)->nullable();
            $table->decimal('subtotal', 18, 4)->default('0.0000');
            $table->decimal('discount_amount', 18, 4)->default('0.0000');
            $table->decimal('additional_charges', 18, 4)->default('0.0000');
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4)->default('0.0000');
            $table->decimal('total_net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('total_gross_weight_kg', 18, 4)->default('0.0000');
            $table->string('status', 32)->default('draft'); // draft, under_review, approved, finalized, issued, converted, cancelled
            $table->boolean('is_finalized')->default(false);
            $table->timestampTz('finalized_at')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->jsonb('exporter_snapshot')->nullable();
            $table->jsonb('buyer_snapshot')->nullable();
            $table->jsonb('consignee_snapshot')->nullable();
            $table->jsonb('bank_snapshot')->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_pi_tenant_id');
            $table->unique(['tenant_id', 'pi_number'], 'uq_pi_tenant_num');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('proforma_invoice_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('proforma_invoice_id');
            $table->uuid('product_id')->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('unit_price', 18, 4);
            $table->decimal('discount_percent', 8, 4)->default('0.0000');
            $table->decimal('tax_percent', 8, 4)->default('0.0000');
            $table->decimal('line_subtotal', 18, 4);
            $table->decimal('line_discount', 18, 4)->default('0.0000');
            $table->decimal('line_tax', 18, 4)->default('0.0000');
            $table->decimal('line_total', 18, 4);
            $table->unsignedInteger('package_count')->nullable();
            $table->string('packaging_type', 80)->nullable();
            $table->decimal('net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('gross_weight_kg', 18, 4)->default('0.0000');
            $table->jsonb('product_snapshot')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'proforma_invoice_id'])->references(['tenant_id', 'id'])->on('proforma_invoices')->cascadeOnDelete();
        });

        Schema::create('sales_contracts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('contract_number', 64);
            $table->uuid('proforma_invoice_id')->nullable();
            $table->uuid('quotation_id')->nullable();
            $table->uuid('partner_id');
            $table->date('contract_date');
            $table->date('shipment_deadline')->nullable();
            $table->string('buyer_po_reference', 80)->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->string('incoterm', 10)->default('FOB');
            $table->string('named_place', 160)->nullable();
            $table->string('shipment_mode', 24)->default('sea');
            $table->string('payment_terms', 160)->nullable();
            $table->string('port_of_loading', 120)->nullable();
            $table->string('port_of_discharge', 120)->nullable();
            $table->string('final_destination', 160)->nullable();
            $table->string('country_of_origin', 80)->default('India');
            $table->string('governing_law', 120)->nullable();
            $table->string('arbitration_clause', 255)->nullable();
            $table->decimal('subtotal', 18, 4)->default('0.0000');
            $table->decimal('discount_amount', 18, 4)->default('0.0000');
            $table->decimal('additional_charges', 18, 4)->default('0.0000');
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4)->default('0.0000');
            $table->string('status', 32)->default('draft'); // draft, under_review, approved, executed, converted, cancelled
            $table->boolean('is_finalized')->default(false);
            $table->timestampTz('finalized_at')->nullable();
            $table->jsonb('exporter_snapshot')->nullable();
            $table->jsonb('buyer_snapshot')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_contracts_tenant_id');
            $table->unique(['tenant_id', 'contract_number'], 'uq_contracts_tenant_num');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('sales_contract_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('sales_contract_id');
            $table->uuid('product_id')->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('unit_price', 18, 4);
            $table->decimal('line_total', 18, 4);
            $table->jsonb('product_snapshot')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'sales_contract_id'])->references(['tenant_id', 'id'])->on('sales_contracts')->cascadeOnDelete();
        });

        Schema::create('export_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('order_number', 64);
            $table->uuid('quotation_id')->nullable();
            $table->uuid('proforma_invoice_id')->nullable();
            $table->uuid('sales_contract_id')->nullable();
            $table->uuid('partner_id');
            $table->uuid('consignee_id')->nullable();
            $table->uuid('notify_party_id')->nullable();
            $table->date('order_date');
            $table->date('expected_ship_date')->nullable();
            $table->string('buyer_po_reference', 80)->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->string('incoterm', 10)->default('FOB');
            $table->string('named_place', 160)->nullable();
            $table->string('shipment_mode', 24)->default('sea');
            $table->string('payment_terms', 160)->nullable();
            $table->string('port_of_loading', 120)->nullable();
            $table->string('port_of_discharge', 120)->nullable();
            $table->string('final_destination', 160)->nullable();
            $table->string('country_of_origin', 80)->default('India');
            $table->string('country_of_destination', 80)->nullable();
            $table->string('shipment_reference', 100)->nullable();
            $table->decimal('subtotal', 18, 4)->default('0.0000');
            $table->decimal('discount_amount', 18, 4)->default('0.0000');
            $table->decimal('additional_charges', 18, 4)->default('0.0000');
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4)->default('0.0000');
            $table->decimal('invoiced_amount', 18, 4)->default('0.0000');
            $table->string('status', 32)->default('draft'); // draft, confirmed, in_procurement, partially_invoiced, invoiced, closed, cancelled
            $table->unsignedInteger('amendment_count')->default(0);
            $table->jsonb('exporter_snapshot')->nullable();
            $table->jsonb('buyer_snapshot')->nullable();
            $table->jsonb('consignee_snapshot')->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->uuid('confirmed_by')->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_export_orders_tenant_id');
            $table->unique(['tenant_id', 'order_number'], 'uq_export_orders_tenant_num');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('export_order_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('export_order_id');
            $table->uuid('product_id')->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->decimal('invoiced_quantity', 18, 4)->default('0.0000');
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('unit_price', 18, 4);
            $table->decimal('discount_percent', 8, 4)->default('0.0000');
            $table->decimal('tax_percent', 8, 4)->default('0.0000');
            $table->decimal('line_subtotal', 18, 4);
            $table->decimal('line_discount', 18, 4)->default('0.0000');
            $table->decimal('line_tax', 18, 4)->default('0.0000');
            $table->decimal('line_total', 18, 4);
            $table->unsignedInteger('package_count')->nullable();
            $table->string('packaging_type', 80)->nullable();
            $table->decimal('net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('gross_weight_kg', 18, 4)->default('0.0000');
            $table->jsonb('product_snapshot')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_export_order_items_tenant_id');
            $table->foreign(['tenant_id', 'export_order_id'])->references(['tenant_id', 'id'])->on('export_orders')->cascadeOnDelete();
        });

        Schema::create('order_amendments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('export_order_id');
            $table->unsignedInteger('amendment_number');
            $table->string('reason', 255);
            $table->jsonb('changes_summary');
            $table->uuid('amended_by')->nullable();
            $table->timestampTz('amended_at');
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'export_order_id'])->references(['tenant_id', 'id'])->on('export_orders')->cascadeOnDelete();
        });

        Schema::create('commercial_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('invoice_type', 32)->default('commercial_invoice'); // commercial_invoice, export_invoice, tax_invoice, delivery_challan
            $table->string('invoice_number', 64);
            $table->uuid('export_order_id')->nullable();
            $table->uuid('partner_id');
            $table->uuid('consignee_id')->nullable();
            $table->uuid('notify_party_id')->nullable();
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->string('buyer_po_reference', 80)->nullable();
            $table->string('shipment_reference', 100)->nullable();
            $table->string('vessel_flight', 120)->nullable();
            $table->string('bl_awb_number', 80)->nullable();
            $table->string('container_numbers', 255)->nullable();
            $table->string('shipping_marks', 255)->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->string('incoterm', 10)->default('FOB');
            $table->string('named_place', 160)->nullable();
            $table->string('shipment_mode', 24)->default('sea');
            $table->string('payment_terms', 160)->nullable();
            $table->string('port_of_loading', 120)->nullable();
            $table->string('port_of_discharge', 120)->nullable();
            $table->string('final_destination', 160)->nullable();
            $table->string('country_of_origin', 80)->default('India');
            $table->string('country_of_destination', 80)->nullable();
            $table->string('lut_reference', 80)->nullable();
            $table->decimal('subtotal', 18, 4)->default('0.0000');
            $table->decimal('discount_amount', 18, 4)->default('0.0000');
            $table->decimal('additional_charges', 18, 4)->default('0.0000');
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4)->default('0.0000');
            $table->decimal('total_net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('total_gross_weight_kg', 18, 4)->default('0.0000');
            $table->unsignedInteger('total_packages')->default(0);
            $table->string('status', 32)->default('draft'); // draft, under_review, approved, finalized, issued, cancelled, archived
            $table->boolean('is_finalized')->default(false);
            $table->timestampTz('finalized_at')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->jsonb('exporter_snapshot')->nullable();
            $table->jsonb('buyer_snapshot')->nullable();
            $table->jsonb('consignee_snapshot')->nullable();
            $table->jsonb('notify_party_snapshot')->nullable();
            $table->jsonb('bank_snapshot')->nullable();
            $table->jsonb('signatory_snapshot')->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_comm_invoices_tenant_id');
            $table->unique(['tenant_id', 'invoice_number'], 'uq_comm_invoices_tenant_num');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('commercial_invoice_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('commercial_invoice_id');
            $table->uuid('export_order_item_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('unit_price', 18, 4);
            $table->decimal('discount_percent', 8, 4)->default('0.0000');
            $table->decimal('tax_percent', 8, 4)->default('0.0000');
            $table->decimal('line_subtotal', 18, 4);
            $table->decimal('line_discount', 18, 4)->default('0.0000');
            $table->decimal('line_tax', 18, 4)->default('0.0000');
            $table->decimal('line_total', 18, 4);
            $table->unsignedInteger('package_count')->nullable();
            $table->string('packaging_type', 80)->nullable();
            $table->decimal('net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('gross_weight_kg', 18, 4)->default('0.0000');
            $table->jsonb('product_snapshot')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'commercial_invoice_id'])->references(['tenant_id', 'id'])->on('commercial_invoices')->cascadeOnDelete();
        });

        Schema::create('packing_lists', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->string('packing_list_number', 64);
            $table->uuid('commercial_invoice_id')->nullable();
            $table->uuid('export_order_id')->nullable();
            $table->uuid('partner_id');
            $table->uuid('consignee_id')->nullable();
            $table->date('packing_date');
            $table->string('buyer_po_reference', 80)->nullable();
            $table->string('shipment_reference', 100)->nullable();
            $table->string('container_number', 80)->nullable();
            $table->string('seal_number', 80)->nullable();
            $table->string('shipping_marks', 255)->nullable();
            $table->string('port_of_loading', 120)->nullable();
            $table->string('port_of_discharge', 120)->nullable();
            $table->string('final_destination', 160)->nullable();
            $table->unsignedInteger('total_packages')->default(0);
            $table->decimal('total_net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('total_gross_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('total_cbm', 18, 4)->default('0.0000');
            $table->string('status', 32)->default('draft'); // draft, finalized, issued, cancelled, archived
            $table->boolean('is_finalized')->default(false);
            $table->timestampTz('finalized_at')->nullable();
            $table->jsonb('exporter_snapshot')->nullable();
            $table->jsonb('buyer_snapshot')->nullable();
            $table->jsonb('consignee_snapshot')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_packing_lists_tenant_id');
            $table->unique(['tenant_id', 'packing_list_number'], 'uq_packing_lists_tenant_num');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('packing_list_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('packing_list_id');
            $table->uuid('product_id')->nullable();
            $table->string('package_range', 60)->nullable();
            $table->string('description', 500);
            $table->string('hs_code', 20)->nullable();
            $table->unsignedInteger('package_count')->default(1);
            $table->string('packaging_type', 80)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->string('uom_code', 16)->default('KG');
            $table->decimal('net_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('gross_weight_kg', 18, 4)->default('0.0000');
            $table->decimal('length_cm', 12, 2)->nullable();
            $table->decimal('width_cm', 12, 2)->nullable();
            $table->decimal('height_cm', 12, 2)->nullable();
            $table->decimal('cbm', 18, 4)->default('0.0000');
            $table->jsonb('product_snapshot')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'packing_list_id'])->references(['tenant_id', 'id'])->on('packing_lists')->cascadeOnDelete();
        });

        Schema::create('adjustment_notes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('note_type', 20); // debit_note, credit_note
            $table->string('note_number', 64);
            $table->uuid('commercial_invoice_id')->nullable();
            $table->uuid('partner_id');
            $table->date('note_date');
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('amount', 18, 4);
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4);
            $table->string('reason', 500);
            $table->string('status', 32)->default('draft'); // draft, finalized, issued, cancelled
            $table->boolean('is_finalized')->default(false);
            $table->timestampTz('finalized_at')->nullable();
            $table->jsonb('exporter_snapshot')->nullable();
            $table->jsonb('buyer_snapshot')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'note_number'], 'uq_adjustment_notes_tenant_num');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners');
        });

        Schema::create('commercial_activities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('entity_type', 48);
            $table->uuid('entity_id');
            $table->string('event', 80);
            $table->text('description');
            $table->uuid('actor_user_id')->nullable();
            $table->timestampTz('occurred_at');

            $table->index(['tenant_id', 'entity_type', 'entity_id'], 'idx_comm_activities_entity');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            $rlsTables = [
                'inquiries',
                'inquiry_items',
                'quotations',
                'quotation_items',
                'proforma_invoices',
                'proforma_invoice_items',
                'sales_contracts',
                'sales_contract_items',
                'export_orders',
                'export_order_items',
                'order_amendments',
                'commercial_invoices',
                'commercial_invoice_items',
                'packing_lists',
                'packing_list_items',
                'adjustment_notes',
                'commercial_activities',
            ];

            foreach ($rlsTables as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                DB::statement("CREATE POLICY tenant_isolation_{$tbl} ON {$tbl}
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }

            // Immutability guard: finalized invoices, PIs, contracts, packing lists, and adjustment notes cannot be mutated or deleted.
            DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_block_finalized_commercial_mutation()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF OLD.is_finalized = true THEN
            RAISE EXCEPTION 'Finalized commercial record cannot be deleted (table: %, id: %).', TG_TABLE_NAME, OLD.id
                USING ERRCODE = '23514';
        END IF;
        RETURN OLD;
    END IF;

    IF OLD.is_finalized = true THEN
        IF NEW.total_amount IS DISTINCT FROM OLD.total_amount
            OR NEW.subtotal IS DISTINCT FROM OLD.subtotal
            OR NEW.currency_code IS DISTINCT FROM OLD.currency_code
            OR NEW.partner_id IS DISTINCT FROM OLD.partner_id
            OR NEW.exporter_snapshot IS DISTINCT FROM OLD.exporter_snapshot
            OR NEW.buyer_snapshot IS DISTINCT FROM OLD.buyer_snapshot
            OR NEW.is_finalized = false
        THEN
            RAISE EXCEPTION 'Finalized commercial record is immutable (table: %, id: %). Issue an adjustment note or revision instead.', TG_TABLE_NAME, OLD.id
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;
SQL);

            foreach (['commercial_invoices', 'proforma_invoices', 'sales_contracts'] as $immTbl) {
                DB::statement("CREATE TRIGGER trg_immutable_{$immTbl} BEFORE UPDATE OR DELETE ON {$immTbl} FOR EACH ROW EXECUTE FUNCTION public.fn_block_finalized_commercial_mutation()");
            }

            DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_block_finalized_packing_mutation()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF OLD.is_finalized = true THEN
            RAISE EXCEPTION 'Finalized packing list cannot be deleted (id: %).', OLD.id
                USING ERRCODE = '23514';
        END IF;
        RETURN OLD;
    END IF;

    IF OLD.is_finalized = true THEN
        IF NEW.total_packages IS DISTINCT FROM OLD.total_packages
            OR NEW.total_net_weight_kg IS DISTINCT FROM OLD.total_net_weight_kg
            OR NEW.total_gross_weight_kg IS DISTINCT FROM OLD.total_gross_weight_kg
            OR NEW.total_cbm IS DISTINCT FROM OLD.total_cbm
            OR NEW.is_finalized = false
        THEN
            RAISE EXCEPTION 'Finalized packing list is immutable (id: %).', OLD.id
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;
SQL);
            DB::statement('CREATE TRIGGER trg_immutable_packing_lists BEFORE UPDATE OR DELETE ON packing_lists FOR EACH ROW EXECUTE FUNCTION public.fn_block_finalized_packing_mutation()');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_immutable_packing_lists ON packing_lists');
            foreach (['commercial_invoices', 'proforma_invoices', 'sales_contracts'] as $immTbl) {
                DB::statement("DROP TRIGGER IF EXISTS trg_immutable_{$immTbl} ON {$immTbl}");
            }
            DB::statement('DROP FUNCTION IF EXISTS public.fn_block_finalized_packing_mutation()');
            DB::statement('DROP FUNCTION IF EXISTS public.fn_block_finalized_commercial_mutation()');
        }

        foreach ([
            'commercial_activities',
            'adjustment_notes',
            'packing_list_items',
            'packing_lists',
            'commercial_invoice_items',
            'commercial_invoices',
            'order_amendments',
            'export_order_items',
            'export_orders',
            'sales_contract_items',
            'sales_contracts',
            'proforma_invoice_items',
            'proforma_invoices',
            'quotation_items',
            'quotations',
            'inquiry_items',
            'inquiries',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS uq_doc_seq_scope_nnd');
        }
    }
};
