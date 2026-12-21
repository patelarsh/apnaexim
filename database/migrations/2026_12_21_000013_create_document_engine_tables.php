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
        Schema::create('document_templates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable(); // NULL = system template
            $table->string('code', 64);
            $table->string('name', 160);
            $table->string('category', 40); // commercial, shipping, banking, adjustment
            $table->string('issuer_classification', 40)->default('exporter_issued'); // exporter_issued, draft_application
            $table->unsignedInteger('version')->default(1);
            $table->string('paper_format', 16)->default('A4');
            $table->string('default_terms', 2000)->nullable();
            $table->jsonb('section_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['code', 'tenant_id'], 'idx_doc_tpl_code_tenant');
        });

        Schema::create('document_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('document_number', 64);
            $table->string('template_code', 64);
            $table->unsignedInteger('template_version')->default(1);
            $table->string('source_type', 48); // quotation, proforma_invoice, commercial_invoice, packing_list, etc.
            $table->uuid('source_id');
            $table->string('title', 200);
            $table->string('status', 24)->default('queued'); // queued, rendering, ready, failed
            $table->boolean('is_immutable')->default(false);
            $table->unsignedInteger('revision')->default(1);
            $table->string('storage_disk', 32)->default('s3_private');
            $table->string('object_key', 255)->nullable();
            $table->char('sha256_hash', 64)->nullable();
            $table->unsignedBigInteger('byte_size')->nullable();
            $table->jsonb('data_snapshot')->nullable();
            $table->text('error_message')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('rendered_at')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_doc_records_tenant_id');
            $table->index(['tenant_id', 'source_type', 'source_id'], 'idx_doc_records_source');
            $table->index(['tenant_id', 'status'], 'idx_doc_records_status');
        });

        Schema::create('document_versions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('document_record_id');
            $table->unsignedInteger('version_number');
            $table->string('object_key', 255);
            $table->char('sha256_hash', 64);
            $table->unsignedBigInteger('byte_size');
            $table->uuid('generated_by')->nullable();
            $table->timestampTz('generated_at');

            $table->foreign(['tenant_id', 'document_record_id'])->references(['tenant_id', 'id'])->on('document_records')->cascadeOnDelete();
        });

        Schema::create('document_shares', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('document_record_id');
            $table->char('token_hash', 64)->unique();
            $table->string('recipient_label', 160)->nullable();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->unsignedInteger('access_count')->default(0);
            $table->timestampTz('last_accessed_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'document_record_id'])->references(['tenant_id', 'id'])->on('document_records')->cascadeOnDelete();
        });

        Schema::create('document_bundles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('bundle_number', 64);
            $table->string('title', 200);
            $table->jsonb('document_record_ids');
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'bundle_number'], 'uq_doc_bundles_tenant_num');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE document_templates ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE document_templates FORCE ROW LEVEL SECURITY');
            DB::statement("CREATE POLICY dual_visibility_doc_tpl ON document_templates
                FOR SELECT USING (tenant_id IS NULL OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            DB::statement("CREATE POLICY tenant_write_doc_tpl ON document_templates
                FOR INSERT WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            DB::statement("CREATE POLICY tenant_update_doc_tpl ON document_templates
                FOR UPDATE USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");

            foreach (['document_records', 'document_versions', 'document_shares', 'document_bundles'] as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                DB::statement("CREATE POLICY tenant_isolation_{$tbl} ON {$tbl}
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }

            // SECURITY DEFINER lookup for unauthenticated expiring share links (returns minimal record metadata).
            DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_resolve_document_share(p_token_hash text)
RETURNS TABLE (
    share_id uuid,
    tenant_id uuid,
    document_record_id uuid,
    expires_at timestamptz,
    revoked_at timestamptz,
    object_key varchar,
    storage_disk varchar,
    document_number varchar,
    template_code varchar
)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public
AS $$
    SELECT s.id, s.tenant_id, s.document_record_id, s.expires_at, s.revoked_at,
           r.object_key, r.storage_disk, r.document_number, r.template_code
    FROM public.document_shares s
    JOIN public.document_records r ON r.id = s.document_record_id AND r.tenant_id = s.tenant_id
    WHERE s.token_hash = p_token_hash
    LIMIT 1;
$$;
SQL);
            DB::statement('REVOKE ALL ON FUNCTION public.fn_resolve_document_share(text) FROM PUBLIC');
            DB::statement('GRANT EXECUTE ON FUNCTION public.fn_resolve_document_share(text) TO apnaexim_app');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS public.fn_resolve_document_share(text)');
        }
        foreach (['document_bundles', 'document_shares', 'document_versions', 'document_records', 'document_templates'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
