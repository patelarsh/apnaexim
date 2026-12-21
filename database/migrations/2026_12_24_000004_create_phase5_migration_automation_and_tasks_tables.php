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
        Schema::create('import_jobs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('entity_type', 48); // customers | suppliers | products | opening_inventory | opening_ar | opening_ap
            $table->string('file_name', 200);
            $table->string('idempotency_key', 120);
            $table->boolean('dry_run')->default(true);
            $table->integer('total_rows')->default(0);
            $table->integer('valid_rows')->default(0);
            $table->integer('error_rows')->default(0);
            $table->string('status', 24)->default('previewed'); // previewed | pending_approval | completed | rolled_back | failed
            $table->jsonb('error_report')->nullable();
            $table->uuid('created_by');
            $table->uuid('approved_by')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'idempotency_key'], 'uq_import_job_idempotency');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('automation_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name', 120);
            $table->string('trigger_event', 80); // invoice.overdue | shipment.departing | po.threshold_exceeded | grn.received | compliance.expiring
            $table->jsonb('condition_json')->nullable();
            $table->string('action_type', 48); // notify_role | create_task | generate_draft_doc | flag_review
            $table->jsonb('action_config')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->integer('max_executions_per_hour')->default(60);
            $table->uuid('created_by');
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'trigger_event', 'is_enabled'], 'idx_auto_rules_trigger');
        });

        Schema::create('automation_executions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('rule_id');
            $table->string('event_id', 120);
            $table->string('status', 32); // dry_run | executed | skipped_loop_guard | failed
            $table->text('result_summary')->nullable();
            $table->timestampsTz();

            $table->unique(['rule_id', 'event_id'], 'uq_auto_exec_dedup');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('rule_id')->references('id')->on('automation_rules')->cascadeOnDelete();
        });

        Schema::create('operational_tasks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->uuid('assigned_to_user_id')->nullable();
            $table->date('due_date')->nullable();
            $table->string('priority', 16)->default('medium'); // low | medium | high | urgent
            $table->string('status', 24)->default('open'); // open | in_progress | blocked | completed
            $table->string('linked_type', 48)->nullable();
            $table->uuid('linked_id')->nullable();
            $table->uuid('created_by');
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status', 'assigned_to_user_id'], 'idx_tasks_tenant_status');
        });

        Schema::create('operational_task_comments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('task_id');
            $table->uuid('author_user_id');
            $table->text('body');
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('task_id')->references('id')->on('operational_tasks')->cascadeOnDelete();
        });

        foreach ([
            'import_jobs',
            'automation_rules',
            'automation_executions',
            'operational_tasks',
            'operational_task_comments',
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
            'operational_task_comments',
            'operational_tasks',
            'automation_executions',
            'automation_rules',
            'import_jobs',
        ] as $table) {
            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            Schema::dropIfExists($table);
        }
    }
};
