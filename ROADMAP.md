# ApnaExim Delivery Roadmap & Acceptance Criteria (ROADMAP.md)

**Strategy:** Incremental vertical delivery, India-first commercial SaaS. Each phase must be functional, tested, secure, and deployable to `staging` before the next phase begins.  
**Commercial Priority Order (ADR-009):** (1) Secure multi-tenancy, (2) Enterprise UI/UX, (3) Export documentation, (4) Export costing, (5) Commercial order management, (6) Subscription billing, (7) Shipment management, (8) Compliance workflows, (9) Operational finance, (10) Advanced ERP and automation.  
**Pull-Forward Rule:** Billing architecture, mandatory security verification, and deployment readiness are pulled forward **before onboarding customers**.  
**Status:** Phases 0–6.2 Complete on Localhost (`phase-6.2-ux-transformation`); Awaiting Owner Acceptance & Phase 7 Authorization

---

## 1. Phase Dependency Graph

```mermaid
flowchart LR
    P0["Phase 0\nArchitecture & Planning"] --> P1["Phase 1\nFoundation & Tenancy"]
    P1 --> P2["Phase 2\nCommercial MVP & Billing"]
    P2 --> P3["Phase 3\nOperational ERP"]
    P3 --> P4["Phase 4\nCompliance & Integrations"]
    P4 --> P5["Phase 5\nEnterprise & AI Automation"]
    P4 --> Launch["Pre-Launch Security,\nLegal & DR Gate"]
    P5 --> Launch
```

---

## 2. Phase Breakdown and Measurable Exit Criteria

### Phase 0: Architecture and Project Planning (Approved 2026-12-21)
- **Deliverables:** `AGENTS.md`, `ARCHITECTURE.md`, `DATABASE.md`, `SECURITY.md`, `PERMISSIONS.md`, `DESIGN_SYSTEM.md`, `API.md`, `ROADMAP.md`, `PROJECT_STATUS.md`, `CHANGELOG.md`, `docs/MASTER_SPEC.md` (verbatim 41-section spec), and `docs/ARCHITECTURE_DECISIONS.md` (ADRs + traceability matrix).
- **Exit Criteria:** MET. All 7 approved architecture decisions recorded, standalone `apnaexim` Git repo initialized, and no paid cloud infrastructure provisioned.

### Phase 1: Foundation
- **Scope:**
  - Docker Compose local stack (`app`, `nginx`, `postgres`, `redis`, `horizon`, `scheduler`, `pdf-worker`, `minio`, `mailpit`), GitHub Actions CI (Pint, PHPStan, Pest, `tsc`, ESLint, build, dependency audits).
  - Core Laravel + React + TypeScript + Inertia + Tailwind + shadcn/ui setup implementing `DESIGN_SYSTEM.md` tokens (light + dark themes).
  - Tenancy core: `tenants`, `organizations`, `branches`, `legal_entities`, `financial_years`, `document_sequences`, Postgres roles (`apnaexim_migrator` vs `apnaexim_app`), RLS policies, `TenantContext`, `TenantCache`, `TenantAwareJob`.
  - Identity & Auth: registration, email verification, login, password reset, Argon2id, invitations, TOTP MFA + recovery codes, device/session management, login events, rate limiting.
  - Access Control: 5 platform roles, 14 org roles, custom role builder, module/action permissions, server-side Policies, audit log writer (append-only).
  - Guided Organization Onboarding wizard (format validation for GSTIN/IEC/PAN/CIN/AD code without falsely claiming government verification).
  - Application shell (`AppShell`, `AdminShell`), global search stub wired to real data, company/branch switcher, FY selector, theme toggle, notification drawer, skeleton/empty/error states.
  - Subscription Architecture (ADR-006): configurable plans, feature entitlements, usage limits, subscription lifecycle models, and `PaymentGatewayInterface` decoupling payment processing from the billing domain (no hardcoded pricing/limits, no live payment processing yet).
  - Super Admin foundation (`admin.apnaexim.com`, mandatory MFA, org list, health check, audit log viewer, consented `support_access_grants` workflow).
- **Measurable Exit Criteria:**
  - Clean `docker compose up` boots all services; `migrate:fresh --seed` succeeds cleanly.
  - `tests/Isolation/*` passes 100% for all Phase 1 entities (cross-tenant read/write/delete/cache/job blocked).
  - Platform admin login rejected without TOTP MFA.
  - Playwright checks verify light + dark themes, keyboard navigation, focus rings, zero console errors, zero horizontal overflow across 375px / 768px / 1280px / 1440px.
  - CI pipeline green with zero Critical/High dependency vulnerabilities.

