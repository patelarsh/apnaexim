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
        // AI disabled by default per ADR-010; no LLM hosted on 12 GB OCI server.
        Schema::create('ai_configurations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->unique();
            $table->boolean('is_enabled')->default(false);
            $table->string('provider', 48)->default('disabled'); // disabled | openai | gemini | anthropic
            $table->string('model_name', 80)->nullable();
            $table->text('api_key_encrypted')->nullable();
            $table->boolean('data_sharing_consent')->default(false);
            $table->integer('monthly_request_limit')->default(100);
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('document_extractions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('source_document_type', 48); // supplier_invoice | purchase_order | packing_list | bank_statement | coa
            $table->string('file_name', 200);
            $table->char('file_sha256', 64);
            $table->string('extraction_source', 32)->default('local_fixture_ocr'); // local_fixture_ocr | external_ocr
            $table->jsonb('extracted_fields');
            $table->jsonb('confidence_scores');
            $table->string('review_status', 24)->default('pending_review'); // pending_review | approved | rejected
            $table->uuid('uploaded_by');
            $table->uuid('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'file_sha256'], 'uq_doc_extract_dedup');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('ai_audit_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id');
            $table->string('action_type', 48); // draft_email | summarize_order | checklist_review | blocked_injection
            $table->string('provider', 48);
            $table->boolean('pii_redacted')->default(true);
            $table->integer('prompt_chars')->default(0);
            $table->string('status', 24); // disabled | completed | blocked_security | error
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        foreach (['ai_configurations', 'document_extractions', 'ai_audit_logs'] as $table) {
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
        foreach (['ai_audit_logs', 'document_extractions', 'ai_configurations'] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            Schema::dropIfExists($table);
        }
    }
};
