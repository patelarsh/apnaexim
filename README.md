# ApnaExim

**Global Trade. Simplified.**  
Developed and operated by **Spaceon**.

ApnaExim is an independent, multi-tenant export and import management SaaS platform built as a Laravel modular monolith with React, strict TypeScript, Inertia.js, Tailwind CSS, PostgreSQL (with Row-Level Security), Redis, Laravel Horizon, and private S3-compatible object storage.

## Current Status

- **Phase 0:** Architecture and planning approved (see `docs/ARCHITECTURE_DECISIONS.md` and verbatim `docs/MASTER_SPEC.md`).
- **Phase 1:** Foundation implemented (multi-tenancy core, PostgreSQL RLS migrations, Argon2id + TOTP MFA auth, RBAC + maker-checker guard, decoupled billing `PaymentGatewayInterface`, onboarding wizard, accessible light/dark application shell, admin portal scaffold, Docker Compose + OCI planning configs, and automated test definitions).
- **Runtime Verification:** Check `PROJECT_STATUS.md` for exact executed vs host-blocked checks.

## Local-First Development (Docker Compose)

The entire ApnaExim platform (Phases 1.1 through 6) is developed and verified on localhost before any deployment to the existing 12 GB Oracle Cloud server (ADR-011).

### Startup, Shutdown & Restart Commands

```bash
# Start all services
cp .env.example .env   # only if .env does not exist
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate   # only if APP_KEY is empty
docker compose exec -e DB_USERNAME=apnaexim_migrator -e DB_PASSWORD=local_migrator_change_me app php artisan migrate --seed

# Restart services (e.g., after .env changes)
docker compose restart nginx app horizon scheduler

# Stop services (preserves database and MinIO volumes)
docker compose stop

# Check status and logs
docker compose ps
docker compose logs -f app horizon
```

### Local Service URLs & Ports

| Service | Local URL / Address | Purpose |
|---|---|---|
| ApnaExim Web App | `http://localhost:8080` | Customer workspace, auth, onboarding, admin portal |
| Health (Live / Ready) | `http://localhost:8080/health/live` · `/api/v1/health/ready` | JSON liveness & DB/Redis readiness |
| Mailpit Inbox | `http://127.0.0.1:8025` (SMTP `127.0.0.1:1025`) | Captures verification, reset, and invitation emails |
| MinIO S3 API / Console | `http://127.0.0.1:9000` / `http://127.0.0.1:9001` | Local private S3-compatible object storage |
| PostgreSQL 16 | `127.0.0.1:5432` | Database (`apnaexim_migrator` owner / `apnaexim_app` restricted) |
| Redis 7 | `127.0.0.1:6379` | Cache, sessions, queues, atomic locks |
| PDF Worker | Internal Docker network only (`pdf-worker:3000`) | Zero-egress headless Chromium worker |

Frontend build (runs on host Node 22 or inside CI/CD):

```bash
npm ci
npm run typecheck
npm run lint
npm run build
```

Run tests inside Docker:

```bash
docker compose exec -e APP_ENV=testing -e DB_USERNAME=apnaexim_migrator -e DB_PASSWORD=local_migrator_change_me app ./vendor/bin/pest --testsuite=Unit,Feature,Isolation
```

> **Production Safety:** Never include local demo credentials or synthetic records in production seeders. Zero connections or deployments to the Oracle Cloud server are permitted until explicitly authorized.

## Key Documentation

- `AGENTS.md`: Permanent development, security, and anti-fabrication rules.
- `docs/MASTER_SPEC.md`: Verbatim 41-section long-term product specification.
- `docs/ARCHITECTURE_DECISIONS.md`: Approved ADRs (OCI 12 GB RAM, Razorpay-first, operational finance first, Inter/Lucide) and 41-section traceability matrix.
- `ARCHITECTURE.md`: Modular monolith layout, domain routing, OCI 12 GB memory budget, and scalability path.
- `DATABASE.md`: PostgreSQL schema, ER diagrams, RLS template, and immutability invariants.
- `SECURITY.md`: OWASP ASVS Level 2 controls, STRIDE threat model, and OCI host hardening.
- `PERMISSIONS.md`: 5 platform roles, 14 organization roles, custom roles, and maker-checker workflows.
- `DESIGN_SYSTEM.md`: Color tokens, computed WCAG 2.2 AA contrast pairings, typography, and UI states.
- `API.md`: Versioned `/v1` API contract.
- `ROADMAP.md` & `PROJECT_STATUS.md`: Phased delivery plan and live status tracker.
