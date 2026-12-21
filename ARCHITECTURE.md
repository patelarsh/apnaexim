# ApnaExim Architecture Specification (ARCHITECTURE.md)

**Product:** ApnaExim by Spaceon  
**Tagline:** Global Trade. Simplified.  
**Architecture Style:** Multi-tenant modular monolith  
**Status:** Phase 0 Approved Architecture Baseline (`docs/ARCHITECTURE_DECISIONS.md` records approved scope decisions)

---

## 1. Architectural Goals and Constraints

ApnaExim centralizes the export-import operating lifecycle for Indian exporters, importers, merchant exporters, manufacturers, trading firms, freight forwarders, and trade professionals. The architecture prioritizes:

1. Strict tenant data isolation enforced across every layer (database, application, storage, cache, queues, search, exports, webhooks, PDF rendering).
2. Transactional integrity for financial ledgers, inventory movements, document numbering, and order-to-cash state machines.
3. A single reusable document engine that turns structured trade data into versioned, immutable commercial records and print-ready PDFs.
4. Clear modular boundaries so domains remain maintainable inside one deployable repository without premature microservice overhead.
5. Honest representation of external dependencies (government portals, payment gateways, tracking carriers, AI providers).

---

## 2. Technology Stack

| Layer | Technology | Version Strategy | Rationale |
|---|---|---|---|
| Backend framework | Laravel | Latest stable (13.x as of 2026) | Mature ecosystem for policies, queues, Horizon, migrations, Inertia, and Sanctum. Pin exact minor version in `composer.json` during Phase 1. |
| Runtime | PHP | 8.3+ (verify 8.4/8.5 compat in Phase 1) | Required minimum for Laravel 13; supports readonly classes, typed constants, and strict typing. |
| Web bridge | Inertia.js | Latest v2/compatible stable | Keeps routing, authorization, and validation server-side while delivering responsive React UX without duplicated CRUD APIs. |
| Frontend | React + TypeScript | React 19.x / TS strict | Component model aligned with shadcn/ui, TanStack Table, React Hook Form, and Zod. |
| Styling & UI | Tailwind CSS + shadcn/ui | Latest stable (v4 compatible) | Token-driven enterprise UI without runtime CSS-in-JS cost. |
| Tables & Forms | TanStack Table, React Hook Form, Zod | Pin verified stable versions | High-density server-paginated grids, column config, bulk actions, client-side UX validation mirroring server FormRequests. |
| Charts | Accessible SVG/Canvas charting (Recharts or ECharts wrapper, verified in Phase 1) | Pin verified stable | Must support keyboard summary tables, `aria-label` descriptions, and 3:1 series contrast. |
| Primary DB | PostgreSQL | 16 or 17 LTS | ACID transactions, `NUMERIC` precision, partial/composite indexes, JSONB snapshots, Row-Level Security (RLS). |
| Cache / Queues | Redis + Laravel Horizon | Redis 7.x + Horizon compatible with Laravel 13 | Atomic locks, tenant-namespaced cache, priority queues, retry observability. |
| Object Storage | Private OCI Object Storage (`S3`-compatible API in prod) / MinIO (local dev) | AWS SDK v3 / S3-compatible driver | Versioning, server-side encryption, zero public ACLs, max 5-minute pre-signed URLs. Do not default to Cloudflare R2 for customer documents without independent legal/data-location verification. |
| PDF Engine | Chromium headless worker (Playwright/Browsershot in isolated container) | Dedicated internal container | Accurate A4/Letter pagination, repeating `thead`, Indic/Unicode font rendering, strict network isolation. |
| Spreadsheets | Streaming XLSX/CSV writer (OpenSpout or Laravel Excel verified compat) | Pin in Phase 1 | Low-memory chunked imports/exports via background queues. |
| Auth & Passkeys | Laravel session auth + Sanctum (API) + TOTP (MFA) + WebAuthn/SSO (later phases) | Verified packages in Phase 1 | Argon2id hashing, device/session revocation, optional enterprise SAML/OIDC in Phase 5. |
| Local & CI/CD | Docker Compose, Nginx, GitHub Actions | Multi-stage Docker builds | Consistent PHP/Postgres/Redis/Chromium runtime across dev, staging, and prod. |

