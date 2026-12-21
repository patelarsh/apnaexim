# ApnaExim

**Global Trade. Simplified.**  
Developed and operated by **Spaceon**.

ApnaExim is an independent, multi-tenant export and import management SaaS platform built as a Laravel modular monolith with React, strict TypeScript, Inertia.js, Tailwind CSS, PostgreSQL (with Row-Level Security), Redis, Laravel Horizon, and private S3-compatible object storage.

## Current Status

- **Phase 0:** Architecture and planning approved (see `docs/ARCHITECTURE_DECISIONS.md` and verbatim `docs/MASTER_SPEC.md`).
- **Phase 1:** Foundation implemented (multi-tenancy core, PostgreSQL RLS migrations, Argon2id + TOTP MFA auth, RBAC + maker-checker guard, decoupled billing `PaymentGatewayInterface`, onboarding wizard, accessible light/dark application shell, admin portal scaffold, Docker Compose + OCI planning configs, and automated test definitions).
- **Runtime Verification:** Check `PROJECT_STATUS.md` for exact executed vs host-blocked checks.

## Local Development (Docker Compose)

Local development uses Docker Compose (`app`, `nginx`, `postgres`, `redis`, `horizon`, `scheduler`, `minio`, `mailpit`, and isolated `pdf-worker`).

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Frontend build (runs on host Node 22 or inside CI/CD):

```bash
npm ci
npm run typecheck
npm run lint
npm run build
```

Run tests inside Docker (once running):

```bash
docker compose exec app ./vendor/bin/pest --testsuite=Unit,Feature,Isolation
```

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