### Phase 1.1: Foundation Completion (Current)
- **Scope:** Email verification and password reset via Mailpit SMTP; organization invitations and user management CRUD; multi-organization switcher (`fn_list_user_tenants` `SECURITY DEFINER` lookup); custom role builder and permission matrix UI (privilege-escalation protected); branch CRUD enforcing `branches.max` entitlement; session/device management and login history UI; end-to-end support access consent workflow (admin request -> tenant approve/deny/revoke); live Super Admin portal pages (`organizations`, `subscriptions` + configurable plan pricing/limit editor, `audit-logs`, `health`); MFA-verified admin browser verification.
- **Exit Criteria:**
  - Real emails delivered to local Mailpit (`http://127.0.0.1:8025`) for verification, password reset, and invitations.
  - Tenant isolation, privilege-escalation rejection, entitlement limit enforcement (`branches.max`), and session revocation pass in Pest.
  - Playwright + `axe-core` pass across all app and MFA-verified admin pages with 0 violations and 0 overflow.

### Phase 2: Commercial MVP
- **Scope:**
  - Core Master Data (countries, currencies, FX rates, ports, airports, ICDs, UOMs, HS/ITC-HS/HSN, packaging, containers, Incoterms 2020, payment terms, tax rates, doc types).
  - CRM & Partners (leads, pipeline, inquiries, buyers, suppliers, consignees, contacts, addresses, duplicate detection, CSV/XLSX import/export).
  - Product & Catalog management (specs, grades, weights/dimensions, batches/lots, media/TDS uploads through quarantine pipeline).
  - Export Costing & Pricing engine (all cost buckets, Incoterms 2020 transport-mode matrix, per kg/MT/carton/unit/container, sensitivity, FX buffer, decimal arithmetic).
  - Sales & Export Order lifecycle (`Quotation -> PI -> Contract -> Export Order -> Commercial Invoice -> Packing List -> Credit/Debit Note`, partial/split shipments prep, amendments).
  - Centralized Document Generation Engine (dynamic templates, org branding, versioning, immutability triggers, concurrent `SELECT ... FOR UPDATE` numbering, isolated Chromium A4/Letter PDF rendering, QR verification endpoint with limited disclosure, bundles).
  - Subscription & SaaS Billing (configurable plans, limits/entitlements, monthly/annual, trial, grace/read-only policy, coupons, GST invoicing, Razorpay integration in test mode, idempotent webhook handler).
  - Customer Operational Dashboard powered strictly by real database records (zero placeholder stats).
  - Public Marketing Website core pages (`apnaexim.com`) with genuine product screenshots after Phase 2 UI completion, SEO metadata, sitemap, robots, legal policy drafts.
- **Measurable Exit Criteria:**
  - Concurrency test firing 50 parallel invoice finalizations produces zero duplicate or skipped sequence numbers.
  - Finalized invoice update/delete rejected at both Policy and DB trigger levels.
  - PDF worker egress test confirms blocked outbound network and blocked SSRF probes; generated A4/Letter multi-page PDFs render repeating headers without clipping.
  - Duplicate Razorpay webhook replay test processes exactly once (`200`, single invoice/payment row).
  - Financial rounding test suite verifies `bcmath`/`brick/math` precision across USD/EUR/INR conversions.
  - Subscription expiration/grace test enforces `423 SUBSCRIPTION_READ_ONLY` while allowing billing and data export.

### Phase 3: Operational ERP — **ACCEPTED (2026-12-21)**
- **Verification:** `docs/PHASE_3_VERIFICATION_REPORT.md` (45/45 Pest tests, 0 PHPStan L6 errors, Pint 128 files PASS, `axe-core` 0 serious/critical violations, `Phase3DemoSeeder` export/import/traceability verified).
- **Scope:**
  - Shipment & Logistics management (sea/air/road/rail/multimodal/courier, multi-container, milestones, delay alerts, doc readiness checklist, manual vs carrier-verified flag).
  - Container & Packaging Calculator (CBM, palletization, volumetric & chargeable air weight, container utilization with payload warnings).
  - Import & Purchase management (RFQs, supplier quote comparison, POs, import orders, supplier invoices, Bill of Entry prep, duty/IGST records, demurrage/detention, landed cost allocation by qty/weight/volume/value, returns).
  - Inventory & Warehouse management (multi-warehouse, immutable `inventory_movements`, FIFO/FEFO/WAC valuation, reservations, GRNs, transfers, adjustments, pick lists, reconciliation, negative-stock guard).
  - Quality management (product specs, inspection plans, samples, lab records, COAs, NCRs, CAPA, batch release; agri/spice parameter templates without fabricated values).
  - Finance & International Payments (ADR-007): comprehensive **operational trade finance** first (AR/AP, customer/supplier ledgers, bank accounts, advances, partial payments, allocations, credit/debit notes, LC tracker + expiry alerts, eBRC realization records, expenses, FX G/L, shipment/order profitability, aging/cash flow, reconciliation) plus **Tally and Zoho Books** integration priority. Double-entry statutory GL deferred behind nullable `journal_entry_id` hooks and domain events (never marketed as full statutory accounting until implemented, tested, and reviewed).
  - Reports & Analytics (sales, logistics, finance, inventory, compliance reports with saved views, PDF/XLSX export, scheduled delivery).
