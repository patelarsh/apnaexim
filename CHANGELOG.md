# ApnaExim Changelog (CHANGELOG.md)

All notable changes to ApnaExim will be documented in this file. Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and Semantic Versioning once application releases begin.

---

## [Unreleased]

### Added (Phase 1 Foundation) - 2026-12-21
- Multi-arch Docker Compose stack (`app`, `nginx`, `postgres`, `redis`, `horizon`, `scheduler`, `minio`, `mailpit`, isolated zero-egress `pdf-worker` placeholder, optional `clamav` profile).
- OCI reference Nginx virtual hosts (`docker/nginx/prod-oci.conf.example`), Supervisor Horizon config, conservative 12 GB RAM `php-fpm.conf`/`php.ini`/`config/horizon.php`, and GitHub Actions CI (`.github/workflows/ci.yml`).
- Tenancy, Identity, AccessControl, Billing, and Platform core: `TenantContext`, `TenantCache`, `BelongsToTenant`, `TenantAwareJob`, `AuditLogger`, `IndianIdentifierValidator`, `SecurityHeaders`, `ResolveTenantContext`, `RequirePlatformMfa`, `TotpService`, `DocumentSequenceService`, `MakerCheckerGuard`, `PaymentGatewayInterface`, `UnconfiguredGateway`, `EntitlementService`, `SupportAccessService`.
- PostgreSQL migrations with composite `(tenant_id, id)` FKs, `FORCE ROW LEVEL SECURITY`, webhook idempotency constraint, and append-only `audit_logs` privileges (`REVOKE UPDATE, DELETE` from `apnaexim_app`).
- Seeders (`PermissionSeeder` for 5 platform + 14 org roles, `PlanSeeder` with unpriced configurable tiers).
- Accessible light/dark frontend with self-hosted `@fontsource/inter`, Lucide icons, `DESIGN_SYSTEM.md` verified WCAG 2.2 AA tokens, `AppShell`, `AdminShell`, `AuthLayout`, and 19 code-split Inertia pages (auth, MFA, onboarding, dashboard, settings, admin).
- Added Pest unit/feature/isolation test suite and Playwright E2E checklist (`tests/E2E/shell.spec.ts`).
- Fixed missing `@vitejs/plugin-react` peer compatibility by pinning `@vitejs/plugin-react@^4.3.4` for Vite 6.4.6.

### Verification Notes (Phase 1)
- **Passed:** `npm run typecheck` (0 errors), `npm run lint` (0 errors), `npm run build` (`vite v6.4.6`, 2385 modules, 8.59s), JSON validation (4 files), PHP static strict_types & brace audit (54 files, 0 issues), em-dash hygiene check (0 issues).
- **Not Executed (Host Blocker):** `composer install`, `php artisan migrate --seed`, PHPStan/Pint, Pest tests, PostgreSQL RLS runtime tests, Redis/Horizon runtime, and live Playwright browser click-through require starting Docker Desktop or installing PHP 8.3+ locally.

### Updated (Infrastructure Decision: Oracle Cloud Infrastructure) - 2026-12-21
- Superseded initial AWS target in `ADR-005` with the existing **Oracle Cloud Infrastructure (OCI) 12 GB RAM server** (`ARCHITECTURE.md`, `docs/ARCHITECTURE_DECISIONS.md`, `SECURITY.md`, `ROADMAP.md`, `PROJECT_STATUS.md`, `AGENTS.md`).
- Added ARM64 verification gate, 12 GB RAM planning budget, OCI host hardening controls, Cloudflare Full (Strict) + Let's Encrypt origin SSL, and encrypted off-server private OCI Object Storage backups.
- Preserved `docs/MASTER_SPEC.md` verbatim and all other approved ADRs unchanged.

