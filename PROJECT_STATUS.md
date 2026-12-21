# ApnaExim Project Status (PROJECT_STATUS.md)

**Last Updated:** 2026-12-21  
**Current Phase:** Phase 1 Foundation Implemented (Frontend Verified; Backend Runtime Blocked on Host PHP/Docker Daemon)  
**Overall State:** Standalone Git repository `apnaexim` contains approved Phase 0 docs, OCI 12 GB RAM architecture updates, and Phase 1 Foundation codebase. Frontend TypeScript, ESLint, and Vite production build passed. PHP/Composer/PostgreSQL/Redis/Pest/Playwright runtime checks were **not executed** because `php` is absent from host `PATH` and Docker Desktop daemon is stopped. Zero connections/deployments to the existing Oracle Cloud server were made.

> **Honesty Rule:** Never mark a module "Implemented" or "Production-Ready" until code, migrations, automated tests, and verification evidence all pass.

---

## 1. Local Environment Snapshot (Observed 2026-12-21)

| Tool | Host Status | Note |
|---|---|---|
| `node` | Available (`C:\Program Files\nodejs\node.exe`) | Ready for frontend tooling |
| `npm` | Available (`C:\Program Files\nodejs\npm.ps1`) | Ready for frontend tooling |
| `composer` | Available (`C:\composer\composer.bat`) | Requires PHP runtime |
| `docker` | Available (Docker Desktop binary found) | Recommended runtime for PHP 8.3+, PostgreSQL, Redis, Horizon, Chromium, MinIO, ClamAV |
| `php` | **Not on PATH** | Run via Docker container in Phase 1 (or install locally for IDE tooling) |
| `psql` | **Not on PATH** | Run via Docker container in Phase 1 |
| `redis-cli` | **Not on PATH** | Run via Docker container in Phase 1 |

---

## 2. Phase 0 Deliverables Checklist

| Deliverable | Status | Path |
|---|---|---|
| Permanent agent rules | Approved | `AGENTS.md` |
| System architecture | Approved | `ARCHITECTURE.md` |
| Database & ER diagrams | Approved | `DATABASE.md` |
| Security & threat model | Approved | `SECURITY.md` |
| Role & permission matrix | Approved | `PERMISSIONS.md` |
| Design system & contrast table | Approved | `DESIGN_SYSTEM.md` |
| Versioned API spec | Approved | `API.md` |
| Phased roadmap & exit criteria | Approved | `ROADMAP.md` |
| Project status tracker | Active | `PROJECT_STATUS.md` |
| Changelog | Active | `CHANGELOG.md` |
| Verbatim master specification | Archived | `docs/MASTER_SPEC.md` |
| Approved ADRs & traceability matrix | Approved | `docs/ARCHITECTURE_DECISIONS.md` |

---

## 3. Module Status Matrix

Legend: `Planned` | `In Progress` | `Implemented` | `Tested` | `Blocked` | `Externally Dependent`

