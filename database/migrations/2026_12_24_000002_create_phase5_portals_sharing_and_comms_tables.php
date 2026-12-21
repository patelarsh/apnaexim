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
        Schema::create('portal_invitations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('partner_id');
            $table->string('portal_type', 24); // buyer | supplier | partner
            $table->string('email', 160);
            $table->char('token_hash', 64)->unique();
            $table->string('status', 24)->default('pending'); // pending | accepted | revoked | expired
            $table->timestampTz('expires_at');
            $table->uuid('accepted_user_id')->nullable();
            $table->uuid('invited_by');
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
            $table->index(['tenant_id', 'portal_type', 'status'], 'idx_portal_inv_tenant');
        });

        Schema::create('portal_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id');
            $table->uuid('partner_id');
            $table->string('portal_type', 24); // buyer | supplier | partner
            $table->string('status', 24)->default('active');
            $table->timestampsTz();

            $table->unique(['tenant_id', 'user_id', 'portal_type'], 'uq_portal_account');
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('portal_submissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('portal_type', 24); // buyer | supplier | partner
            $table->uuid('partner_id');
            $table->uuid('submitted_by_user_id');
            $table->string('submission_type', 48); // quotation_decision | supplier_quote | po_ack | supplier_invoice | freight_quote | milestone_update | inquiry
            $table->string('reference_type', 48)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->jsonb('payload');
            $table->string('review_status', 24)->default('pending_review'); // pending_review | approved | rejected
            $table->uuid('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
            $table->index(['tenant_id', 'portal_type', 'review_status'], 'idx_portal_sub_review');
        });

        Schema::create('document_comments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('document_id');
            $table->uuid('author_user_id');
            $table->string('visibility', 16)->default('internal'); // internal | external
            $table->text('body');
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('document_id')->references('id')->on('document_records')->cascadeOnDelete();
            $table->index(['tenant_id', 'document_id'], 'idx_doc_comments_doc');
        });

        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id');
            $table->string('category', 64);
            $table->boolean('channel_in_app')->default(true);
            $table->boolean('channel_email')->default(true);
            $table->boolean('channel_browser')->default(false);
            $table->string('digest_frequency', 24)->default('immediate'); // immediate | daily | weekly
            $table->timestampsTz();

            $table->unique(['tenant_id', 'user_id', 'category'], 'uq_notif_pref_user_cat');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('communication_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('channel', 24); // email | whatsapp | sms
            $table->string('template_key', 80);
            $table->string('recipient', 160);
            $table->string('subject', 200)->nullable();
            $table->text('body_preview');
            $table->string('status', 24)->default('queued'); // draft | pending_approval | queued | sent | failed | opted_out
            $table->string('provider', 40)->default('mailpit');
            $table->string('external_message_id', 160)->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->uuid('approved_by')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'channel', 'status'], 'idx_comms_tenant_channel');
        });

        Schema::create('messaging_consents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('partner_id')->nullable();
            $table->string('channel', 24); // whatsapp | sms | email
            $table->string('recipient_address', 160);
            $table->string('consent_status', 24)->default('opted_in'); // opted_in | opted_out
            $table->timestampTz('recorded_at');
            $table->timestampsTz();

            $table->unique(['tenant_id', 'channel', 'recipient_address'], 'uq_msg_consent');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('shipment_partner_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');
            $table->uuid('partner_id');
            $table->string('service_role', 32); // forwarder | customs_broker | transporter | inspection_agency
            $table->timestampsTz();

            $table->unique(['tenant_id', 'shipment_id', 'partner_id', 'service_role'], 'uq_ship_partner_role');
            $table->foreign(['tenant_id', 'shipment_id'])->references(['tenant_id', 'id'])->on('shipments')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
        });

        foreach ([
            'portal_invitations',
            'portal_accounts',
            'portal_submissions',
            'document_comments',
            'notification_preferences',
            'communication_logs',
            'messaging_consents',
            'shipment_partner_assignments',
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
            'shipment_partner_assignments',
            'messaging_consents',
            'communication_logs',
            'notification_preferences',
            'document_comments',
            'portal_submissions',
            'portal_accounts',
            'portal_invitations',
        ] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            Schema::dropIfExists($table);
        }
    }
};