> **Local Environment Note (observed 2026-12-21):** The host machine currently has `node`, `npm`, `composer`, and `docker` on `PATH`; `php`, `psql`, and `redis-cli` are not installed on the host `PATH`. Phase 1 should run PHP, PostgreSQL, Redis, Horizon, and Chromium inside Docker Compose containers (with optional local PHP install for faster IDE tooling).

---

## 3. High-Level System Context

```mermaid
flowchart LR
    subgraph Clients["Clients and Edge"]
        U1["Customer App Browser\n(app.apnaexim.com)"]
        U2["Marketing Site\n(apnaexim.com)"]
        U3["Platform Admin\n(admin.apnaexim.com)"]
        U4["External Partner Portal\n(portal / signed links)"]
        U5["API Consumers & Webhooks\n(api.apnaexim.com)"]
    end

    Edge["TLS 1.2+ / CDN / WAF / Nginx"]

    subgraph App["ApnaExim Modular Monolith"]
        Web["Laravel Web + Inertia Controllers"]
        Api["Laravel Versioned API (/v1)"]
        Core["Domain Modules\n(Services, Actions, Policies, Events)"]
        Horizon["Laravel Horizon Workers\n(Queues: critical, docs, imports, mail, default)"]
        Scheduler["Laravel Scheduler\n(Compliance reminders, FX sync, retention)"]
    end

    subgraph Data["Data and Private Infrastructure"]
        PG["PostgreSQL\n(RLS + Composite Tenant Keys)"]
        RD["Redis\n(Cache, Sessions, Locks, Queues)"]
        S3["Private S3 Object Storage\n(Encrypted, Versioned)"]
        PDF["Isolated Chromium PDF Worker\n(No external egress, read-only FS)"]
    end

    subgraph Ext["External Providers (Configured & Audited)"]
        Pay["Razorpay / Eligible Global PSP"]
        Mail["Email / WhatsApp Providers"]
        AV["Malware Scanner (ClamAV)"]
        Track["FX / Tracking / GSP / Tally / Zoho / AI"]
    end

    U1 --> Edge
    U2 --> Edge
    U3 --> Edge
    U4 --> Edge
    U5 --> Edge
    Edge --> Web
    Edge --> Api
    Web --> Core
    Api --> Core
    Core --> PG
    Core --> RD
    Core --> S3
    Core --> Horizon
    Scheduler --> Horizon
    Horizon --> PG
    Horizon --> RD
    Horizon --> S3
    Horizon --> PDF
    Horizon --> AV
    Horizon --> Pay
    Horizon --> Mail
    Horizon --> Track
```

---

## 4. Multi-Domain Routing Architecture

| Hostname | Purpose | Auth Model | Indexing / Robots | Primary Audience |
|---|---|---|---|---|
| `apnaexim.com` | Public marketing website, pricing, security overview, legal pages, demo booking | Public (CSRF-protected forms) | Indexable (`sitemap.xml`, canonical URLs) | Prospective buyers |
| `app.apnaexim.com` | Customer SaaS workspace (operations, docs, finance, inventory, settings) | Session cookie (HttpOnly, Secure, SameSite=Lax) + optional TOTP/passkey | `noindex, nofollow` | Tenant users |
| `admin.apnaexim.com` | Restricted Spaceon platform administration, billing ops, Horizon/health | Separate admin guard, mandatory TOTP MFA, strict IP/rate limits | `noindex, nofollow` + `X-Robots-Tag` | Spaceon platform staff |
| `api.apnaexim.com` | Versioned REST API (`/v1`), incoming webhooks (`/v1/webhooks/*`) | Sanctum/scoped bearer tokens; HMAC signatures for webhooks | `noindex, nofollow` | Integrations, enterprise ERP |
| `help.apnaexim.com` | Product documentation, user guides, release notes, ticket submission | Public docs; SSO/session for ticket portal | Selective indexing (docs only) | Customers |
| `status.apnaexim.com` | Service health and incident history (hosted independently or lightweight static endpoint) | Public read-only | Indexable or unlisted | All users |

