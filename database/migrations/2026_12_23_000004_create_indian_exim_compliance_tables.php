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
        Schema::create('compliance_registrations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('registration_type', 32); // IEC, GSTIN, PAN, TAN, UDYAM, RCMC, AD_CODE, LUT, FSSAI, SPICES_BOARD_CRES, APEDA
            $table->string('registration_number', 80);
            $table->string('issuing_authority', 160)->nullable();
            $table->string('port_code', 32)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->date('renewal_date')->nullable();
            $table->string('verification_status', 32)->default('pending_verification'); // format_validated, pending_verification, verified_official, expired
            $table->uuid('responsible_user_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'registration_type', 'registration_number'], 'uq_creg_num');
        });

        Schema::create('regulatory_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('rule_name', 160);
            $table->string('jurisdiction', 48)->default('IN');
            $table->string('hs_code', 20)->nullable();
            $table->string('activity_type', 32)->default('export'); // export, import, both
            $table->char('country_code', 2)->nullable();
            $table->date('effective_date');
            $table->date('superseded_date')->nullable();
            $table->string('official_source_url', 255)->nullable();
            $table->string('source_reference', 120)->nullable();
            $table->date('last_reviewed_at')->nullable();
            $table->unsignedInteger('rule_version')->default(1);
            $table->string('verification_status', 24)->default('unverified'); // unverified, verified
            $table->jsonb('required_documents_json')->nullable();
            $table->unsignedInteger('compliance_deadline_days')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['tenant_id', 'hs_code', 'effective_date'], 'idx_reg_rule_hs');
        });

        Schema::create('gst_tax_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('financial_year_label', 16);
            $table->string('lut_number', 80)->nullable();
            $table->date('lut_valid_from')->nullable();
            $table->date('lut_valid_to')->nullable();
            $table->string('invoice_type', 32); // export_lut, export_igst, purchase_input
            $table->uuid('invoice_id')->nullable();
            $table->string('hsn_code', 20)->nullable();
            $table->decimal('taxable_value', 18, 4)->default('0.0000');
            $table->decimal('cgst_amount', 18, 4)->default('0.0000');
            $table->decimal('sgst_amount', 18, 4)->default('0.0000');
            $table->decimal('igst_amount', 18, 4)->default('0.0000');
            $table->boolean('is_recoverable')->default(false);
            $table->string('refund_status', 24)->default('not_applicable'); // not_applicable, pending, claimed, received
            $table->text('notes')->nullable();
            $table->timestampsTz();
        });

        Schema::create('export_incentive_claims', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('scheme_code', 32); // RODTEP, DRAWBACK, GST_REFUND, ADVANCE_AUTH, EPCG
            $table->uuid('export_invoice_id')->nullable();
            $table->string('shipping_bill_ref', 80)->nullable();
            $table->string('hs_code', 20)->nullable();
            $table->string('official_source_ref', 160)->nullable();
            $table->decimal('effective_rate_percent', 8, 4)->default('0.0000');
            $table->decimal('estimated_benefit', 18, 4)->default('0.0000');
            $table->decimal('claimed_amount', 18, 4)->default('0.0000');
            $table->decimal('approved_amount', 18, 4)->default('0.0000');
            $table->decimal('received_amount', 18, 4)->default('0.0000');
            $table->string('application_ref', 100)->nullable();
            $table->date('deadline_date')->nullable();
            $table->string('status', 24)->default('review'); // review, claimed, approved, received, rejected
            $table->timestampsTz();
        });

        Schema::create('compliance_calendar_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('title', 160);
            $table->string('category', 40);
            $table->string('reference_type', 48)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->date('due_date');
            $table->string('priority', 16)->default('medium');
            $table->string('risk_severity', 16)->default('medium');
            $table->uuid('responsible_user_id')->nullable();
            $table->string('status', 24)->default('open'); // open, completed, overdue, exception_approved
            $table->text('completion_evidence')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->index(['tenant_id', 'due_date', 'status'], 'idx_cc_due');
        });

        Schema::create('trade_screening_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('subject_type', 24); // partner, product, shipment
            $table->uuid('subject_id');
            $table->string('review_type', 40); // restricted_product, destination_restriction, sanctions_manual, end_use_declaration
            $table->string('screening_source', 160);
            $table->string('verification_status', 32)->default('unverified'); // unverified, manual_approved, hold, external_verified
            $table->uuid('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('evidence_notes')->nullable();
            $table->timestampsTz();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'compliance_registrations',
                'regulatory_rules',
                'gst_tax_records',
                'export_incentive_claims',
                'compliance_calendar_items',
                'trade_screening_records',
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
            'trade_screening_records',
            'compliance_calendar_items',
            'export_incentive_claims',
            'gst_tax_records',
            'regulatory_rules',
            'compliance_registrations',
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
