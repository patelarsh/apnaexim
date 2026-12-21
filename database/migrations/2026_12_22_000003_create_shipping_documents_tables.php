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
        Schema::create('shipment_document_checklists', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('shipment_id');
            $table->string('document_code', 64);
            $table->string('document_name', 160);
            $table->string('document_category', 32); // company_generated, internal_worksheet, external_draft, official_external
            $table->boolean('is_required')->default(true);
            $table->string('status', 32)->default('pending'); // pending, draft_prepared, submitted, verified, expired, not_applicable
            $table->string('reference_number', 100)->nullable();
            $table->string('issuer_name', 160)->nullable();
            $table->date('issued_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->uuid('document_record_id')->nullable();
            $table->string('attachment_disk', 32)->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->string('attachment_filename', 255)->nullable();
            $table->string('attachment_mime', 120)->nullable();
            $table->unsignedBigInteger('attachment_size_bytes')->nullable();
            $table->string('attachment_sha256', 64)->nullable();
            $table->uuid('verified_by')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'shipment_id', 'document_code'], 'uq_ship_doc_chk_code');
            $table->foreign(['tenant_id', 'shipment_id'], 'fk_ship_doc_chk_shipment')
                ->references(['tenant_id', 'id'])
                ->on('shipments')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'status'], 'idx_ship_doc_chk_status');
            $table->index(['tenant_id', 'expiry_date'], 'idx_ship_doc_chk_expiry');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE shipment_document_checklists ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE shipment_document_checklists FORCE ROW LEVEL SECURITY');
            DB::statement("CREATE POLICY tenant_isolation_shipment_document_checklists ON shipment_document_checklists
                USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP POLICY IF EXISTS tenant_isolation_shipment_document_checklists ON shipment_document_checklists');
        }

        Schema::dropIfExists('shipment_document_checklists');
    }
};
