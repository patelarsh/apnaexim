# ApnaExim Changelog (CHANGELOG.md)

All notable changes to ApnaExim will be documented in this file. Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and Semantic Versioning once application releases begin.

---

## [Unreleased]

### Added & Verified (Phase 6.2: UI/UX Transformation, Direct Workflows, Global Search & Performance) - 2026-12-21
- **9-Item Primary Navigation & Workspace Modes:** Rebuilt `AppShell.tsx` with 9 primary links (`Home`, `Sales`, `Documents`, `Shipments`, `Purchases`, `Inventory`, `Payments`, `Reports`, `Contacts`), collapsible `More Tools` / `Settings`, `+ Create New` Quick Create menu, and persisted `Essential` / `Business` / `Enterprise` workspace modes (`users.workspace_mode`).
- **Universal Global Search (`Ctrl+K`):** Added `GlobalSearchController` (`GET /api/search`) with synonym-aware feature/action + tenant/permission-scoped record search.
- **Direct Document & Invoice Editor (`/documents/create`):** Added `DirectDocumentController` and `Documents/Create.tsx` for single-screen Commercial Invoice, Quotation, Proforma Invoice, and Packing List creation with inline customer/product creation and `BigDecimal` arithmetic, plus categorized 41-template filtering in `Documents/Index.tsx`.
- **Performance & Demo Auth Fixes:** Added 15s Inertia shared-props caching (`HandleInertiaRequests.php`), composite tenant indexes (`2026_12_25_000002`), and fixed `OrigintraPilotSeeder` / `OwnerReviewSeeder` to use `Hash::make()` (Argon2id).
- **Verified Results:** Full Pest suite (`66 passed, 717 assertions`), Pint (`181 files PASS`), PHPStan Level 6 (`0 errors`), `tsc --noEmit` (`0 errors`), ESLint (`0 errors`), Vite (`4.08s`), Playwright `verify-phase6-2.mjs` (`sidebarLinks=9`, Direct Invoice flow `3,933 ms`, `0` console/page/HTTP errors, `0` mobile overflow at `375x812`).

### Added & Verified (Phase 6.1: Owner Acceptance Package, 41-Template PDF Inventory, Linux DR & SBOM) - 2026-12-21
- **Owner Review Environment:** Added `OwnerReviewSeeder` (11 isolated role accounts), `docs/OWNER_ACCEPTANCE_GUIDE.md`, and `docs/OWNER_DECISIONS_REQUIRED.md`.
- **41-Template PDF Audit:** Rendered all 41 templates + 3-page Unicode stress test (`_multipage-unicode-35-items.pdf`) into `docs/samples/phase6-1/`, fixed defensive `trade_document.blade.php` fallbacks, and generated `docs/DOCUMENT_TEMPLATE_INVENTORY.md`.
- **Linux OCI DR, Load Metrics & SBOM:** Added `scripts/backup-prod.sh` & `scripts/restore-drill-prod.sh`, recorded `40`-request HTTP p50/p95/p99 & `~738 MiB` 9-container footprint in `docs/PERFORMANCE_AND_CAPACITY_REPORT.md`, generated `docs/sbom-composer.json` & `docs/sbom-npm.json`, and published `docs/PHASE_6_1_OWNER_ACCEPTANCE_REPORT.md`.

### Added & Verified (Phase 6 Complete: Public Website, Brand Identity, Origintra Pilot, Security/Perf/DR Audits & Local Acceptance) - 2026-12-21
- **Public Marketing Website & SEO (6.2–6.11):** Added `2026_12_25_000001_create_phase6_public_inquiries_table`, `PublicController`, `PublicLayout`, and 8 public Inertia pages (`Public/Home`, `Features`, `Solutions`, `Pricing`, `About`, `Contact`, `Resources`, `Legal` drafts), plus `/robots.txt`, `/sitemap.xml`, `X-Robots-Tag: noindex, nofollow` on private/local routes, honeypot spam guard, and Mailpit inquiry alerts.
- **Origintra Pilot, Audits, OCI Prep & DR (6.1, 6.17–6.32):** Added `OrigintraPilotSeeder`, `Phase6EndToEndPilotAndIntegrityTest`, `Phase6PublicWebsiteAndSeoTest`, `verify-phase6.mjs`, `scripts/backup-local.ps1`, `scripts/restore-drill-local.ps1` (`138` `FORCE RLS` tables restored in `4.17s`), `deploy/oci-12gb.env.example`, `deploy/nginx.oci.conf`, and all Phase 6 acceptance/security/integration/performance/DR/deployment docs.
- **Verified Results:** Pest (`64 passed, 705 assertions`), Pint (`176 files PASS`), PHPStan Level 6 (`0 errors`), `tsc --noEmit` (`0 errors`), ESLint (`0 errors`), Vite (`10.03s`), `composer audit` (0), `npm audit` (0), Playwright + `axe-core` (`0` violations across all 8 public routes, `0` horizontal overflow 360px–1920px, `0` console/page errors).

