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
        Schema::create('partner_finance_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('partner_id');
            $table->decimal('opening_receivable_balance', 18, 4)->default('0.0000');
            $table->decimal('opening_payable_balance', 18, 4)->default('0.0000');
            $table->decimal('credit_limit', 18, 4)->default('0.0000');
            $table->unsignedInteger('credit_terms_days')->default(30);
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('pending_credit_limit', 18, 4)->nullable();
            $table->uuid('credit_limit_requested_by')->nullable();
            $table->uuid('credit_limit_approved_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'partner_id'], 'uq_pfp_tenant_partner');
            $table->foreign(['tenant_id', 'partner_id'], 'fk_pfp_partner')
                ->references(['tenant_id', 'id'])
                ->on('business_partners')
                ->cascadeOnDelete();
        });

        Schema::create('finance_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('payment_number', 64);
            $table->string('direction', 24); // inbound_receipt, outbound_payment
            $table->string('payment_type', 24)->default('invoice_settlement'); // advance, invoice_settlement, refund, on_account, reversal
            $table->uuid('partner_id');
            $table->uuid('bank_account_id')->nullable();
            $table->string('payment_method', 32)->default('TT'); // TT, WIRE, LC, DP, DA, OPEN_ACCOUNT, NEFT_RTGS, OTHER
            $table->date('payment_date');
            $table->date('value_date')->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate_to_base', 18, 6)->default('1.000000');
            $table->decimal('amount', 18, 4);
            $table->decimal('amount_base', 18, 4);
            $table->decimal('allocated_amount', 18, 4)->default('0.0000');
            $table->decimal('bank_charges', 18, 4)->default('0.0000');
            $table->decimal('correspondent_charges', 18, 4)->default('0.0000');
            $table->decimal('beneficiary_charges', 18, 4)->default('0.0000');
            $table->string('charge_instruction', 8)->default('SHA'); // OUR, SHA, BEN
            $table->string('bank_reference', 120)->nullable();
            $table->string('swift_reference', 120)->nullable();
            $table->string('remittance_reference', 120)->nullable();
            $table->boolean('is_bank_verified')->default(false);
            $table->uuid('verified_by')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->string('idempotency_key', 120)->nullable();
            $table->string('status', 24)->default('pending_approval'); // draft, pending_approval, posted, reversed
            $table->boolean('is_posted')->default(false);
            $table->uuid('reversed_by_payment_id')->nullable();
            $table->string('reversal_reason', 255)->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_fp_tenant_id');
            $table->unique(['tenant_id', 'payment_number'], 'uq_fp_tenant_num');
            $table->unique(['tenant_id', 'idempotency_key'], 'uq_fp_idempotency');
            $table->foreign(['tenant_id', 'partner_id'], 'fk_fp_partner')
                ->references(['tenant_id', 'id'])
                ->on('business_partners');
            $table->index(['tenant_id', 'direction', 'status'], 'idx_fp_dir_status');
        });

        Schema::create('finance_payment_allocations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('payment_id');
            $table->string('invoice_type', 32); // commercial_invoice, supplier_invoice
            $table->uuid('invoice_id');
            $table->decimal('allocated_amount', 18, 4);
            $table->decimal('invoice_currency_amount', 18, 4);
            $table->decimal('fx_gain_loss_base', 18, 4)->default('0.0000');
            $table->timestampTz('created_at');

            $table->foreign(['tenant_id', 'payment_id'], 'fk_fpa_payment')
                ->references(['tenant_id', 'id'])
                ->on('finance_payments');
            $table->index(['tenant_id', 'invoice_type', 'invoice_id'], 'idx_fpa_invoice');
        });

        Schema::create('finance_write_offs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('write_off_number', 64);
            $table->string('invoice_type', 32);
            $table->uuid('invoice_id');
            $table->uuid('partner_id');
            $table->decimal('amount', 18, 4);
            $table->char('currency_code', 3)->default('USD');
            $table->string('reason', 255);
            $table->string('status', 24)->default('pending_approval'); // pending_approval, approved, rejected
            $table->uuid('created_by')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'write_off_number'], 'uq_fwo_tenant_num');
        });

        Schema::create('three_way_match_results', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('purchase_order_id');
            $table->uuid('grn_id')->nullable();
            $table->uuid('supplier_invoice_id');
            $table->decimal('qty_variance_percent', 8, 4)->default('0.0000');
            $table->decimal('price_variance_percent', 8, 4)->default('0.0000');
            $table->decimal('tolerance_percent', 8, 4)->default('2.0000');
            $table->boolean('is_within_tolerance')->default(true);
            $table->string('status', 32)->default('matched'); // matched, discrepancy_pending, approved_override
            $table->uuid('approved_by')->nullable();
            $table->string('override_reason', 255)->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'purchase_order_id'], 'fk_twm_po')
                ->references(['tenant_id', 'id'])
                ->on('purchase_orders');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach ([
                'partner_finance_profiles',
                'finance_payments',
                'finance_payment_allocations',
                'finance_write_offs',
                'three_way_match_results',
            ] as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                DB::statement("CREATE POLICY tenant_isolation_{$tbl} ON {$tbl}
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }

            // Posted payments cannot have their amount/currency/direction mutated or be deleted
            DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_block_posted_payment_mutation()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF OLD.is_posted = true THEN
            RAISE EXCEPTION 'Posted financial payment cannot be deleted (id: %). Use controlled reversal.', OLD.id
                USING ERRCODE = '23514';
        END IF;
        RETURN OLD;
    END IF;

    IF OLD.is_posted = true THEN
        IF NEW.amount IS DISTINCT FROM OLD.amount
            OR NEW.currency_code IS DISTINCT FROM OLD.currency_code
            OR NEW.direction IS DISTINCT FROM OLD.direction
            OR NEW.partner_id IS DISTINCT FROM OLD.partner_id
            OR NEW.is_posted = false
        THEN
            RAISE EXCEPTION 'Posted financial payment is immutable (id: %). Use controlled reversal.', OLD.id
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;
SQL);
            DB::statement('CREATE TRIGGER trg_immutable_finance_payments BEFORE UPDATE OR DELETE ON finance_payments FOR EACH ROW EXECUTE FUNCTION public.fn_block_posted_payment_mutation()');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_immutable_finance_payments ON finance_payments');
            DB::statement('DROP FUNCTION IF EXISTS public.fn_block_posted_payment_mutation()');
            foreach ([
                'three_way_match_results',
                'finance_write_offs',
                'finance_payment_allocations',
                'finance_payments',
                'partner_finance_profiles',
            ] as $tbl) {
                DB::statement("DROP POLICY IF EXISTS tenant_isolation_{$tbl} ON {$tbl}");
            }
        }

        Schema::dropIfExists('three_way_match_results');
        Schema::dropIfExists('finance_write_offs');
        Schema::dropIfExists('finance_payment_allocations');
        Schema::dropIfExists('finance_payments');
        Schema::dropIfExists('partner_finance_profiles');
    }
};
