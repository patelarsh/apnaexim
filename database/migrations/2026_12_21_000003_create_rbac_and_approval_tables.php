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
        Schema::create('permissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug', 100)->unique(); // e.g. documents.approve
            $table->string('module', 48);
            $table->string('action', 32);
            $table->string('scope', 24)->default('organization'); // platform | organization
            $table->string('description', 255)->nullable();
            $table->timestampsTz();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable(); // null = platform or global system template
            $table->string('slug', 64);
            $table->string('name', 120);
            $table->string('scope', 24)->default('organization'); // platform | organization
            $table->boolean('is_system')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'slug', 'scope'], 'uq_roles_tenant_slug_scope');
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->uuid('role_id');
            $table->uuid('permission_id');
            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });

        Schema::create('membership_roles', function (Blueprint $table): void {
            $table->uuid('tenant_id');
            $table->uuid('membership_id');
            $table->uuid('role_id');
            $table->primary(['membership_id', 'role_id']);
            $table->foreign(['tenant_id', 'membership_id'])
                ->references(['tenant_id', 'id'])
                ->on('memberships')
                ->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
        });

        Schema::create('approval_workflows', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('module', 48);
            $table->string('action', 48);
            $table->boolean('require_distinct_checker')->default(true);
            $table->decimal('threshold_amount', 18, 4)->nullable();
            $table->char('currency_code', 3)->default('INR');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'module', 'is_active'], 'idx_approvals_tenant_module');
        });

        Schema::create('approval_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('resource_type', 64);
            $table->uuid('resource_id');
            $table->uuid('requested_by_user_id');
            $table->uuid('decided_by_user_id')->nullable();
            $table->string('status', 24)->default('pending'); // pending, approved, rejected, cancelled
            $table->text('reason')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status'], 'idx_approval_req_tenant_status');
        });

        // Time-limited, customer-consented, audited platform support access (ADR / PERMISSIONS.md).
        Schema::create('support_access_grants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('requested_by_platform_user_id');
            $table->uuid('approved_by_tenant_user_id')->nullable();
            $table->text('reason');
            $table->string('status', 24)->default('requested'); // requested, approved, denied, expired, revoked
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status', 'expires_at'], 'idx_support_grants_lookup');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['membership_roles', 'approval_workflows', 'approval_requests', 'support_access_grants'] as $tbl) {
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
        Schema::dropIfExists('support_access_grants');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_workflows');
        Schema::dropIfExists('membership_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
    }
};
