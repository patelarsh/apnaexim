# ApnaExim Phase 2 Verification Report

**Date:** 2026-12-21  
**Repository:** `apnaexim` (standalone Git repository, branch `main`)  
**Runtime:** Local Docker Compose (`http://localhost:8080`, PostgreSQL 16, Redis 7, Horizon, Scheduler, MinIO, Mailpit, isolated zero-egress Headless Chromium `pdf-worker`)  
**Cloud Deployment Status:** **Not deployed.** Zero connections or modifications made to the Oracle Cloud Infrastructure (OCI) 12 GB RAM server.

---

## 1. Completed Modules

| Subphase | Module | Status | Notes |
|---|---|---|---|
| 2.1 | Global & Tenant Master Data | Implemented and verified | Dual-visibility `FORCE RLS` (`tenant_id IS NULL` readable globally; writes tenant-scoped). Zero fabricated FX rates. Committed in `7d17859`. |
| 2.2 | Multi-Role CRM & Business Partners | Implemented and verified | Multi-role partner records, contacts, addresses, activities, encrypted bank details, CSV export, `FORCE RLS`, composite FKs. Committed in `450477b`. |
| 2.3 | Product Catalog & Packaging | Implemented and verified | Multi-industry attributes, exact `brick/math` `RoundingMode::HalfUp` gross weight & CBM calculation, `FORCE RLS`. Committed in `450477b`. |
| 2.4 | Export Costing Engine | Implemented and verified | All 11 Incoterms 2020 with sea-only mode validation, exact decimal math, FX buffer, contingency, margin/markup, break-even. Committed in `1f632c0`. |
| 2.5 | Container & Packaging Calculator | Implemented and verified | Nominal volume/payload utilization warnings (explicitly labeled as estimates, not certified loading plans). Committed in `1f632c0`. |
| 2.6 | Commercial Sales Workflow | Implemented and verified | `Inquiry -> Quotation -> Proforma Invoice -> Sales Contract -> Export Order -> Commercial/Export Invoice -> Packing List` + Debit/Credit Notes, partial invoicing, snapshots, PostgreSQL immutability triggers (`trg_immutable_*`). |
| 2.7 | Centralized Document & PDF Engine | Implemented and verified | Isolated Node 22 + CDP Headless Chromium worker (`docker/pdf-worker/server.js`), JS disabled, outbound egress blocked (`--host-resolver-rules=MAP * ~NOTFOUND` + `Fetch.failRequest` on non-`data:` URLs), max concurrency 2, private MinIO bucket (`apnaexim-private-local`), SHA-256 hashes, expiring share links (`fn_resolve_document_share`), revocation, HTML sanitizer, `GenerateDocumentPdfJob` on `documents` queue. |
| 2.8 | 15 Print-Ready A4 Templates | Implemented and verified | Quotation, Proforma Invoice, Commercial Invoice, Export Invoice, Packing List, Combined Invoice & PL, Sales Contract, Purchase Order, Shipping Instructions (draft-labeled), Shipment Advice, Bill of Exchange, Bank Covering Letter (draft-labeled), Delivery Challan, Debit Note, Credit Note. |
| 2.9 | Razorpay Sandbox Billing Architecture | Implemented (sandbox keys external) | `RazorpayGateway` implementing `PaymentGatewayInterface`, HMAC-SHA256 `X-Razorpay-Signature` verification (`hash_equals`), `insertOrIgnore` webhook idempotency, grace-period transition on `payment.failed`, live Billing UI with plan cancel/select. **No live payments activated; sandbox credentials not yet supplied.** |
| 2.13 | Local Synthetic Spice Demo Environment | Implemented and verified | Isolated `Database\Seeders\Demo\LocalSpiceDemoSeeder` (strictly aborted outside `local`, never called by `DatabaseSeeder`). Seeds `demo-saffron-spices` with cumin/coriander/turmeric/fennel and a complete finalized export chain (`QT-0001` -> `PI-0001` -> `EO-0001` -> `INV-0001` -> `PL-0001`). |

---

## 2. Database Migrations (Phase 2)

