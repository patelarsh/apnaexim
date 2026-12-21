# ApnaExim Project Status (PROJECT_STATUS.md)

**Last Updated:** 2026-12-21  
**Current Phase:** Phase 2 Commercial MVP Verified Locally (awaiting approval to begin Phase 3)  
**Overall State:** All Phase 2 modules (2.1 Master Data, 2.2 CRM, 2.3 Catalog, 2.4 Export Costing, 2.5 Container Calc, 2.6 Commercial Sales Workflow, 2.7 Isolated Chromium PDF Engine & MinIO Vault, 2.8 15 A4 Print Templates, 2.9 Razorpay Sandbox Adapter & Idempotent Webhooks, 2.13 Local Spice Demo Seeder) are implemented and verified locally. Pint (`104 files`), PHPStan L6 (`48/48`, 0 errors), Composer audit (`0`), `npm audit --audit-level=high` (`0`), `tsc`/`eslint`/`vite build` (`0`), Pest (`39/39` across Unit/Feature/Isolation), 50-parallel document sequence test (`CONC-0001..CONC-0050`, 0 duplicates/gaps), and Playwright + `axe-core` (`16/16` 0 violations, `10/10` mobile 0 overflow, `18/18` E2E interactions incl. live PDF download, Mailpit invite acceptance, and MFA-verified `/admin` screenshots) all passed. See `docs/PHASE_2_VERIFICATION_REPORT.md`. Zero Oracle Cloud connections or deployments made.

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
| Repository, Docker & CI/CD | Phase 1 | Implemented and verified | 7-service Docker stack + Horizon + scheduler running locally; `ci.yml` written (unrun on remote yet) |
| Multi-Tenancy & Postgres RLS | Phase 1 | Implemented and verified | Verified live under restricted `apnaexim_app` role (17 `FORCE RLS` tables, `WITH CHECK`, fail-closed, `fn_resolve_user_membership`, composite FKs, `TenantCache`, `TenantAwareJob`) |
| Identity, Auth, MFA & Sessions | Phase 1.1 | Implemented and verified | Registration (Argon2id), Mailpit email verification & password reset, rate limit, TOTP MFA, single-use recovery codes, `user_sessions` tracking & revocation, login history |
| RBAC, Custom Roles & Policies | Phase 1.1 | Implemented and verified | 5 platform + 14 org roles, `PermissionChecker`, custom role builder (privilege-escalation blocked), `MakerCheckerGuard`, org invitations (SHA-256 token + `fn_find_invitation_by_token`) |
| Multi-Org Switcher & Branch CRUD | Phase 1.1 | Implemented and verified | `fn_list_user_tenants` `SECURITY DEFINER` switcher, branch create/toggle enforcing `branches.max` plan limit |
| Subscription Architecture (`PaymentGatewayInterface`) | Phase 1 | Implemented and verified | `UnconfiguredGateway` honest disabled state, `EntitlementService`, `PlanSeeder` (null prices), HTTP `423` read-only grace test pass |
| Organization Onboarding Wizard | Phase 1 | Implemented and verified | Format validation verified in Pest + real Chrome (`BADGST` inline alert, valid save creates HO branch + FY) |
| Design System & App Shell | Phase 1.1 | Implemented and verified | Self-hosted Inter, Lucide, light/dark, org switcher, 0 `axe-core` violations (16 runs), 0 overflow (19 viewport checks), strict-CSP clean |
| Super Admin Panel & Support Grants | Phase 1.1 | Implemented and verified (backend + live views) | Live `/admin/organizations`, `/admin/subscriptions` (configurable plan price editor), `/admin/audit-logs`, `/admin/health`, tenant approve/revoke support grants; MFA-verified browser screenshots still optional polish |
| Governance & Audit Logging | Phase 1 | Implemented and verified | `AuditLogger` redaction tested; `apnaexim_app` lacks `UPDATE`/`DELETE` on `audit_logs` (verified SQLSTATE `42501`) |
| Centralized Master Data | Phase 2 | Implemented and verified | Dual-visibility `FORCE RLS`, verified ISO/UN/ICC datasets, zero fabricated FX rates |
| CRM & Business Partners | Phase 2 | Implemented and verified | Multi-role CRM, contacts, addresses, activities, encrypted bank details |
| Product Catalog & Batches | Phase 2 | Implemented and verified | Multi-industry attributes, exact decimal gross weight & CBM packaging |
| Export Costing Engine | Phase 2 | Implemented and verified | All 11 Incoterms 2020, sea-only mode check, `brick/math` exact decimal math |
| Sales & Export Orders | Phase 2 | Implemented and verified | Inquiry -> QT -> PI -> Contract -> EO -> Invoice -> PL + immutability triggers + partial invoicing |
| Centralized Document & PDF Engine | Phase 2 | Implemented and verified | Isolated zero-egress Chromium worker, 15 A4 templates, MinIO vault, SHA-256, expiring shares |
| Subscription & SaaS Billing | Phase 2 | Implemented (sandbox keys external) | `RazorpayGateway`, HMAC webhook + idempotency + grace transition verified; real sandbox keys needed for live checkout test |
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

### Mandatory Outstanding Verification Items (Carried from Phase 1.1)
1. **MFA-verified administrator browser screenshots** (`Admin/Overview`, `Organizations`, `Subscriptions`, `AuditLogs` rendered under an authenticated MFA-verified platform staff session in Playwright).
2. **Invitation acceptance & multi-organization switching Playwright E2E** (full browser flow reading Mailpit token, accepting invite, switching tenants via top-bar dropdown, confirming cross-tenant isolation in UI).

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
