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
        Schema::create('bank_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('bank_account_id');
            $table->date('transaction_date');
            $table->date('value_date')->nullable();
            $table->string('direction', 16); // credit, debit
            $table->decimal('amount', 18, 4);
            $table->char('currency_code', 3)->default('USD');
            $table->string('bank_reference', 120)->nullable();
            $table->string('description', 500)->nullable();
            $table->string('statement_hash', 64);
            $table->string('reconciliation_status', 24)->default('unmatched'); // unmatched, suggested, matched, exception, approved
            $table->uuid('matched_payment_id')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'bank_account_id', 'statement_hash'], 'uq_bt_dedup');
            $table->foreign(['tenant_id', 'bank_account_id'], 'fk_bt_bank')
                ->references(['tenant_id', 'id'])
                ->on('org_bank_accounts');
        });

        Schema::create('letters_of_credit', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('lc_number', 64);
            $table->string('lc_type', 24)->default('export_received'); // export_received, import_issued
            $table->uuid('applicant_partner_id')->nullable();
            $table->uuid('beneficiary_partner_id')->nullable();
            $table->string('issuing_bank', 160);
            $table->string('advising_bank', 160)->nullable();
            $table->string('confirming_bank', 160)->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('lc_amount', 18, 4);
            $table->decimal('utilized_amount', 18, 4)->default('0.0000');
            $table->date('issue_date');
            $table->date('expiry_date');
            $table->date('latest_shipment_date')->nullable();
            $table->unsignedInteger('presentation_deadline_days')->default(21);
            $table->string('applicable_rules', 32)->default('UCP 600');
            $table->boolean('partial_shipments_allowed')->default(false);
            $table->boolean('transshipment_allowed')->default(false);
            $table->decimal('tolerance_percent', 5, 2)->default('0.00');
            $table->jsonb('required_documents_checklist')->nullable();
            $table->unsignedInteger('amendment_count')->default(0);
            $table->string('status', 24)->default('active'); // draft, active, utilized, expired, closed
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_lc_tenant_id');
            $table->unique(['tenant_id', 'lc_number'], 'uq_lc_tenant_num');
        });

        Schema::create('lc_presentations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('lc_id');
            $table->uuid('shipment_id')->nullable();
            $table->string('presentation_number', 64);
            $table->date('presentation_date');
            $table->decimal('presented_amount', 18, 4);
            $table->text('discrepancy_notes')->nullable();
            $table->string('acceptance_status', 32)->default('pending_review'); // pending_review, discrepancy_noted, accepted, paid
            $table->date('maturity_date')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'lc_id'], 'fk_lcp_lc')
                ->references(['tenant_id', 'id'])
                ->on('letters_of_credit')
                ->cascadeOnDelete();
        });

        Schema::create('fx_rate_snapshots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->char('from_currency', 3);
            $table->char('to_currency', 3);
            $table->decimal('rate', 18, 6);
            $table->string('rate_type', 24)->default('manual_override'); // official, manual_override
            $table->string('source_label', 120);
            $table->date('effective_date');
            $table->uuid('entered_by')->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestampsTz();

            $table->index(['tenant_id', 'from_currency', 'to_currency', 'effective_date'], 'idx_fx_snap_lookup');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'bank_transactions',
                'letters_of_credit',
                'lc_presentations',
                'fx_rate_snapshots',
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
        $tables = ['fx_rate_snapshots', 'lc_presentations', 'letters_of_credit', 'bank_transactions'];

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
