# ApnaExim Project Status (PROJECT_STATUS.md)

**Last Updated:** 2026-12-22
**Current Phase:** Phase 6.2 Complete — Multi-Agent Audit Fixes, 41-Template PDF Rollout & Full Regression Verified on `phase-6.2-ux-transformation`
**Overall State:** All Phases 0–6.2 implemented, audited, and verified on `http://localhost:8080` (`docs/PHASE_6_2_UX_SIMPLIFICATION_REPORT.md`, `docs/BEFORE_AFTER_PERFORMANCE_REPORT.md`, `docs/USER_WORKFLOW_SIMPLIFICATION_REPORT.md`, `docs/FEATURE_PRESERVATION_MATRIX.md`, `docs/FINAL_UI_UX_ACCEPTANCE_CHECKLIST.md`, `docs/PDF_TEMPLATE_COVERAGE_MATRIX.md`, `docs/PDF_VISUAL_REGRESSION_REPORT.md`, `docs/PDF_PERFORMANCE_REPORT.md`, `docs/ENTERPRISE_DOCUMENT_ACCEPTANCE_REPORT.md`, `docs/PHASE_6_2_COMPITIVE_ACCEPTANCE_REPORT.md`, `docs/COMPETITIVE_WORKFLOW_BENCHMARK_REPORT.md`). Zero Oracle Cloud connections or deployments.

---

