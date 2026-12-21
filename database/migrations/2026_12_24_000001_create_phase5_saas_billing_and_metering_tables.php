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
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->integer('version')->default(1);
            $table->integer('trial_days')->default(14);
            $table->string('razorpay_monthly_plan_id', 120)->nullable();
            $table->string('razorpay_annual_plan_id', 120)->nullable();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->integer('plan_version')->default(1);
            $table->decimal('frozen_monthly_price', 18, 4)->nullable();
            $table->decimal('frozen_annual_price', 18, 4)->nullable();
            $table->string('billing_gstin', 15)->nullable();
            $table->text('billing_address')->nullable();
            $table->timestampTz('suspended_at')->nullable();
            $table->timestampTz('reactivated_at')->nullable();
        });

        Schema::create('subscription_addons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 64)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('feature_key', 80);
            $table->integer('quantity_increment')->default(1);
            $table->decimal('monthly_price', 18, 4)->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('tenant_addons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('addon_id');
            $table->integer('quantity')->default(1);
            $table->string('status', 24)->default('active');
            $table->timestampTz('activated_at');
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('addon_id')->references('id')->on('subscription_addons');
            $table->index(['tenant_id', 'status'], 'idx_tenant_addons_status');
        });

        Schema::create('usage_meters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('metric_key', 80);
            $table->string('period_key', 16); // e.g. '2026-12' or 'lifetime'
            $table->bigInteger('used_count')->default(0);
            $table->bigInteger('soft_limit')->nullable();
            $table->bigInteger('hard_limit')->nullable();
            $table->timestampTz('alert_sent_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'metric_key', 'period_key'], 'uq_usage_meter_period');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('subscription_refunds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('subscription_payment_id');
            $table->decimal('amount', 18, 4);
            $table->char('currency_code', 3)->default('INR');
            $table->string('status', 24)->default('recorded'); // recorded | processed | failed
            $table->string('provider_refund_id', 160)->nullable();
            $table->string('reason', 255);
            $table->uuid('recorded_by')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('subscription_payment_id')->references('id')->on('subscription_payments');
        });

        Schema::create('data_portability_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('request_type', 24); // export | account_closure
            $table->string('status', 24)->default('requested'); // requested | processing | ready | rejected | completed
            $table->boolean('legal_hold')->default(false);
            $table->string('export_object_key', 255)->nullable();
            $table->text('reason')->nullable();
            $table->uuid('requested_by');
            $table->uuid('reviewed_by')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'request_type', 'status'], 'idx_portability_tenant_type');
        });

        foreach (['tenant_addons', 'usage_meters', 'subscription_refunds', 'data_portability_requests'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("
                CREATE POLICY {$table}_tenant_isolation ON {$table}
                USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
            ");
        }
    }

    public function down(): void
    {
        foreach (['data_portability_requests', 'subscription_refunds', 'usage_meters', 'tenant_addons'] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
        }

        Schema::dropIfExists('data_portability_requests');
        Schema::dropIfExists('subscription_refunds');
        Schema::dropIfExists('usage_meters');
        Schema::dropIfExists('tenant_addons');
        Schema::dropIfExists('subscription_addons');

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn([
                'plan_version',
                'frozen_monthly_price',
                'frozen_annual_price',
                'billing_gstin',
                'billing_address',
                'suspended_at',
                'reactivated_at',
            ]);
        });

        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn([
                'version',
                'trial_days',
                'razorpay_monthly_plan_id',
                'razorpay_annual_plan_id',
            ]);
        });
    }
};