Future enterprise plans may support custom verified domains via automated TLS termination and strict hostname-to-tenant lookup (never trusting arbitrary `Host` headers).

---

## 5. Multi-Tenant SaaS Isolation Strategy

ApnaExim uses a **pooled PostgreSQL schema with tenant discriminator (`tenant_id`) + composite unique/FK constraints + PostgreSQL Row-Level Security (RLS)** for the standard commercial tiers. Future Enterprise contracts requiring physical isolation can run a dedicated database instance using the same application codebase.

### Server-Side Tenant Resolution Flow
1. Request arrives at `app.apnaexim.com` or `api.apnaexim.com`.
2. Authentication resolves the `User` (from HttpOnly session or hashed bearer token).
3. `ResolveTenantContext` middleware loads the active organization membership **from the database** (using the user's server-stored `active_tenant_id` session state or token-bound `tenant_id`). Client-supplied `tenant_id` / `organization_id` fields are rejected or ignored.
4. Middleware verifies: tenant status (active/trial/grace/suspended), user membership status (active), optional branch scope, and subscription entitlement.
5. `TenantContext` singleton is bound into the Laravel container, and PostgreSQL executes `SET LOCAL app.current_tenant_id = '<uuid>'` inside a request/job transaction context (or connection middleware).
6. Eloquent `BelongsToTenant` global scope appends `WHERE tenant_id = ?` on every model query. Policies verify resource ownership and action permission.
7. On response exit (and in Octane/worker teardown if ever used), `TenantContext` is flushed and Redis/DB session state is reset.

### Cross-Layer Isolation Enforcement
| Surface | Isolation Mechanism |
|---|---|
| Database queries | `BelongsToTenant` scope + composite `(tenant_id, id)` foreign keys + PostgreSQL RLS policies (`FORCE ROW LEVEL SECURITY` on tenant tables) |
| Database role | Application connects with a non-superuser role (`apnaexim_app`) that cannot bypass RLS; migrations run under a separate owner role (`apnaexim_migrator`) |
| Platform admin queries | Explicit, audited bypass via `apnaexim_admin` read/scoped service methods or time-limited tenant impersonation context logged to `audit_logs` |
| File storage (S3) | Object key format: `tenants/{tenant_id}/{module}/{year}/{month}/{ulid}.{ext}`. Served only via authorization-checked pre-signed URLs (max 5 min TTL) |
| Background jobs | `TenantAwareJob` middleware serializes `tenant_id` and `actor_user_id` into job metadata and re-hydrates + validates active context before `handle()` executes |
| Cache & locks | Key prefix `t:{tenant_id}:...` enforced via `TenantCache` helper; direct unprefixed global keys prohibited for tenant data |
| Search indexes | All queries mandatorily filter on `tenant_id` (PostgreSQL trigram/GIN initially; external search engine later must enforce scoped virtual keys) |
| Exports & imports | Generated files stored in tenant-scoped S3 prefix; downloadable only by the requesting/authorized tenant user |
| Webhooks | Incoming webhooks verify signature first, resolve tenant strictly from the verified integration/subscription mapping, and check idempotency key |
| PDF generation | Worker receives sanitized HTML + self-contained asset bundle (no ambient cookies, no DB credentials, no network access to internal metadata or external hosts) |

---

## 6. Modular Monolith Structure

```text
apnaexim/
├── app/
│   ├── Http/Middleware/          # ResolveTenantContext, EnforceMfa, SecurityHeaders, Idempotency
│   ├── Support/                  # TenantContext, Money/Decimal helpers, TenantCache, AuditLogger
│   └── Modules/
│       ├── Platform/             # Super admin, announcements, feature flags, global health, support access
│       ├── Tenancy/              # Tenants, organizations, branches, legal entities, onboarding, numbering
│       ├── Identity/             # Auth, MFA/TOTP, recovery codes, sessions, devices, invitations, SSO
│       ├── AccessControl/        # Roles, permissions, custom roles, maker-checker approvals, policies
│       ├── Billing/              # Plans, entitlements, subscriptions, Razorpay/PSP webhooks, GST invoices
│       ├── MasterData/           # Countries, ports, ICDs, HS/ITC-HS, HSN, currencies, FX, Incoterms, tax rules
│       ├── Crm/                  # Leads, inquiries, buyers, suppliers, consignees, contacts, compliance notes
│       ├── Catalog/              # Products, attributes, specs, batches/lots, pricing snapshots, media/TDS
│       ├── Costing/              # Export costing sheets, Incoterms 2020 matrix, sensitivity, landed cost est.
│       ├── Sales/                # Quotations, PIs, sales contracts, export orders, amendments, profitability
│       ├── Purchasing/           # RFQs, supplier quotes, POs, import orders, bills of entry, landed cost alloc.
│       ├── Documents/            # Template engine, versioning, lifecycle, approvals, PDF jobs, QR verify, bundles
│       ├── Logistics/            # Shipments, containers, milestones, CBM/container calculator, BL/AWB drafts
│       ├── Inventory/            # Warehouses, immutable stock ledger, FIFO/FEFO/WAC, reservations, GRNs, pick/pack
│       ├── Quality/              # Inspection plans, samples, lab records, COAs, NCRs, shipment release
│       ├── Finance/              # AR/AP, double-entry GL (optional tier), bank accounts, payments, LC, eBRC, FX G/L
│       ├── Compliance/           # DGFT/IEC/LUT/RCMC/EPC/RoDTEP/Drawback rules, checklists, calendar, reminders
│       ├── Portal/               # Buyer and supplier external portal (scoped records & expiring links)
│       ├── Reporting/            # Operational dashboards, saved reports, scheduled PDF/XLSX delivery
│       ├── Integrations/         # Encrypted credential vault, Tally/Zoho/FX/WhatsApp/GSP adapters, logs
│       ├── AiAssistance/         # Optional OCR/extraction/classification/drafting with human-in-the-loop gates
│       └── Governance/           # Immutable audit logs, DPDP/GDPR requests, retention holds, exports
├── resources/
│   ├── js/
│   │   ├── app.tsx               # Inertia bootstrap
│   │   ├── layouts/              # AppShell, AdminShell, PortalShell, AuthLayout, MarketingLayout
│   │   ├── components/           # Customized shadcn/ui primitives + domain components
│   │   ├── pages/                # Route-matched Inertia pages by module
│   │   └── lib/                  # API helpers, Zod schemas, currency/date formatters, shortcuts
│   ├── css/app.css               # Design tokens (light + dark), base cursor/focus rules
│   └── views/pdf/                # Blade print templates for Chromium PDF rendering (A4 & Letter)
├── database/
│   ├── migrations/
│   ├── seeders/                  # Reference master data + dev-only synthetic seeders
│   └── policies/                 # SQL RLS policy definitions
├── docker/                       # nginx, php-fpm, horizon, chromium-pdf, local minio/clamav
├── tests/
│   ├── Unit/
│   ├── Feature/
│   ├── Isolation/                # Dedicated cross-tenant & IDOR test suite
│   ├── Concurrency/              # Parallel document numbering, stock & webhook idempotency
│   └── E2E/                      # Playwright browser, responsive, theme & accessibility tests
└── docs/                         # Architecture, threat model, compliance register, runbooks
```

### Module Communication Rules
- Modules communicate synchronously only through **public Service/Action interfaces and immutable DTOs** (no direct reaching into another module's internal Eloquent models for writes).
- Asynchronous cross-module reactions use **typed Domain Events** (for example: `CommercialInvoiceFinalized`, `ShipmentDispatched`, `PaymentAllocated`, `StockMovementRecorded`, `DocumentApproved`).
- Circular module dependencies are prohibited and checked via architectural tests (Pest `arch()` tests in CI).

---

## 7. Core Document Generation Architecture

The document engine is ApnaExim's central operational capability: enter trade data once, reuse it across commercial, shipping, banking, and compliance draft packets.

### Pipeline
1. **Source Binding:** User creates a document (for example Commercial Invoice or Packing List) linked to a parent Order/Shipment. Backend hydrates a canonical `DocumentPayloadDTO` from verified database records.
2. **Drafting & Classification:** Each document carries a mandatory `issuance_category`:
   - `exporter_issued` (for example Quotation, Proforma Invoice, Commercial Invoice, Packing List, Delivery Challan, VGM declaration draft).
   - `external_application_draft` (for example Certificate of Origin application, Phytosanitary request, Shipping Bill data sheet, Bill of Entry prep sheet).
   - `third_party_official_record` (uploaded PDF/reference for bank eBRC, carrier BL/AWB, lab COA, customs-issued certificate). Never synthesized as an official certificate.
3. **Immutable Snapshotting:** Moving `Draft -> Under Review -> Approved -> Finalized` freezes JSONB snapshots (`parties_snapshot`, `items_snapshot`, `tax_snapshot`, `fx_snapshot`, `template_version_id`) and allocates the sequence number inside a DB transaction with `SELECT ... FOR UPDATE`.
4. **PDF Rendering (Isolated Worker):**
   - Job dispatched to `documents` Horizon queue.
   - Blade template renders self-contained HTML/CSS (inlined CSS, embedded base64 org logo verified for MIME/dimensions, bundled fonts including Latin + Devanagari where needed).
   - Sent to internal Chromium PDF microservice/container (`network: internal-only`, no outbound internet, non-root user, seccomp profile, memory/time cap of 30s).
   - Output PDF hashed (SHA-256), optionally stamped with a subtle QR verification link (disclosing only document number, status, issue date, and organization name; never buyer pricing or private addresses unless authenticated), and uploaded to private S3.
5. **Amendments & Bundles:** Finalized documents cannot be edited in place. Corrections create `version + 1` (referencing `supersedes_document_id`) or issue a linked Credit/Debit Note. Bulk shipment document bundles zip finalized artifacts asynchronously with expiring download links.

### Supported Print Geometry
- A4 (`210mm x 297mm`) and US Letter (`8.5in x 11in`), configurable per organization or template.
- CSS `@page` rules with repeating `<thead>`, `break-inside: avoid` on line-item rows and totals blocks, explicit page counters (`Page X of Y`), and no overflowing horizontal tables.

---

## 8. Route and Page Inventory

### Public Marketing (`apnaexim.com`)
`/` (Home), `/features`, `/export-documentation`, `/export-management`, `/import-management`, `/shipment-management`, `/export-costing`, `/finance`, `/compliance`, `/industries`, `/pricing`, `/integrations`, `/security`, `/about`, `/contact`, `/book-demo`, `/help`, `/blog`, `/blog/{slug}`, `/login`, `/register`, `/forgot-password`, `/verify-email`, `/legal/privacy-policy`, `/legal/terms-of-service`, `/legal/refund-cancellation`.

### Customer Application (`app.apnaexim.com`)
- **Workspace & Onboarding:** `/dashboard`, `/onboarding`, `/search`, `/notifications`, `/account/profile`, `/account/security` (MFA, recovery codes, passkeys, devices, login history).
- **Organization Settings:** `/settings/organization`, `/settings/branches`, `/settings/legal-entities`, `/settings/users`, `/settings/roles`, `/settings/approvals`, `/settings/numbering`, `/settings/templates`, `/settings/taxes`, `/settings/currencies`, `/settings/integrations`, `/settings/ai-controls`, `/settings/privacy-data`, `/settings/billing`, `/settings/audit-logs`.
- **Master Data:** `/masters/{countries|ports|airports|icds|currencies|exchange-rates|hs-codes|hsn|uoms|packaging|containers|incoterms|payment-terms|carriers|banks|tax-rates|document-types|cert-authorities|epcs}`.
- **CRM & Partners:** `/crm/leads`, `/crm/pipeline`, `/crm/inquiries`, `/partners/buyers`, `/partners/suppliers`, `/partners/agents`, `/partners/forwarders`, `/partners/brokers`, `/partners/{id}`.
- **Catalog:** `/products`, `/products/create`, `/products/{id}`, `/products/categories`, `/products/batches`.
- **Costing:** `/costing`, `/costing/new`, `/costing/{id}`, `/costing/compare`.
- **Sales & Export:** `/sales/quotations`, `/sales/proforma-invoices`, `/sales/contracts`, `/sales/export-orders`, `/sales/export-orders/{id}`, `/sales/amendments`.
- **Import & Purchase:** `/purchasing/rfqs`, `/purchasing/quotations`, `/purchasing/orders`, `/purchasing/import-orders`, `/purchasing/bills-of-entry`, `/purchasing/landed-cost`, `/purchasing/returns`.
- **Documents:** `/documents`, `/documents/templates`, `/documents/approvals`, `/documents/bundles`, `/documents/{id}`, `/documents/{id}/preview`, `/documents/{id}/revisions`, plus public verification endpoint `/verify/{signed_token}`.
- **Shipments & Logistics:** `/shipments`, `/shipments/create`, `/shipments/{id}`, `/shipments/{id}/containers`, `/shipments/{id}/milestones`, `/calculators/container-loading`.
- **Inventory & Warehouse:** `/inventory/warehouses`, `/inventory/stock`, `/inventory/movements`, `/inventory/grns`, `/inventory/transfers`, `/inventory/adjustments`, `/inventory/pick-lists`, `/inventory/reconciliation`.
- **Quality:** `/quality/specifications`, `/quality/inspections`, `/quality/samples`, `/quality/coas`, `/quality/ncrs`.
- **Finance & Payments:** `/finance/dashboard`, `/finance/receivables`, `/finance/payables`, `/finance/invoices`, `/finance/credit-debit-notes`, `/finance/payments`, `/finance/lc-tracker`, `/finance/ebrc`, `/finance/expenses`, `/finance/bank-accounts`, `/finance/reconciliation`, `/finance/accounts` (COA), `/finance/journals`, `/finance/trial-balance`, `/finance/fx-variance`.
- **Compliance:** `/compliance/checklists`, `/compliance/certificates`, `/compliance/licenses`, `/compliance/rules`, `/compliance/rodtep-drawback`, `/compliance/calendar`, `/compliance/scomet-reviews`.
- **Reports:** `/reports`, `/reports/sales`, `/reports/logistics`, `/reports/finance`, `/reports/inventory`, `/reports/compliance`, `/reports/saved`, `/reports/schedules`.
- **Support & Portals:** `/support/tickets`, `/support/access-grants` (approve/revoke time-limited support access), `/portal/buyer/*`, `/portal/supplier/*`.

### Platform Super Admin (`admin.apnaexim.com`)
`/admin/overview`, `/admin/organizations`, `/admin/organizations/{id}`, `/admin/onboarding`, `/admin/subscriptions`, `/admin/plans`, `/admin/feature-flags`, `/admin/coupons`, `/admin/billing`, `/admin/refunds`, `/admin/support-tickets`, `/admin/support-access-requests`, `/admin/announcements`, `/admin/email-templates`, `/admin/global-masters`, `/admin/global-templates`, `/admin/integrations`, `/admin/horizon` (proxied/guarded), `/admin/health`, `/admin/security-events`, `/admin/audit-logs`, `/admin/retention`.

---

## 9. Deployment, Observability, and Disaster Recovery

- **Billing (`PaymentGatewayInterface`):** Decouples subscription lifecycle, plans, entitlements, and usage limits (Phase 1) from payment processing. **Razorpay** is the primary gateway for India (sandbox in Commercial MVP; live only after KYC, credentials, webhook tests, and approval). **Stripe** remains a future international expansion option.
- **Finance Strategy (ADR-007):** Initial commercial release implements comprehensive operational trade finance (AR/AP, advances, partial payments, allocations, credit/debit notes, eBRC realization, FX differences, expenses, order/shipment profitability, reconciliation) plus **Tally and Zoho Books** integration priority. Double-entry GL tables remain deferred behind nullable `journal_entry_id` hooks and domain events.

### Environments and Target Infrastructure (Oracle Cloud Infrastructure, 12 GB RAM)
- `development`: Docker Compose (`app`, `nginx`, `postgres`, `redis`, `horizon`, `scheduler`, `pdf-worker`, `minio`, `mailpit`, `clamav` optional profile). No paid cloud resources provisioned and **no connection/deployment to the existing OCI server** without explicit authorization.
- `staging`: Mirrors production software stack (single-server or isolated staging schema/env once authorized), synthetic data only, Razorpay sandbox keys, and automated smoke/E2E runs.
- `production` (when explicitly authorized): **Existing Oracle Cloud Infrastructure (OCI) server (12 GB RAM, Ubuntu 24.04 LTS or verified existing supported Linux)**:
  - Nginx virtual hosts routing `apnaexim.com`, `app.apnaexim.com`, `admin.apnaexim.com`, `api.apnaexim.com`, and `help.apnaexim.com` (with separate auth guards/cookies per host).
  - Laravel + PHP-FPM, React + TypeScript + Inertia.js (built in GitHub Actions CI/CD, not on server), PostgreSQL (private localhost/socket only), Redis (private localhost/socket only), Laravel Horizon managed by Supervisor or systemd, Headless Chromium (concurrency-capped), private OCI Object Storage (S3-compatible API), Cloudflare DNS/proxy with **Full (Strict)** SSL + Let's Encrypt origin certificates.
  - Lightweight server and application monitoring (no Kubernetes, no heavy microservices, no resource-intensive observability stacks).
  - **ARM64 Verification Gate:** Verify actual CPU architecture (`uname -m`), OS, CPU cores, disk space, and network config before pinning production container/binary images. If Oracle Ampere ARM64 (`aarch64`), verify ARM64 builds for PHP, PostgreSQL, Redis, Chromium, and every Composer/npm native dependency.

#### Initial 12 GB RAM Planning Budget (estimates, tune after live measurement)
| Component | Initial Budget | Tuning Controls |
|---|---|---|
| OS & Nginx | 2.0 GB | Log rotation, worker limits, static gzip/brotli via CI-built assets |
| PostgreSQL | 3.0 GB | Conservative `shared_buffers`, `work_mem`, `max_connections` (or PgBouncer if needed) |
| PHP-FPM & Laravel | 2.0 GB | Controlled `pm = dynamic` / `pm.max_children` ceiling |
| Redis | 1.0 GB | `maxmemory` cap with deliberate eviction policy (never evict queues) |
| Background jobs & Chromium PDF | 1.5 GB | Max 1-2 concurrent Chromium renders, strict worker timeout & memory restart |
| Monitoring | 0.5 GB | Lightweight agent/exporter, disk/CPU/RAM/queue failure alerts |
| Headroom | 2.0 GB | OS page cache & burst cushion |

#### Future Scalability Path (Not Required for Initial MVP)
Modular monolith design keeps future migration straightforward to: separate app servers, dedicated PostgreSQL/OCI Managed Database, dedicated Redis, dedicated Chromium PDF workers, load-balanced instances, and horizontal scaling.

### Queue Topology (Laravel Horizon)
| Queue | Workload | Concurrency / Timeout | Retry Policy |
|---|---|---|---|
| `critical` | Webhook processing, billing state sync, security alerts | Dedicated workers, 60s timeout | 5 retries, exponential backoff |
| `documents` | Chromium PDF rendering, ZIP bundles, QR generation | Memory-capped pool, 45s timeout | 3 retries, dead-letter alert |
| `imports` | Chunked CSV/XLSX imports, large report exports | Isolated memory pool, 300s timeout | 2 retries |
| `notifications` | Emails, compliance reminders, WhatsApp dispatch | Standard pool, 30s timeout | 4 retries with delivery tracking |
| `default` | Audit indexing, FX sync, AI extraction jobs, cleanup | Standard pool, 90s timeout | 3 retries |

### Observability & Backup Targets
- Structured JSON logs with `request_id`, `tenant_id`, `user_id` (no PII/secrets).
- Health endpoints: `/health/live` (process up), `/health/ready` (DB + Redis + S3 connectivity, restricted to internal monitor).
- Encrypted off-server automated PostgreSQL backups (WAL/PITR where configured), object storage versioning, application config backups (no plaintext secrets in unencrypted archives), backup retention policy, and backup failure alerts stored in **private OCI Object Storage** (never only on the production server).
- Periodic restoration testing, document recovery runbook, and deployment rollback procedures.
- Initial disaster recovery targets (unvalidated until restore drill): Target RPO <= 1 hour, Target RTO <= 4 hours.
- Do not publish contractual SLA/RPO/RTO guarantees until actual restore drills measure and confirm them.

---

## 10. Regulatory Uncertainty and External Dependency Register

### Regulatory Uncertainties (Require Qualified Trade/Legal Review Before Launch)
| Area | Uncertainty | Mitigation in Architecture |
|---|---|---|
| GST / e-Invoicing / e-Way Bill | Thresholds, HSN digit mandates, and IRP rules change via CBIC notifications | Effective-dated rule tables; no hardcoded thresholds; use authorized GSP for live submission |
| RoDTEP / Duty Drawback / EPCG / Advance Auth | Rates, caps, and eligible HS codes revise periodically | Versioned schedules with source notification number and effective dates |
| DGFT / ICEGATE / EDPMS / IDPMS / eBRC | Direct API access requires formal authorization, DSC, and onboarding approval | Clearly labeled manual preparation/recording workflows until authorized integration passes testing |
| SCOMET & Restricted Goods | Classification changes require expert review; penalties apply for misdeclaration | Checklist flags potential hits for human Compliance Officer sign-off; AI never approves |
| DPDP Act (India) & GDPR | Rules/enforcement timelines and sector-specific retention rules evolve | Configurable retention policies, legal holds, DSR export/deletion workflows; legal review gate |
| Country-specific import/phytosanitary/halal/organic | Destination rules vary by commodity and bilateral trade agreements | Template checklists keyed by `(hs_code, origin, destination)` with source URL and review date |
| Cross-border billing & FEMA | Payment facilitation / FX regulations prohibit unlicensed intermediation | SaaS bills only via eligible licensed PSP (Razorpay/Stripe as eligible); ApnaExim never holds customer trade funds |

### External API Dependencies
- Razorpay (domestic INR/GST subscription billing) and optional Stripe (international, subject to eligibility).
- Email provider (SES/Postmark/Resend) and optional WhatsApp Business API.
- Exchange-rate provider (licensed commercial feed; store source + timestamp; allow manual override).
- Authorized GST Service Provider (GSP) for e-invoice/e-way bill when contracted.
- Shipping container/BL tracking API provider (label verified carrier events vs manual status updates).
- Accounting sync (Tally XML/connector, Zoho Books OAuth API).
- Digital signature / eSign provider (for exporter-issued docs).
- Malware scanning engine (ClamAV self-hosted or managed scanner).
- Optional AI provider (OpenAI API or alternative, behind tenant opt-out toggle and PII minimization).
- Error tracking / APM (Sentry or OpenTelemetry collector) and uptime monitor for `status.apnaexim.com`.

---

## 11. Key Architectural Decisions (ADRs Summary)

1. **ADR-001 (Modular Monolith):** Laravel modular monolith chosen over microservices to keep ACID transactions across orders, inventory, documents, and ledgers simple and cost-effective.
2. **ADR-002 (Inertia.js + Separate API):** Internal UI uses Inertia.js for cohesive auth/validation; external partners and integrations use versioned REST endpoints (`/v1`) under Sanctum/API tokens.
3. **ADR-003 (Pooled Postgres + RLS):** Defense-in-depth multi-tenancy combining Eloquent scopes, composite FKs, non-superuser DB role, and PostgreSQL RLS.
4. **ADR-004 (Immutable Finalized Documents):** Finalized documents rely on JSONB snapshots and versioned revisions rather than live joins to mutable master records.
5. **ADR-005 (Isolated Chromium PDF Worker):** Print-grade export documentation runs in an isolated container without ambient credentials or outbound network access.
6. **ADR-001 (Standalone Git Repo):** Independent `apnaexim` repository with Laravel at root, kept strictly separate from SpaceOn Technology's website. Full ADR details and the 41-section requirements traceability matrix live in `docs/ARCHITECTURE_DECISIONS.md`.