### Phase 5 Accepted & Phase 6 Initiated - 2026-12-21
- **Phase 5 Acceptance:** Phase 5 (Commercial SaaS, Portals, Integrations, Automation & Optional AI — commit `93e40b1`) conditionally accepted; external integrations remain accurately classified (`Mailpit` sandbox verified, `Tally XML` local sample verified, `Razorpay` contract/webhook verified & credential-blocked, `Zoho/WhatsApp/FX/Tracking/Gov` disabled/blocked pending credentials).

### Added & Verified (Phase 5 Complete: Commercial SaaS, Portals, Integrations, Automation & Optional AI) - 2026-12-21
- **Work Package A (5.1–5.6):** Added `2026_12_24_000001`, `UsageMeteringService` (atomic usage counters, add-ons, hard/soft limits), extended `SubscriptionBillingController` (billing GSTIN/address, reactivation, data export/closure portability rights), `BillingWebhookController` (replay window guard), and `SupportAccessController` (MRR/ARR, org suspend/reactivate, plan versioning).
- **Work Package B (5.7–5.13):** Added `2026_12_24_000002`, `PortalAndCommsService`, `PortalController`, `CommunicationsController`, and `Portals/Manage|Buyer|Supplier|Partner.tsx` + `Communications/Index.tsx` (strict partner-isolated portals, internal review queue, Mailpit email & opt-out consent guard).
- **Work Package C (5.14–5.21):** Added `2026_12_24_000003`, `IntegrationHubService`, `IntegrationsController`, `ApiV1Controller` (`/api/v1/openapi.json`, `/partners`, `/orders`), and `Integrations/Index.tsx` (Tally XML export with dedup, scoped API keys, SSRF-protected HMAC webhooks, disabled-without-credentials Zoho/FX/tracking/gov contracts).
- **Work Package D (5.22–5.24):** Added `2026_12_24_000004`, `MigrationAutomationTaskService`, `OperationsAutomationController`, and `Automation/Index.tsx` (formula-injection-safe bulk import dry-run/approval, loop-guarded whitelisted automation engine, team tasks).
- **Work Package E & F (5.25–5.36):** Added `2026_12_24_000005` & `000006`, `AiAndOcrService`, `AiAssistantController`, `SupportCenterController`, `Ai/Index.tsx`, `Support/Index.tsx`, `Help/Index.tsx`, `Phase5DemoSeeder`, `PostgresRlsIsolationTest` coverage for all 28 new Phase 5 tables, `verify-phase5.mjs`, and `docs/PHASE_5_VERIFICATION_REPORT.md`.
- **Verified Results:** Pint (`171 files PASS`), PHPStan Level 6 (`0 errors`), Pest (`60 passed, 680 assertions`), `tsc --noEmit` (`0 errors`), ESLint (`0 errors`), Vite build (`10.53s`), `composer audit` (0), `npm audit` (0), and Playwright + `axe-core` (`0` violations across all 8 Phase 5 routes, `0` console/page errors).

### Phase 4 Accepted & Phase 5 Initiated - 2026-12-21
- **Phase 4 Acceptance:** Phase 4 (Operational Finance, Banking/LC, Realization & Indian EXIM Compliance) conditionally accepted; manual screen-reader/keyboard accessibility walkthroughs remain mandatory before Phase 6 commercial launch.

