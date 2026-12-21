<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Narrow SECURITY DEFINER function enabling ResolveTenantContext to discover an authenticated
        // user's active membership WITHOUT weakening FORCE ROW LEVEL SECURITY on `memberships`.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_resolve_user_membership(
                p_user_id uuid,
                p_preferred_tenant_id uuid DEFAULT NULL
            )
            RETURNS TABLE (
                tenant_id uuid,
                default_branch_id uuid,
                is_external_partner boolean,
                tenant_status varchar
            )
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = public
            AS $$
                SELECT
                    m.tenant_id,
                    m.default_branch_id,
                    m.is_external_partner,
                    t.status AS tenant_status
                FROM public.memberships m
                INNER JOIN public.tenants t ON t.id = m.tenant_id
                WHERE m.user_id = p_user_id
                  AND m.status = 'active'
                  AND (p_preferred_tenant_id IS NULL OR m.tenant_id = p_preferred_tenant_id)
                ORDER BY m.created_at ASC
                LIMIT 1;
            $$;
        SQL);

        DB::statement('REVOKE ALL ON FUNCTION public.fn_resolve_user_membership(uuid, uuid) FROM PUBLIC');
        DB::statement('GRANT EXECUTE ON FUNCTION public.fn_resolve_user_membership(uuid, uuid) TO apnaexim_app');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP FUNCTION IF EXISTS public.fn_resolve_user_membership(uuid, uuid)');
    }
};
