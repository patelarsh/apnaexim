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
        // Configurable subscription catalog (never hardcode pricing or limits in application code).
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 48)->unique(); // trial, starter, professional, business, enterprise
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 18, 4)->nullable();
            $table->decimal('annual_price', 18, 4)->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();
        });

        Schema::create('plan_entitlements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('plan_id');
            $table->string('feature_key', 80); // e.g. users.max, branches.max, documents.monthly
            $table->string('value_type', 20)->default('integer'); // boolean, integer, unlimited
            $table->string('value', 80);
            $table->timestampsTz();

            $table->unique(['plan_id', 'feature_key'], 'uq_plan_entitlement');
            $table->foreign('plan_id')->references('id')->on('subscription_plans')->cascadeOnDelete();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('plan_id');
            $table->string('gateway_provider', 32)->default('razorpay'); // razorpay | future: stripe
            $table->string('gateway_subscription_id', 120)->nullable();
            $table->string('status', 24)->default('trial'); // trial, active, past_due, grace, cancelled, expired
            $table->string('billing_cycle', 16)->default('monthly'); // monthly | annual
            $table->timestampTz('trial_ends_at')->nullable();
            $table->timestampTz('current_period_start')->nullable();
            $table->timestampTz('current_period_end')->nullable();
            $table->timestampTz('grace_ends_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('plan_id')->references('id')->on('subscription_plans');
            $table->index(['tenant_id', 'status'], 'idx_subscriptions_tenant_status');
        });

        Schema::create('feature_entitlements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('feature_key', 80);
            $table->string('value_type', 20)->default('integer');
            $table->string('value', 80);
            $table->string('reason', 255)->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'feature_key'], 'uq_tenant_entitlement');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('subscription_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('subscription_id');
            $table->string('invoice_number', 64)->unique();
            $table->decimal('subtotal_amount', 18, 4);
            $table->decimal('tax_amount', 18, 4)->default('0.0000');
            $table->decimal('total_amount', 18, 4);
            $table->char('currency_code', 3)->default('INR');
            $table->string('status', 24)->default('open'); // open, paid, void, refunded
            $table->timestampTz('issued_at');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('subscription_id')->references('id')->on('subscriptions');
        });

        Schema::create('subscription_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('subscription_invoice_id')->nullable();
            $table->string('provider', 32);
            $table->string('provider_event_id', 160);
            $table->string('provider_payment_id', 160)->nullable();
            $table->decimal('amount', 18, 4);
            $table->char('currency_code', 3)->default('INR');
            $table->string('status', 24);
            $table->jsonb('metadata_redacted')->nullable();
            $table->timestampsTz();

            // Webhook idempotency enforced at database constraint level.
            $table->unique(['provider', 'provider_event_id'], 'uq_sub_payments_idempotency');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        // Append-only audit logs + notifications.
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable();
            $table->uuid('actor_user_id')->nullable();
            $table->uuid('support_grant_id')->nullable();
            $table->string('action', 100);
            $table->string('resource_type', 80);
            $table->string('resource_id', 64)->nullable();
            $table->string('request_id', 80)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->jsonb('before_redacted')->nullable();
            $table->jsonb('after_redacted')->nullable();
            $table->timestampTz('occurred_at');

            $table->index(['tenant_id', 'occurred_at'], 'idx_audit_tenant_time');
            $table->index(['resource_type', 'resource_id'], 'idx_audit_resource');
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('notifiable_id');
            $table->string('category', 40);
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->string('action_url', 255)->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'notifiable_id', 'read_at'], 'idx_notifications_inbox');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['subscriptions', 'feature_entitlements', 'subscription_invoices', 'subscription_payments', 'notifications'] as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                DB::statement("CREATE POLICY tenant_isolation_{$tbl} ON {$tbl}
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }

            // Tamper-resistance: least-privilege app role may INSERT and SELECT audit logs only.
            DB::statement('REVOKE UPDATE, DELETE ON audit_logs FROM apnaexim_app');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('feature_entitlements');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_entitlements');
        Schema::dropIfExists('subscription_plans');
    }
};