- **Measurable Exit Criteria:**
  - Stock ledger reconciliation test confirms `SUM(inventory_movements) == stock_balances.on_hand_qty` across concurrent receipts, reservations, transfers, and issues.
  - Unbalanced journal entry rejected atomically once deferred GL is enabled; operational ledger/allocation reconciliation tests verify `SUM(allocations) <= payment.amount` and accurate AR/AP/FX/profitability calculations.
  - Landed cost allocation test confirms allocated total equals source duty + freight + charges within 0.01 rounding tolerance with deterministic residual assignment.
  - Partial/split shipment test links accurately to export orders, invoices, packing lists, and remaining open quantities.
  - Staging load test executed with synthetic multi-tenant dataset; actual p95 latencies and query counts recorded (N+1 checks clean).

### Phase 4: Operational Finance, International Trade Payments, Indian EXIM Compliance & Reporting — **ACCEPTED (2026-12-21, Conditional on Manual A11y Walkthrough Before Launch)**
- **Scope:**
  - Configurable Indian Export-Import Compliance Engine (effective-dated rule catalog covering DGFT/IEC/LUT/RCMC/AD code/RoDTEP/Drawback/Advance Auth/EPCG/FSSAI/APEDA/Spices Board/Plant Quarantine/SCOMET checklists with source citations).
  - Compliance Calendar & multi-channel reminders (in-app, email, delivery status + retry history).
  - Certificate & Application Draft workflows clearly distinguishing exporter drafts vs official third-party certificates.
  - External Buyer & Supplier Portal (isolated partner access, expiring links, scoped record visibility).
  - Integration framework (encrypted credential vault, OAuth/validation, retry/rate-limit, logs, disconnect): Tally, Zoho Books, FX provider, shipping tracking provider, WhatsApp Business API, authorized GST GSP (only once credentials & legal authorization are obtained), DSC/eSign adapter.
  - DPDP/GDPR Governance UI (consent records, DSR export/correction/erasure workflows, retention policies, legal holds).
- **Measurable Exit Criteria:**
  - Every unconfigured/unapproved external integration shows a clearly disabled state with setup instructions (zero fake success responses).
  - Buyer/supplier portal isolation tests confirm zero access to costing, margins, internal notes, or other partners.
  - Qualified trade/compliance professional review completed and logged for all compliance rule templates and regulatory workflows.
  - Automated DB backup restore drill executed against `staging`; actual RPO and RTO measured against 1h / 4h targets.

### Phase 5: Enterprise Automation and Scale — **ACCEPTED (2026-12-21, Conditional on External Credentials & Legal/Compliance Sign-off)**
- **Scope:**
  - Advanced multi-step approval workflows & delegation rules.
  - Optional AI Assistance module (OCR, PO/invoice extraction, HS code suggestions, consistency checks, draft emails, permission-scoped NL report queries) with human confirmation gates, prompt-injection tests, PII minimization, and org kill-switch.
  - Enterprise SSO (SAML/OIDC), WebAuthn passkeys, custom verified tenant domains.
  - Public API key self-service portal, outgoing signed webhooks, OpenAPI interactive docs, workflow automation rules.
  - Horizontal scaling readiness (read replicas, table partitioning for audit/ledger tables, connection pooling tuning).
- **Measurable Exit Criteria:**
  - Adversarial prompt-injection test suite confirms AI cannot trigger autonomous writes, approvals, or cross-tenant reads.
  - SSO domain verification prevents tenant hijacking.
  - Outgoing webhooks block SSRF to private IP ranges and pass HMAC signature/retry tests.

### Phase 6 & 6.1: Public Marketing Website, Owner Acceptance & Pre-Deployment Readiness — **COMPLETE — Pending Owner Approval for Phase 7 (2026-12-21)**
- **Scope:** Complete public marketing website (`apnaexim.com` pages from `MASTER_SPEC.md` §36 using genuine product screenshots), help center, legal policy drafts, isolated local spice export/import demo environment (`Database\Seeders\Demo\*`), end-to-end trade lifecycle verification, performance benchmarks, backup/restore drill, security vulnerability assessment, and final local readiness report prior to OCI deployment authorization.
- **Exit Criteria:** All local acceptance checks pass; zero Critical/High open findings; external/regulatory/pen-test gates explicitly documented for owner approval.

---

## 3. Pre-Commercial Launch Gate (Mandatory Before Accepting Paid Production Customers)

1. Independent third-party penetration test completed; all Critical and High findings remediated and re-tested.
2. Legal counsel review of Terms of Service, Privacy Policy, Refund Policy, DPA, DPDP/GDPR retention schedules, and payment/GST billing structure.
3. Qualified Indian trade compliance expert sign-off on documentation templates, HSN/HS/Incoterm logic, and compliance checklists.
4. Production secrets & OCI host hardening: Verify CPU architecture (ARM64 vs x86-64), OS, cores, and disk on the 12 GB OCI server only after explicit authorization; configure NSGs, key-only SSH (no root/password), firewall, Cloudflare Full (Strict) SSL + Let's Encrypt, private PG/Redis, encrypted off-server OCI Object Storage backups, log rotation, and zero default credentials.
5. Backup restore drill passed from encrypted off-server OCI Object Storage with measured RPO/RTO documented.
6. Support runbooks, status page, error monitoring, and incident escalation contacts live.
