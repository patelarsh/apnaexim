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
        // Tracks active user sessions independent of SESSION_DRIVER (works for both Redis and array/DB).
        Schema::create('user_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->string('session_id_hash', 64)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('last_seen_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'revoked_at'], 'idx_user_sessions_active');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION public.fn_list_user_tenants(p_user_id uuid)
                RETURNS TABLE (
                    tenant_id uuid,
                    slug varchar,
                    legal_name varchar,
                    trade_name varchar,
                    status varchar
                )
                LANGUAGE sql
                STABLE
                SECURITY DEFINER
                SET search_path = public
                AS $$
                    SELECT
                        t.id AS tenant_id,
                        t.slug,
                        o.legal_name,
                        o.trade_name,
                        t.status
                    FROM public.memberships m
                    INNER JOIN public.tenants t ON t.id = m.tenant_id
                    LEFT JOIN public.organizations o ON o.tenant_id = t.id
                    WHERE m.user_id = p_user_id
                      AND m.status = 'active'
                    ORDER BY m.created_at ASC;
                $$;
            SQL);
            DB::statement('REVOKE ALL ON FUNCTION public.fn_list_user_tenants(uuid) FROM PUBLIC');
            DB::statement('GRANT EXECUTE ON FUNCTION public.fn_list_user_tenants(uuid) TO apnaexim_app');

            // Allows invitee (no active tenant context yet) to look up a single unexpired invitation by token hash.
            DB::statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION public.fn_find_invitation_by_token(p_token_hash varchar)
                RETURNS TABLE (
                    id uuid,
                    tenant_id uuid,
                    email varchar,
                    role_id uuid,
                    expires_at timestamptz,
                    accepted_at timestamptz,
                    tenant_name varchar
                )
                LANGUAGE sql
                STABLE
                SECURITY DEFINER
                SET search_path = public
                AS $$
                    SELECT
                        i.id,
                        i.tenant_id,
                        i.email,
                        i.role_id,
                        i.expires_at,
                        i.accepted_at,
                        COALESCE(o.trade_name, o.legal_name, t.slug) AS tenant_name
                    FROM public.invitations i
                    INNER JOIN public.tenants t ON t.id = i.tenant_id
                    LEFT JOIN public.organizations o ON o.tenant_id = t.id
                    WHERE i.token_hash = p_token_hash
                    LIMIT 1;
                $$;
            SQL);
            DB::statement('REVOKE ALL ON FUNCTION public.fn_find_invitation_by_token(varchar) FROM PUBLIC');
            DB::statement('GRANT EXECUTE ON FUNCTION public.fn_find_invitation_by_token(varchar) TO apnaexim_app');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS public.fn_find_invitation_by_token(varchar)');
            DB::statement('DROP FUNCTION IF EXISTS public.fn_list_user_tenants(uuid)');
        }

        Schema::dropIfExists('user_sessions');
    }
};
