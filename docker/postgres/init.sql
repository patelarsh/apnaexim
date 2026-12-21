-- Creates least-privilege non-superuser application role that CANNOT bypass PostgreSQL RLS.
-- Local development credentials only; production uses strong rotated secrets.
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'apnaexim_app') THEN
        CREATE ROLE apnaexim_app WITH LOGIN PASSWORD 'local_app_change_me' NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
    END IF;
END
$$;

GRANT CONNECT ON DATABASE apnaexim TO apnaexim_app;
GRANT USAGE ON SCHEMA public TO apnaexim_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO apnaexim_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO apnaexim_app;
