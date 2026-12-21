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
        Schema::create('integration_connections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('provider', 48); // tally | zoho_books | fx_provider | carrier_tracking | dgft | icegate | gst_gsp | e_invoice | whatsapp
            $table->string('category', 32); // accounting | fx | tracking | government | messaging
            $table->string('status', 32)->default('disabled_unconfigured'); // disabled_unconfigured | configured | connected | error | revoked
            $table->text('credentials_encrypted')->nullable();
            $table->jsonb('config')->nullable();
            $table->timestampTz('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'provider'], 'uq_integration_tenant_provider');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('accounting_mappings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('provider', 32); // tally | zoho_books | generic
            $table->string('apnaexim_account_key', 80); // sales_export | purchases | ar_control | ap_control | fx_gain_loss | bank_charges | gst_igst
            $table->string('external_ledger_name', 120);
            $table->string('external_tax_code', 64)->nullable();
            $table->string('cost_center', 64)->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'provider', 'apnaexim_account_key'], 'uq_acct_mapping');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('accounting_exports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('provider', 32); // tally_xml | zoho_books | generic_csv | generic_json
            $table->string('source_type', 48); // commercial_invoice | supplier_invoice | finance_payment | operational_expense
            $table->uuid('source_id');
            $table->string('idempotency_key', 120);
            $table->string('status', 24)->default('exported'); // preview | exported | synced | failed | conflict
            $table->string('external_reference_id', 120)->nullable();
            $table->text('payload_hash');
            $table->uuid('exported_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'provider', 'source_type', 'source_id'], 'uq_acct_export_dedup');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('api_credentials', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name', 120);
            $table->string('key_prefix', 16);
            $table->char('secret_hash', 64)->unique();
            $table->jsonb('scopes'); // e.g. ["partners:read","orders:read","shipments:read"]
            $table->integer('rate_limit_per_min')->default(60);
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('last_used_at')->nullable();
            $table->uuid('created_by');
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'revoked_at'], 'idx_api_creds_tenant');
        });

        Schema::create('webhook_endpoints', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('url', 500);
            $table->text('signing_secret_encrypted');
            $table->jsonb('events'); // e.g. ["order.confirmed","invoice.finalized"]
            $table->boolean('is_active')->default(true);
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('endpoint_id');
            $table->string('event_id', 80);
            $table->string('event_type', 80);
            $table->string('status', 24)->default('pending'); // pending | delivered | failed | dead_letter
            $table->integer('attempts')->default(0);
            $table->integer('http_status')->nullable();
            $table->text('last_error')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampsTz();

            $table->unique(['endpoint_id', 'event_id'], 'uq_webhook_delivery_event');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('endpoint_id')->references('id')->on('webhook_endpoints')->cascadeOnDelete();
        });

        Schema::create('carrier_tracking_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');
            $table->string('provider', 48);
            $table->string('external_event_hash', 64);
            $table->string('event_code', 48);
            $table->string('location', 120)->nullable();
            $table->timestampTz('event_at');
            $table->string('source_type', 24)->default('carrier_api'); // carrier_api | manual_internal
            $table->string('verification_status', 24)->default('unverified');
            $table->timestampsTz();

            $table->unique(['tenant_id', 'shipment_id', 'external_event_hash'], 'uq_tracking_event_dedup');
            $table->foreign(['tenant_id', 'shipment_id'])->references(['tenant_id', 'id'])->on('shipments')->cascadeOnDelete();
        });

        foreach ([
            'integration_connections',
            'accounting_mappings',
            'accounting_exports',
            'api_credentials',
            'webhook_endpoints',
            'webhook_deliveries',
            'carrier_tracking_events',
        ] as $table) {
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
        foreach ([
            'carrier_tracking_events',
            'webhook_deliveries',
            'webhook_endpoints',
            'api_credentials',
            'accounting_exports',
            'accounting_mappings',
            'integration_connections',
        ] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            Schema::dropIfExists($table);
        }
    }
};