### Added & Verified (Phase 4 Complete: Operational Finance, Banking/LC, Realization & Indian EXIM Compliance) - 2026-12-21
- **Work Package A (4.1–4.3):** Added `2026_12_23_000001` (with `trg_immutable_finance_payments`), `OperationalFinanceService`, `FinanceController`, `Finance/Index.tsx`, and `Phase4FinanceArApTest` (maker-checker payment approvals, idempotent receipts, multi-invoice/partial allocations, over-allocation guard, FX gain/loss, controlled reversals, 3-way PO/GRN/invoice match, AR/AP aging buckets).
- **Work Package B (4.4–4.7):** Added `2026_12_23_000002`, `BankingAndLcService`, `BankingAndLcController`, `Finance/BankingAndLc.tsx`, and `Phase4BankingFxAndLcTest` (SHA-256 deduplicated bank statement import, reconciliation approval, FX rate snapshots, UCP 600 LC tolerance tracking).
- **Work Package C (4.8–4.12):** Added `2026_12_23_000003`, `RealizationAndProfitabilityService`, `ProfitabilityController`, `Finance/Profitability.tsx`, and `Phase4ProfitabilityAndRealizationTest` (export realization/FIRC/e-BRC, import settlement/IDPMS, deduplicated expenses, provisional order profitability, cash flow forecast).
- **Work Package D (4.13–4.19):** Added `2026_12_23_000004`, `EximComplianceService`, `ComplianceController`, `Compliance/Index.tsx`, and `Phase4EximComplianceTest` (IEC/GSTIN/LUT/CRES registrations, effective-dated regulatory rule versioning, GST/LUT, RoDTEP/Drawback incentives, compliance calendar, trade screening).
- **Work Package E & F (4.20–4.29):** Extended `DocumentEngineService` to 41 templates, added `ExecutiveReportController` + `Reports/Center.tsx` (MD/Finance/Compliance dashboards, formula-injection-safe CSV exports), `Phase4DemoSeeder`, `PostgresRlsIsolationTest` coverage for all 18 new Phase 4 tables, `verify-phase4.mjs`, and `docs/PHASE_4_VERIFICATION_REPORT.md`.
- **Verified Results:** Pint (`147 files PASS`), PHPStan Level 6 (`0 errors`), Pest (`50 passed, 552 assertions`), `tsc --noEmit` (`0 errors`), ESLint (`0 errors`), Vite build (`8.69s`), `composer audit` (0), `npm audit` (0), and Playwright + `axe-core` (`0` violations across all Phase 4 routes, `0` console/page errors).

### Added & Verified (Phase 3 Complete: Operations, Logistics, Procurement, Inventory, Quality & Brand Identity) - 2026-12-21
- **Brand Identity & Typography:** Added theme-aware ApnaExim logo & transparent AE icon (`LogoMark.tsx`, `public/brand/`), PNG favicon, self-hosted `@fontsource/montserrat`, and WCAG-verified `#0A2D5C` navy / `#FF6A00` orange palette in `resources/css/app.css`.
- **Work Package A (Phase 3.1–3.4):** Fixed shipments migration (`2026_12_22_000001`), added `2026_12_22_000002` (VGM, D&D, freight quotes/contracts/expenses) and `2026_12_22_000003` (`shipment_document_checklists`), rebuilt `ShipmentController` & `ShipmentService` (ISO 6346 check-digit validation, payload limits, VGM, milestones), added `ShipmentDocumentService` + `Shipments/Index.tsx` & `Shipments/Show.tsx`, and verified 27 Document Engine templates (honest draft vs official external distinction).
- **Work Package B (Phase 3.5–3.7):** Added `2026_12_22_000004` + `ProcurementService`, `LandedCostService`, `ProcurementController`, and `Procurement/Index.tsx` (requisitions, POs with maker-checker approval, partial GRNs with over-receipt guard, import orders + duty components, and exact `BigDecimal` landed cost allocation with remainder reconciliation).
- **Work Package C (Phase 3.8–3.10):** Added `2026_12_22_000005` + `InventoryService`, `InventoryController`, and `Inventory/Index.tsx` (warehouses, locations, PostgreSQL `trg_immutable_stock_movements` immutability trigger, idempotent receipts, QC-hold & negative-stock guards, FEFO/FIFO picking, and valuation logs).
- **Work Package D (Phase 3.11–3.12):** Added `2026_12_22_000006` + `QualityAndProcessingService`, `QualityController`, and `Quality/Index.tsx` (configurable quality parameters, COA inspections, quarantine/release inventory updates, and cleaning/grading/packing with yield/wastage & parent-child batch traceability).
- **Work Package E & F (Phase 3.13–3.20):** Added `OperationsReportController`, `OperationalReminderService`, `Operations/Reports.tsx`, `Phase3DemoSeeder.php`, and `docs/PHASE_3_VERIFICATION_REPORT.md`.
- **Verified Results:** Pint (`128 files PASS`), PHPStan Level 6 (`0 errors`), Pest (`45 passed, 451 assertions`), `tsc --noEmit` (`0 errors`), ESLint (`0 errors`), Vite build (`3.82s`), `composer audit` (0), `npm audit` (0), and Playwright + `axe-core` (`0` serious/critical violations, `0` console/page errors).

