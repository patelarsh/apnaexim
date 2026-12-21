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
        Schema::create('tenants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug', 80)->unique();
            $table->string('status', 32)->default('trial'); // trial, active, grace, expired, suspended
            $table->string('data_region', 32)->default('oci-in');
            $table->timestampTz('trial_ends_at')->nullable();
            $table->timestampTz('grace_ends_at')->nullable();
            $table->timestampTz('onboarded_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at'], 'idx_tenants_status_created');
        });

        Schema::create('organizations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('legal_name', 200);
            $table->string('trade_name', 200)->nullable();
            $table->string('organization_type', 64)->nullable();
            $table->text('registered_address')->nullable();
            $table->text('factory_address')->nullable();
            $table->char('country_code', 2)->default('IN');
            $table->string('state', 100)->nullable();
            $table->string('contact_email', 200)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('iec', 10)->nullable();
            $table->string('pan', 10)->nullable();
            $table->string('cin_llpin', 21)->nullable();
            $table->string('ad_code', 20)->nullable();
            $table->string('lut_number', 60)->nullable();
            $table->string('rcmc_number', 80)->nullable();
            $table->char('default_currency', 3)->default('INR');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->string('default_incoterm', 10)->nullable();
            $table->string('default_payment_terms', 80)->nullable();
            $table->string('logo_object_key', 255)->nullable();
            $table->boolean('allow_negative_stock')->default(false);
            $table->boolean('ai_features_enabled')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_organizations_tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('organization_id');
            $table->string('code', 24);
            $table->string('name', 160);
            $table->text('address')->nullable();
            $table->string('state', 100)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->boolean('is_head_office')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'code'], 'uq_branches_tenant_code');
            $table->unique(['tenant_id', 'id'], 'uq_branches_tenant_id');
            $table->foreign(['tenant_id', 'organization_id'])
                ->references(['tenant_id', 'id'])
                ->on('organizations')
                ->cascadeOnDelete();
        });

        Schema::create('financial_years', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('label', 20); // e.g. FY 2026-27
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->boolean('is_closed')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'label'], 'uq_fy_tenant_label');
            $table->unique(['tenant_id', 'id'], 'uq_fy_tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('document_sequences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->uuid('financial_year_id');
            $table->string('document_type', 40);
            $table->string('prefix', 24);
            $table->string('suffix', 24)->default('');
            $table->unsignedInteger('padding')->default(4);
            $table->unsignedBigInteger('next_number')->default(1);
            $table->timestampsTz();

            $table->unique(
                ['tenant_id', 'branch_id', 'financial_year_id', 'document_type', 'prefix'],
                'uq_doc_seq_scope',
            );
            $table->foreign(['tenant_id', 'financial_year_id'])
                ->references(['tenant_id', 'id'])
                ->on('financial_years')
                ->cascadeOnDelete();
        });

        Schema::create('org_bank_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('bank_name', 160);
            $table->string('branch_name', 160)->nullable();
            $table->string('account_holder', 200);
            $table->text('account_number_encrypted');
            $table->string('account_last4', 4);
            $table->string('ifsc_code', 20)->nullable();
            $table->string('swift_bic', 20)->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_org_bank_tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('org_signatories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('full_name', 160);
            $table->string('designation', 120)->nullable();
            $table->string('signature_object_key', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['organizations', 'branches', 'financial_years', 'document_sequences', 'org_bank_accounts', 'org_signatories'] as $tbl) {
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
        Schema::dropIfExists('org_signatories');
        Schema::dropIfExists('org_bank_accounts');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('financial_years');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('organizations');
        Schema::dropIfExists('tenants');
    }
};
