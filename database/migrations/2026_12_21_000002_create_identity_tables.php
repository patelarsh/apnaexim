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
        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 160);
            $table->string('email', 200)->unique();
            $table->string('password', 255); // Argon2id hash
            $table->boolean('is_platform_staff')->default(false);
            $table->timestampTz('email_verified_at')->nullable();
            $table->text('totp_secret_encrypted')->nullable();
            $table->timestampTz('totp_confirmed_at')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestampsTz();
        });

        Schema::create('mfa_recovery_codes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->string('code_hash', 255);
            $table->timestampTz('used_at')->nullable();
            $table->timestampsTz();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'used_at'], 'idx_recovery_user_used');
        });

        Schema::create('memberships', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id');
            $table->uuid('default_branch_id')->nullable();
            $table->string('status', 32)->default('active'); // active, suspended, revoked
            $table->boolean('is_external_partner')->default(false);
            $table->timestampTz('expires_at')->nullable(); // For external auditors
            $table->timestampsTz();

            $table->unique(['tenant_id', 'user_id'], 'uq_memberships_tenant_user');
            $table->unique(['tenant_id', 'id'], 'uq_memberships_tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('invitations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('email', 200);
            $table->uuid('role_id')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->uuid('invited_by_user_id');
            $table->timestampTz('expires_at');
            $table->timestampTz('accepted_at')->nullable();
            $table->timestampsTz();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'email'], 'idx_invitations_tenant_email');
        });

        Schema::create('login_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->string('email_hash', 64);
            $table->string('outcome', 32); // success, invalid_credentials, mfa_failed, locked
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('occurred_at');

            $table->index(['user_id', 'occurred_at'], 'idx_login_events_user_time');
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['memberships', 'invitations'] as $tbl) {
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
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('login_events');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('mfa_recovery_codes');
        Schema::dropIfExists('users');
    }
};
