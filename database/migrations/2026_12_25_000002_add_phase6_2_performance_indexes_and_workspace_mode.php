<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('workspace_mode', 20)->default('essential');
        });

        Schema::table('business_partners', function (Blueprint $table): void {
            $table->index(['tenant_id', 'company_name'], 'idx_bp_tenant_company');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['tenant_id', 'name'], 'idx_prod_tenant_name');
            $table->index(['tenant_id', 'sku'], 'idx_prod_tenant_sku');
        });

        Schema::table('commercial_invoices', function (Blueprint $table): void {
            $table->index(['tenant_id', 'invoice_number'], 'idx_ci_tenant_num');
        });

        Schema::table('quotations', function (Blueprint $table): void {
            $table->index(['tenant_id', 'quotation_number'], 'idx_qt_tenant_num');
        });

        Schema::table('export_orders', function (Blueprint $table): void {
            $table->index(['tenant_id', 'order_number'], 'idx_eo_tenant_num');
        });

        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->index(['tenant_id', 'po_number'], 'idx_po_tenant_num');
        });

        Schema::table('shipments', function (Blueprint $table): void {
            $table->index(['tenant_id', 'shipment_number'], 'idx_shp_tenant_num');
        });

        Schema::table('finance_payments', function (Blueprint $table): void {
            $table->index(['tenant_id', 'payment_number'], 'idx_fp_tenant_num');
        });
    }

    public function down(): void
    {
        Schema::table('finance_payments', fn (Blueprint $t) => $t->dropIndex('idx_fp_tenant_num'));
        Schema::table('shipments', fn (Blueprint $t) => $t->dropIndex('idx_shp_tenant_num'));
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->dropIndex('idx_po_tenant_num'));
        Schema::table('export_orders', fn (Blueprint $t) => $t->dropIndex('idx_eo_tenant_num'));
        Schema::table('quotations', fn (Blueprint $t) => $t->dropIndex('idx_qt_tenant_num'));
        Schema::table('commercial_invoices', fn (Blueprint $t) => $t->dropIndex('idx_ci_tenant_num'));
        Schema::table('products', function (Blueprint $t): void {
            $t->dropIndex('idx_prod_tenant_name');
            $t->dropIndex('idx_prod_tenant_sku');
        });
        Schema::table('business_partners', fn (Blueprint $t) => $t->dropIndex('idx_bp_tenant_company'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('workspace_mode'));
    }
};