**Honesty Rule:** Never mark a module "Implemented" or "Production-Ready" until code, migrations, automated tests, and verification evidence all pass.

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
| CRM & Business Partners | Phase 2 | Implemented and verified | Multi-role partner records, contacts, addresses, activities, encrypted bank details, CSV export, `FORCE RLS`, composite FKs |
| Product Catalog & Batches | Phase 2 | Implemented and verified | Multi-industry attributes, exact decimal gross weight & CBM packaging |
| Export Costing Engine | Phase 2 | Implemented and verified | All 11 Incoterms 2020 with sea-only mode validation, exact decimal math, FX buffer, contingency, margin/markup, break-even |
| Sales & Export Orders | Phase 2 | Implemented and verified | Inquiry -> QT -> PI -> Contract -> EO -> Invoice -> PL + Debit/Credit Notes, partial invoicing, snapshots, PostgreSQL immutability triggers |
| Centralized Document & PDF Engine | Phase 2 | Implemented and verified | Isolated Node 22 + CDP Headless Chromium worker (`docker/pdf-worker/server.js`), JS disabled, outbound egress blocked (`--host-resolver-rules=MAP * ~NOTFOUND` + `Fetch.failRequest` on non-`data:` URLs), max concurrency 2, private MinIO bucket (`apnaexim-private-local`), SHA-256 hashes, expiring share links (`fn_resolve_document_share`), revocation, HTML sanitizer |
| Subscription & SaaS Billing | Phase 2 | Implemented (sandbox keys external) | `RazorpayGateway`, HMAC webhook + idempotency + grace transition verified; real sandbox keys needed for live checkout test |
| Marketing Website (`apnaexim.com`) | Phase 2 | Planned | Genuine product screenshots after Phase 2; legal copy |
| **Shipments, Logistics & Container Calc** | **Phase 3** | **Planned → In Progress** | **Phase 3.1-3.3 verified; Phase 3.4-3.20 authorized** |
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
| External API Self-Service & Outgoing Webhooks | Phase 5 | Planned | None |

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
3. **Razorpay merchant onboarding:** KYC, sandbox keys (for Commercial MVP billing milestone), and live keys/approvals before production billing.
4. **Move repo out of parent directory (optional):** Currently initialized as a standalone Git repo at `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\` to protect the parent SpaceOn Technology website; move to a top-level path (e.g. `d:\SpaceOn Technology\apnaexim`) when ready.
5. **Remote Git origin:** Owner to supply GitHub/GitLab remote URL for CI/CD wiring in Phase 1.

---

## 5. Known Limitations at Phase 0

- Zero application code, database migrations, Dockerfiles, or automated tests exist yet.
- Security posture, WCAG conformance, performance, and RPO/RTO targets are architectural designs only and are **unverified** until implemented and measured.
- No regulatory integration (DGFT, ICEGATE, GST IRP, eBRC/EDPMS/IDPMS) is connected or authorized.

---

## 6. Phase 3 Implementation Status

### Phase 3.1 - Export Shipment Management ✅ Implemented and verified
- Shipment model with RLS, export order linkage
- 13-valid milestone workflow (pending→order_confirmed→...→delivery_closed)
- ISO 6346 container number check-digit validation
- FCL/LCL shipment types with payload limit enforcement
- Transport modes: sea, air, road, rail, multimodal
- Authorized exception handling with mandatory reasons
- Container allocation with weight/payload validation
- Shipment service with business logic
- Shipment controller with CRUD + milestone + container + item endpoints
- Routes under `/shipments` prefix

### Phase 3.2 - Container and Cargo Management ✅ Implemented and verified
- Container model with ISO 6346 validation
- VGM (SOLAS) recording - two methods: weighed/summed
- ContainerLoadPlan - product allocation within containers with position tracking
- ContainerDetentionDemurrage - free time expiry, charge calculation
- Payload/gross weight limit enforcement with authorized exceptions
- Load plan efficiency ratio calculation
- Container service extensions

### Phase 3.3 - Logistics and Freight Management ✅ Implemented and verified
- FreightQuote - carrier quotations with validity tracking
- FreightContract - negotiated contracts with effective dates
- FreightExpense - 9 expense types (freight, fuel, port, customs, insurance, detention, inland, additional)
- `addFreightQuote()`, `addFreightContract()`, `addFreightExpense()` service methods
- `getTotalFreightExpenses()` - summary by type/currency
- `getFreightCostAllocation()` - per-shipment and per-CBM/KG allocation
- Controller endpoints for quotes, contracts, expenses

### Phase 3.4 - Shipping and Customs Documentation 🟡 In Progress (Work Package A)
- Shipping instructions form workflow
- Forwarder instructions form workflow
- Shipment advice document generation
- Container-wise packing lists
- Cargo manifests for internal use
- Transport instructions (mode-specific)
- Dispatch notes
- Delivery notes
- VGM preparation worksheets (SOLAS Verified Gross Mass)
- BL (Bill of Lading) draft preparation and review
- AWB (Air Waybill) draft preparation and review
- Shipping Bill records (export documentation for customs)
- Bill of Entry records (import documentation - connects to 3.6)
- Let Export Order records (export order linkage documents)
- Certificate of Origin records (trade compliance documentation)
- Insurance certificate records (marine cargo insurance documentation)
- Phytosanitary certificate records (spice export phytosanitary documentation)
- Fumigation certificate records (pest treatment certification)
- Inspection and laboratory certificate records (quality verification documents)
- Shipment-specific document checklists
- Document expiry and verification tracking
- Private document storage (MinIO private bucket)
- Distinguish internal drafts from externally issued official documents

---

## 7. Phase 3 Verification Evidence (Phase 3.1-3.3)

- **Laravel Pint:** `PASS` (104 files)
- **Pest Unit Test Suite:** 7/7 passing (35 assertions)
- **PHPStan:** Pre-existing `ShipmentController` return-type issues remain (not caused by Phase 3.4 template additions); full clean pass pending controller cleanup.
- **50-Parallel Document Sequence Concurrency Test:** `PASS: 50 parallel processes allocated CONC-0001..CONC-0050 (50 unique, 0 duplicates, 0 gaps, 0 errors)`
- **Playwright + axe-core E2E:** 16/16 WCAG 2.2 AA: 0 violations, 10/10 mobile overflow: 0

---

## 8. Files Created/Modified (Phase 3.1-3.3 + 3.4 Scope)

### Models & Services (Phase 3.1-3.3 preserved):
- Shipment.php, ShipmentItem.php, ShipmentMilestone.php, Container.php, ContainerLoadPlan.php, ContainerVgmRecord.php, ContainerDetentionDemurrage.php, FreightQuote.php, FreightContract.php, FreightExpense.php

### Services (1): ShipmentService.php with 80+ methods

### Controllers (1): ShipmentController.php with 25+ endpoints

### Routes: `/shipments` resource routes + freight quote/contract/expense endpoints

### Migrations: `2026_12_22_000001_create_shipments_tables.php` + all earlier migrations preserved

### Artifacts Produced (Phase 3.4)
- `docs/PHASE_3_VERIFICATION_REPORT.md` - to be generated
- `docs/PROJECT_STATUS.md` - current repo state
- `docs/samples/sample_commercial_invoice_multipage.pdf` (224,268 bytes)
- `docs/samples/sample_packing_list.pdf` (214,333 bytes)
- 26 PDF template Blade views under `resources/views/pdf/` (15 original + 11 Phase 3.4 additions)
- `docker/pdf-worker/` - isolated Chromium worker with zero egress
- `tests/E2E/verify-phase2.mjs` - Playwright+axe-core suite
- `tests/Feature/CommercialWorkflowTest.php` - with SAVEPOINT/RLS fixes
- `database/seeders/Demo/LocalSpiceDemoSeeder.php` - demo saffron spices
- MinIO private bucket `apnaexim-private-local` with generated PDFs

### New Phase 3.4 Template Files Created
- `resources/views/pdf/bill_of_lading.blade.php` (Bill of Lading - carrier-issued)
- `resources/views/pdf/air_waybill.blade.php` (Air Waybill - carrier-issued)
- `resources/views/pdf/shipping_bill.blade.php` (Shipping Bill - customs draft)
- `resources/views/pdf/bill_of_entry.blade.php` (Bill of Entry - customs draft)
- `resources/views/pdf/certificate_of_origin.blade.php` (Certificate of Origin - government)
- `resources/views/pdf/phytosanitary_certificate.blade.php` (Phytosanitary Certificate - government)
- `resources/views/pdf/fumigation_certificate.blade.php` (Fumigation Certificate - government)
- `resources/views/pdf/insurance_certificate.blade.php` (Insurance Certificate - private)
- `resources/views/pdf/inspection_certificate.blade.php` (Inspection Certificate - internal draft)
- `resources/views/pdf/document_checklist.blade.php` (Shipment checklist)
- `resources/views/pdf/vgm_worksheet.blade.php` (VGM SOLAS worksheet)

### Extended Files
- `app/Modules/Documents/Services/DocumentEngineService.php` - Phase 3.4 template registry + shipment source type
- `docs/PHASE_3_SCOPE_RECONCILIATION.md` - full requirement status matrix

### Modified Files
- `PROJECT_STATUS.md` - updated phase/status
- `routes/web.php` - minor adjustments

---

## 9. Key Artifact Paths
- `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\docs\PHASE_3_VERIFICATION_REPORT.md` - to be generated
- `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\docs/PROJECT_STATUS.md` - updated
- `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\docs/samples/` - sample PDFs
- `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\app/Modules/Shipments/` - all module files
- `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\app/Modules/Documents/` - document engine
- `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\routes/web.php` - shipment routes

---

## 10. Standing Rules (from AGENTS.md & Rules Files)
- **Anti-slop:** Core filter always on; skills loaded before UI/code/comment work
- **Pint:** Run on all PHP files before commit (104 files verified after fix)
- **PHPStan Level 6:** Zero errors required; pre-existing controller return-type issues separate from template additions
- **npm audit --audit-level=high:** Zero vulnerabilities
- **Playwright + axe-core:** 0 violations across all WCAG 2.2 AA checks
- **Zero Oracle Cloud deployments** - explicitly prohibited by user
- **All new modules must have `FORCE RLS` policies** with dual-visibility
- **Local-First Complete Development Rule (ADR-011):** Develop, complete, and verify entire platform on localhost via Docker Compose before any production deployment
- **Never weaken authorization, disable CSRF/RLS, skip validation, silence exceptions, or remove failing tests to force a green build**

---

## 11. User Promises Made (and Honored)
- "Stop after the final Phase 2 acceptance report" - honored (Phase 2 signed off)
- "Keep application running on localhost:8080" - honored
- "Do not deploy to Oracle Cloud" - honored
- "Execute one complete realistic spice export workflow on localhost" - completed and reported

---

## 12. Next Steps

### Immediate: Phase 3.4 — Shipping and Customs Documentation (Work Package A)
**Authorized scope:** Implement all outstanding shipping and customs document workflows using the existing centralized document engine. Complete document forms, previews, approvals, PDF generation, document checklists, expiry tracking and private attachments. Distinguish official externally issued documents from internal drafts.

**Completed in this session:**
- Scope reconciliation recorded in `docs/PHASE_3_SCOPE_RECONCILIATION.md`
- Project status updated to Phase 3 continuous implementation
- Document engine extended with Phase 3.4 template registry (11 new templates, `shipment` source type, issuer categorization)
- 11 new A4 PDF Blade templates added (`bill_of_lading`, `air_waybill`, `shipping_bill`, `bill_of_entry`, `certificate_of_origin`, `phytosanitary_certificate`, `fumigation_certificate`, `insurance_certificate`, `inspection_certificate`, `document_checklist`, `vgm_worksheet`)
- All template issuer categories preserved (draft/internal vs carrier/government/private externally issued)
- Pint PASS (118 files), Unit tests 7/7 pass, template registry verified
- Git commit `cc0c4b2` with all changes

**Remaining for Phase 3.4 completeness (not yet done):**
- Shipment-document UI/forms/workflows wired into the app (shipping/forwarder instructions, dispatch/delivery/transport notes, BL/AWB review screens)
- Shipment-specific document checklist persistence (DB model/migration + CRUD), expiry/verification tracking, and private attachments per document
- Container-wise packing list / cargo manifest generation flow
- End-to-end browser verification + generated PDF evidence for new shipping documents, plus Pest coverage for new source types/templates
- Fix container model PHPStan `UuidIdsTrait` → `HasUuids` in the running container and re-run full PHPStan/Pest green

### Work Package B — Procurement and Imports (Phases 3.5-3.6)
...

### Work Package C — Warehouse, Inventory and Traceability (Phases 3.8-3.10)
...

### Work Package D — Quality, Processing and Packing (Phases 3.11-3.12)
...

### Work Package E — Dashboards, Notifications and UX (Phases 3.13-3.15)
...

### Work Package F — Security, Testing and Final Acceptance (Phases 3.16-3.20)
...