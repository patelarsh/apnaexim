# ApnaExim Production Deployment Runbook (`PRODUCTION_DEPLOYMENT_RUNBOOK.md`)

**Status:** Prepared locally only — **NO OCI connection or deployment has been executed.**

## 1. Planned Domain Topology
- `apnaexim.com` — Public marketing website, pricing, resources, legal pages
- `app.apnaexim.com` — Authenticated multi-tenant SaaS workspace & portals
- `admin.apnaexim.com` — MFA-gated Super Administrator console
- `api.apnaexim.com` — Versioned Public API v1 & webhooks
- `help.apnaexim.com` — Public resources & help center

## 2. Deployment Procedure (For Authorized Phase 7 Execution)
1. Provision Ubuntu/Oracle Linux 12 GB RAM OCI node (ARM64 or AMD64), configure NSGs (80/443 public only; 5432/6379 private only), key-only SSH.
2. Copy `deploy/oci-12gb.env.example` -> `.env` and populate production secrets via OCI Vault / host secrets (never commit `.env`).
3. Configure `deploy/nginx.oci.conf` with Cloudflare Full (Strict) TLS + origin cert.
4. Run `docker compose -f docker-compose.prod.yml up -d --build` (or equivalent pinned images).
5. Run `php artisan migrate --force` using `apnaexim_migrator`, then `php artisan db:seed --class=PlanSeeder --force` (NEVER run `*DemoSeeder` or `OrigintraPilotSeeder` in production).
6. Verify `/health/live`, `/health/ready`, Horizon queues, and execute the Phase 7 OCI restore & load drill.