### Added & Verified (Phase 1.1 Foundation Completion & Local-First Strategy) - 2026-12-21
- Recorded local-first development strategy (`ADR-011`) across `AGENTS.md`, `docs/ARCHITECTURE_DECISIONS.md`, `ROADMAP.md` (added Phase 1.1 and Phase 6), `PROJECT_STATUS.md`, and `README.md` (all localhost URLs, ports, and start/stop/restart commands).
- Added migration `2026_12_21_000007_add_multi_tenant_switcher_and_session_helpers.php` (`user_sessions`, `fn_list_user_tenants`, `fn_find_invitation_by_token`).
- Added `config/mail.php`, `TransactionalLinkMail`, and real Mailpit-verified email verification, password reset (revokes prior sessions), and organization invitations.
- Added `PermissionChecker`, `BranchController` (enforcing `branches.max`), `TeamController` (invites + member suspend/reactivate), `RoleController` (custom roles + privilege-escalation block), `WorkspaceController` (server-verified tenant switch), `SecurityController` (session list/revocation + login history), and `SupportAccessController` (tenant approve/revoke + live admin organizations/subscriptions/plan editor/audit logs).
- Fixed `axe-core` `target-size` on `Settings/Roles.tsx` (`min-h-[32px]` padded checkboxes) and silenced `/favicon.ico` 404 via Nginx `204`.
- **Verified Results:** Pint (72 files PASS), PHPStan Level 6 (`32/32`, 0 errors), Pest (`29 passed, 184 assertions`), `typecheck` (0 errors), ESLint (0 errors), `vite build` (`3.53s`), Mailpit API confirmed real verification email delivery, and Playwright + `axe-core` (`0` violations across 16 runs, `0` overflows across 19 checks, `0` page errors).

### Verified & Hardened (Phase 1 Runtime Verification) - 2026-12-21
- Added `docs/PHASE_1_VERIFICATION_REPORT.md` and real UI verification screenshots under `docs/screenshots/`.
- Fixed `docker-compose.yml` env loading (`.env` across `app`/`horizon`/`scheduler`), `pdf-worker` internal network wiring, and replaced discontinued `minio/minio:latest` with `cgr.dev/chainguard/minio:latest`.
- Fixed `docker/postgres/init.sql` (`FOR ROLE apnaexim_migrator`) and non-root `storage`/`bootstrap/cache` ownership in `docker/php/Dockerfile`.
- Updated `composer.json` for Laravel 13.48 / PHP 8.4.29 compatibility (`brick/math ^0.14 || ^1.0`, `laravel/tinker ^3.0`, `pestphp/pest ^4.0`, `pestphp/pest-plugin-laravel ^4.1`) and locked 138 packages in `composer.lock`.
- Added `config/logging.php` (structured JSON), `config/view.php`, explicit `config/cors.php` allowlist (eliminated wildcard `*`), JSON `/health/live`, deduplicated Nginx headers, and `X-Robots-Tag: noindex, nofollow` on auth/admin/API routes.
- Fixed two critical PostgreSQL RLS bugs caught under restricted `apnaexim_app`: set tenant context during `AuthController::register()` before tenant-owned inserts, and added least-privilege `public.fn_resolve_user_membership(uuid, uuid)` (`SECURITY DEFINER`, `REVOKE ALL FROM PUBLIC`, `GRANT EXECUTE TO apnaexim_app`).
- Fixed `App\Models\User` strict-mode defaults, added `Branch` model using `BelongsToTenant`, added `force="true"` to `phpunit.xml` env entries, and formatted 10 files with Pint.
- Upgraded `zod` to `^4.6.7` resolving HIGH CVE `GHSA-mrhx-c7xc-m3w5` (`npm audit --audit-level=high`: 0 vulnerabilities).
- Fixed `axe-core` findings (Search button accessible name in `AppShell.tsx`, disabled Inertia's invalid `role="bar"` progress bar) and added `public/favicon.svg`.
- Added `tests/Isolation/PostgresRlsIsolationTest.php`, `tests/Feature/ComprehensivePhase1Test.php`, and executable Playwright + `axe-core` suite `tests/E2E/verify-phase1.mjs`.
- **Verified Results:** Pint (61 files PASS), PHPStan Level 6 (0 errors), `composer audit` (0 advisories), Pest (`25 passed, 158 assertions`), `tsc --noEmit` (0 errors), ESLint (0 errors), `vite build` (7.20s), `npm audit` (0 high/crit), Playwright + `axe-core` (0 violations across 16 runs, 0 overflow across 19 viewport checks, 0 strict-CSP errors).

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