| Module | Target Phase | Status | Blockers / External Dependencies |
|---|---|---|---|
| Repository, Docker & CI/CD | Phase 1 | Implemented (Runtime Pending) | Multi-arch `docker-compose.yml`, Nginx, Supervisor, `ci.yml` written; Docker daemon not running on host |
| Multi-Tenancy & Postgres RLS | Phase 1 | Implemented (Untested at DB Runtime) | `TenantContext`, `TenantCache`, `BelongsToTenant`, `TenantAwareJob`, composite keys + `FORCE RLS` migrations written |
| Identity, Auth, MFA & Sessions | Phase 1 | Implemented (Untested at PHP Runtime) | `AuthController`, RFC 6238 `TotpService`, recovery codes, Argon2id config, rate limiter, login events |
| RBAC, Custom Roles & Policies | Phase 1 | Implemented (Seeders Ready) | `PermissionSeeder` (5 platform + 14 org roles), `MakerCheckerGuard`; custom role CRUD UI pending DB boot |
| Subscription Architecture (`PaymentGatewayInterface`) | Phase 1 | Implemented (Untested at PHP Runtime) | `PaymentGatewayInterface`, `UnconfiguredGateway`, `EntitlementService`, `PlanSeeder` (null prices, zero hardcoded limits) |
| Organization Onboarding Wizard | Phase 1 | Implemented (FE Built) | `OnboardingController`, `IndianIdentifierValidator` (format only), `Onboarding/Wizard.tsx` |
| Design System & App Shell | Phase 1 | Implemented & FE Verified | Self-hosted `@fontsource/inter`, Lucide, light/dark tokens, `AppShell`, `AdminShell`, `AuthLayout`, 19 Inertia pages |
| Super Admin Panel Foundation | Phase 1 | Implemented (Scaffold) | `/admin` MFA-gated routes, `SupportAccessService` (max 60 min grant), `/admin/health` |
| Governance & Audit Logging | Phase 1 | Implemented (Untested at DB Runtime) | `AuditLogger` with redaction, `REVOKE UPDATE, DELETE ON audit_logs FROM apnaexim_app` |
| Centralized Master Data | Phase 2 | Planned | Authoritative source import for HS/ITC-HS, ports, ICDs |
| CRM & Business Partners | Phase 2 | Planned | None |
| Product Catalog & Batches | Phase 2 | Planned | S3/MinIO bucket setup |
| Export Costing Engine | Phase 2 | Planned | Licensed FX feed for auto rates (manual entry works without) |
| Sales & Export Orders | Phase 2 | Planned | None |
| Centralized Document & PDF Engine | Phase 2 | Planned | Isolated Chromium worker container; trade review of print templates |
| Subscription & SaaS Billing | Phase 2 | Externally Dependent | Razorpay merchant account & test/live keys; Stripe eligibility if international |
| Marketing Website (`apnaexim.com`) | Phase 2 | Planned | Genuine product screenshots after Phase 2; legal copy |
| Shipments, Logistics & Container Calc | Phase 3 | Planned | External carrier tracking API optional (manual tracking works first) |
| Import & Purchase Management | Phase 3 | Planned | None |
| Inventory & Warehouse Management | Phase 3 | Planned | None |
| Quality Management & COA | Phase 3 | Planned | None |
| Operational Trade Finance (AR/AP, LC, eBRC, Profitability) | Phase 3 | Planned | Operational-first per ADR-007; Tally/Zoho prioritized; double-entry GL deferred |
| Reporting & Analytics | Phase 3 | Planned | None |
| Compliance Engine & Calendar | Phase 4 | Externally Dependent | Qualified trade compliance professional review & source rule register |
| Buyer & Supplier Portal | Phase 4 | Planned | None |
| External Integrations (Tally, Zoho, WhatsApp, GST GSP, DSC) | Phase 4 | Externally Dependent | Vendor approvals, OAuth apps, GSP contract, DSC compliance |
| DPDP / GDPR Privacy Governance | Phase 4 | Externally Dependent | Legal counsel review of retention rules & DPA |
| AI Assistance & OCR | Phase 5 | Externally Dependent | AI provider API key, data-processing addendum, opt-in controls |
| Enterprise SSO, Passkeys & Custom Domains | Phase 5 | Planned | Wildcard/automated TLS setup for custom domains |
| Public API Self-Service & Outgoing Webhooks | Phase 5 | Planned | None |

---

## 4. Resolved Decisions (2026-12-21) and Remaining Pre-Cloud Approvals

### Resolved (recorded in `docs/ARCHITECTURE_DECISIONS.md`)
1. Standalone `apnaexim` Git repository with Laravel at root (ADR-001).
2. `Inter` (self-hosted where practical) and `Lucide` retained; WCAG 2.2 AA contrast adjustments approved (ADR-004).
3. Target production infrastructure: **Existing Oracle Cloud Infrastructure (OCI) server (12 GB RAM)**, private OCI Object Storage, Cloudflare Full (Strict) SSL + Let's Encrypt; AWS deferred (not initial host). Local dev uses Docker + PostgreSQL + Redis + MinIO (ADR-005).
4. **Razorpay** primary India gateway behind `PaymentGatewayInterface`; Stripe deferred (ADR-006).
5. **Operational trade finance first** with Tally/Zoho Books priority; full statutory double-entry GL deferred (ADR-007).
6. Verbatim 41-section spec archived in `docs/MASTER_SPEC.md` and mapped via traceability matrix in `docs/ARCHITECTURE_DECISIONS.md`.
7. Commercial priority ordering confirmed (ADR-009), with billing architecture, security checks, and deployment readiness pulled forward before customer onboarding.

### Pending Approvals / Future Dependencies
1. **OCI server authorization & inspection:** Explicit authorization required before connecting to, inspecting (CPU ARM64 vs x86-64, OS, cores, disk, network), modifying, or deploying to the existing 12 GB Oracle Cloud server.
2. **Paid services:** Zero paid services or extra infrastructure purchased without approval.
2. **Razorpay merchant onboarding:** KYC, sandbox keys (for Commercial MVP billing milestone), and live keys/approvals before production billing.
3. **Move repo out of parent directory (optional):** Currently initialized as a standalone Git repo at `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\` to protect the parent SpaceOn Technology website; move to a top-level path (e.g. `d:\SpaceOn Technology\apnaexim`) when ready.
4. **Remote Git origin:** Owner to supply GitHub/GitLab remote URL for CI/CD wiring in Phase 1.

---

## 5. Known Limitations at Phase 0

- Zero application code, database migrations, Dockerfiles, or automated tests exist yet.
- Security posture, WCAG conformance, performance, and RPO/RTO targets are architectural designs only and are **unverified** until implemented and measured.
- No regulatory integration (DGFT, ICEGATE, GST IRP, eBRC/EDPMS/IDPMS) is connected or authorized.