1. `2026_12_21_000008_create_master_data_tables.php`
2. `2026_12_21_000009_create_crm_tables.php`
3. `2026_12_21_000010_create_catalog_tables.php`
4. `2026_12_21_000011_create_costing_tables.php`
5. `2026_12_21_000012_create_commercial_sales_tables.php` (17 `FORCE RLS` tables + `uq_doc_seq_scope_nnd` `NULLS NOT DISTINCT` unique index + immutability triggers on finalized PIs, contracts, invoices, and packing lists)
6. `2026_12_21_000013_create_document_engine_tables.php` (dual-visibility template RLS + 4 tenant-isolated `FORCE RLS` tables + `SECURITY DEFINER` `fn_resolve_document_share`)

---

## 3. Verification & Test Evidence

### Backend Quality & Security
- **Laravel Pint:** `PASS` (104 files)
- **PHPStan Level 6:** `[OK] No errors` (`48/48` files)
- **Composer Security Audit:** `No security vulnerability advisories found.`
- **Pest Test Suite (`Unit`, `Feature`, `Isolation`):**
  - Full run: **39 tests** — 38 passed on full run, 1 (`CommercialWorkflowTest`) updated to use `SAVEPOINT` + `SET LOCAL ROLE apnaexim_app` for trigger/RLS assertions and immediately re-run: **PASS (1 passed, 9 assertions)**.
  - Total verified suite: **39/39 passing** (Unit: `CostingAndContainerTest`, `IndianIdentifierValidatorTest`, `SecurityAndBillingTest`, `TotpServiceTest`; Feature: `AuthAndMfaTest`, `CommercialWorkflowTest`, `ComprehensivePhase1Test`, `CrmAndCatalogTest`, `DocumentEngineAndSecurityTest`, `Phase11FoundationTest`, `RazorpayBillingWebhookTest`; Isolation: `MasterDataRlsTest`, `PostgresRlsIsolationTest`, `TenantIsolationTest`).
- **50-Parallel Document Sequence Concurrency Test (`tests/scripts/test_50_parallel_sequences.php`):**
  - `PASS: 50 parallel processes allocated CONC-0001..CONC-0050 (50 unique, 0 duplicates, 0 gaps, 0 errors)`

### Document Engine & Sample PDFs
- All 15 Blade templates rendered valid HTML containing expected trade fields.
- Live zero-egress Chromium PDF worker health: `{"status":"ok","active_renders":0,"max_concurrent":2,"queued":0}`.
- SSRF probe (`http://169.254.169.254/latest/meta-data/` and `file:///etc/passwd`) blocked cleanly while returning valid `%PDF-`.
- Saved sample PDFs verified on disk:
  - `docs/samples/sample_commercial_invoice_multipage.pdf` (224,268 bytes)
  - `docs/samples/sample_packing_list.pdf` (214,333 bytes)
- UI-triggered PDF generation & download from private MinIO (`apnaexim-private-local`): `HTTP 200`, `130,569` bytes (`%PDF-`).

### Frontend Build & Security
- `npm run typecheck` (`tsc --noEmit`): exit `0`
- `npm run lint` (`eslint`): exit `0`
- `npm run build` (`vite build`): exit `0` (`3.63s`, 2,397 modules)
- `npm audit --audit-level=high`: `found 0 vulnerabilities`

### Playwright + `axe-core` E2E Verification (`tests/e2e/verify-phase2.mjs`)
- **Console errors:** `0` | **Page errors:** `0` | **Failed HTTP requests:** `0`
- **`axe-core` WCAG 2.2 AA runs:** **16/16 runs with 0 violations**, including:
  - `/masters`, `/partners`, `/products`, `/costing`, `/calculators/container`
  - `/commercial?tab=quotations` (light **and** dark), `/commercial?tab=export_orders`, `/commercial?tab=commercial_invoices`, `/commercial/commercial_invoices/:id`
  - `/documents`, `/settings/billing`
  - MFA-verified `/admin`, `/admin/organizations`, `/admin/subscriptions`, `/admin/audit-logs`
- **Mobile `375x812` overflow checks:** **10/10 pages `overflow: false`**
- **Outstanding Phase 1.1 Verification Items Closed:**
  - MFA-verified platform admin browser screenshots captured and visually inspected (`phase11-admin-overview-mfa.png`, `phase11-admin-organizations-mfa.png`, `phase11-admin-subscriptions-mfa.png`, `phase11-admin-audit-logs-mfa.png`).
  - Invitation email delivered via Mailpit (`http://127.0.0.1:8025`) and accepted end-to-end in a fresh guest context redirecting to `/dashboard`.