### Approved & Added (Phase 0 Sign-Off) - 2026-12-21
- Archived verbatim 41-section master specification at `docs/MASTER_SPEC.md`.
- Added `docs/ARCHITECTURE_DECISIONS.md` recording ADR-001 through ADR-010 and the complete 41-section requirements traceability matrix.
- Added standalone repository `.gitignore` and `.gitattributes` and initialized independent Git repository (`main`) inside `apnaexim/`.
- Updated `AGENTS.md`, `ARCHITECTURE.md`, `DATABASE.md`, `DESIGN_SYSTEM.md`, `ROADMAP.md`, and `PROJECT_STATUS.md` to lock approved decisions:
  - Standalone `apnaexim` Git repository with Laravel at root.
  - Approved `Inter` (self-hosted where practical), `Lucide`, and WCAG 2.2 AA contrast adjustments.
  - AWS Mumbai (`ap-south-1`) target cloud (Docker + PostgreSQL + Redis + MinIO locally; no paid cloud provisioning in Phase 1).
  - Razorpay-first billing behind `PaymentGatewayInterface` (Stripe deferred).
  - Operational trade finance first with Tally/Zoho Books priority (double-entry GL deferred behind clean extension points).
  - India-first commercial priority ordering with billing architecture, security verification, and deployment readiness pulled forward before customer onboarding.

### Planned (Phase 1)
- Docker Compose development stack, GitHub Actions CI pipeline, and Laravel + React + TypeScript + Inertia.js foundation.
- Multi-tenancy core with PostgreSQL Row-Level Security (RLS), authentication with Argon2id and TOTP MFA, RBAC, onboarding wizard, app shell, and super admin foundation.

---

## [0.0.0-phase0] - 2026-12-21

### Added
- Created isolated project root `apnaexim/` to avoid modifying the parent SpaceOn Technology Next.js marketing repository.
- `AGENTS.md`: permanent development, security, multi-tenancy, financial precision, regulatory honesty, anti-slop, and verification rules.
- `ARCHITECTURE.md`: modular monolith layout (22 modules), Laravel 13 / PHP 8.3+ / React / Inertia.js / PostgreSQL / Redis / Horizon / Chromium PDF stack, multi-domain routing, tenant isolation matrix, route inventory, deployment/queue topology, external dependencies, and regulatory uncertainty register.
- `DATABASE.md`: PostgreSQL naming/typing rules, RLS policy template, concurrency/immutability invariants, complete table catalog, and 6 domain Mermaid ER diagrams.
- `SECURITY.md`: OWASP ASVS Level 2 baseline, auth/MFA/session controls, HTTP security headers (CSP without meta `frame-ancestors`), isolated PDF renderer hardening, AI prompt-injection boundary, 12-threat STRIDE model, privacy governance, and pre-launch pen-test gates.
- `PERMISSIONS.md`: 5 platform roles, 14 organization roles, custom role model, action taxonomy, full permission matrices, maker-checker workflows, consented support impersonation protocol, external portal isolation, and authorization test plan.
- `DESIGN_SYSTEM.md`: restrained maritime navy (`#102B46`) and trade teal (`#087F70`) token system for light and dark themes, programmatically verified WCAG 2.2 AA contrast pairings (with documented adjustments for muted canvas text and control borders), typography, responsive reflow states, app shell, print/PDF geometry, and required UI states.
- `API.md`: `/v1` REST contract specification, auth/token/webhook models, decimal-string serialization, idempotency, RFC 9457 error envelope, pagination/filtering, rate limiting, and endpoint catalog.
- `ROADMAP.md`: Phase 0 through Phase 5 dependency graph, scope, measurable exit criteria, and commercial pre-launch gate.
- `PROJECT_STATUS.md`: living module tracker, observed host tooling snapshot (`node`, `npm`, `composer`, `docker` available; `php`, `psql`, `redis-cli` absent on PATH), and 6 open owner review decisions.
- `CHANGELOG.md`: project history baseline.

### Verification Notes
- Contrast ratios in `DESIGN_SYSTEM.md` were computed programmatically against the WCAG 2.x relative luminance formula.
- No application code or infrastructure was executed in Phase 0 (planning only).