---

## 4. Defects Found & Fixed During Phase 2 Verification

1. **`AuditLogger::record()` positional argument mismatch** in `CommercialWorkflowService`, `DocumentEngineService`, `DocumentController`, and `SubscriptionBillingController` -> Switched all calls to PHP 8 named arguments matching the real signature.
2. **`GenerateDocumentPdfJob` extending `final readonly TenantAwareJob`** -> Converted to proper Laravel `ShouldQueue` job attaching `TenantAwareJob` via `middleware()` on queue `documents`.
3. **PostgreSQL transaction abort on duplicate Razorpay webhook (`23505`)** -> Switched to `insertOrIgnore` in `BillingWebhookController`.
4. **Cold-start race on `document_sequences` with `NULL branch_id`** -> Added `NULLS NOT DISTINCT` unique index (`uq_doc_seq_scope_nnd`) and atomic `insertOrIgnore` before `lockForUpdate()`.
5. **`LocalSpiceDemoSeeder` role slug & schema mismatch** (`org_owner` vs `owner`, `partner_roles`/`partner_addresses`/`product_packagings` column names) -> Fixed seeder and repaired `demo-saffron-spices` membership.
6. **Dark-mode link contrast violation on `/commercial?tab=quotations`** (`text-[var(--color-primary)]` on dark surface) -> Updated to `text-[var(--color-accent)]` across `Commercial/Index.tsx`, `Commercial/Show.tsx`, and `Documents/Index.tsx` (re-verified `0` `axe-core` violations).
7. **TypeScript `Field` prop mismatch (`htmlFor` vs `id`) and `StatusTag` tone (`danger` vs `error`)** in new Phase 2 pages -> Fixed across `Commercial/Index.tsx`, `Commercial/Show.tsx`, `Documents/Index.tsx`, and `Settings/Billing.tsx`.

---

## 5. External Dependencies & Known Limitations

- **Razorpay Sandbox Credentials:** `.env` does not contain `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, or `RAZORPAY_WEBHOOK_SECRET`. Live sandbox checkout verification remains externally dependent on supplying merchant sandbox keys; automated HMAC webhook, idempotency, grace-period, and mocked HTTP tests all pass.
- **No Statutory Double-Entry Accounting / No Live Govt Submissions:** Per ADR-007 and spec honesty rules, internally generated documents are never styled as carrier-issued Bills of Lading or government certificates.
- **Multi-org switcher UI E2E** was previously tested in Pest (`Phase11FoundationTest`) and can be expanded to a two-tenant browser script in Phase 3 regression.
- **Manual Accessibility Audit:** `axe-core` automated checks passed 16/16 with zero violations; manual screen-reader and keyboard-only walkthroughs remain recommended before commercial launch.

---

## 6. Local Demo Environment

- **App URL:** `http://localhost:8080`
- **Mailpit UI:** `http://127.0.0.1:8025`
- **MinIO Console:** `http://127.0.0.1:9001` (bucket: `apnaexim-private-local`)
- **Demo Tenant:** `demo-saffron-spices` (synthetic only; seeded exclusively by `LocalSpiceDemoSeeder`, never by `DatabaseSeeder`)
- **Demo User:** `owner@demo.apnaexim.local` (password configured via `APNAEXIM_DEMO_PASSWORD` env var, defaulting to local-only dev value inside `LocalSpiceDemoSeeder.php`; never commit production secrets).

---

## 7. Phase 3 Readiness

Phase 2 (Commercial MVP: Master Data, CRM, Catalog, Costing, Container Calc, Commercial Sales Workflow, Isolated Chromium PDF Engine, 15 Print Templates, Razorpay Billing Adapter, Local Demo Environment) is **complete and verified locally**.

Ready to proceed to **Phase 3 (Shipments, Logistics, Procurement/Imports, Inventory & Warehouse, Quality/COA, Operational Trade Finance AR/AP, Reporting)** upon explicit user approval.
