# ApnaExim Architecture Decisions & Traceability Matrix (ARCHITECTURE_DECISIONS.md)

**Last Updated:** 2026-12-21  
**Governance:** `docs/MASTER_SPEC.md` defines the long-term product vision. This file records approved architectural decisions, scope adjustments, implementation priorities, and traceability from every master spec section to its delivery phase. When a decision here refines the initial implementation scope, this file governs the active build until superseded by a newer ADR.

---

## 1. Approved Architecture Decision Records (ADRs)

### ADR-001: Standalone Git Repository (`apnaexim`)
- **Status:** Approved (2026-12-21)
- **Decision:** Maintain ApnaExim as an independent commercial SaaS product developed by Spaceon inside its own standalone Git repository named `apnaexim`, with the Laravel application at the repository root. Never mix configuration, dependencies, CI/CD pipelines, or deployments with SpaceOn Technology's marketing site.
- **Current Physical Location Note:** Initialized as an independent Git repository inside `d:\SpaceOn Technology\NEW WEBISTE\apnaexim\` (preserving the parent SpaceOn Technology Next.js repository untouched). Ready to be moved to its own top-level folder (for example `d:\SpaceOn Technology\apnaexim`) outside the parent workspace whenever convenient.
- **Reason:** Clear commercial ownership, independent CI/CD, isolated secret management, and clean licensing boundaries.

### ADR-002: Modular Monolith Architecture
- **Status:** Approved (2026-12-21)
- **Decision:** Use a single Laravel 13+ (PHP 8.3+) modular monolith (`app/Modules/<Domain>/`), React + strict TypeScript + Inertia.js, Tailwind CSS, shadcn/ui, PostgreSQL, Redis, and Laravel Horizon. Do not split into microservices unless benchmarked load or strict regulatory isolation requires it.
- **Reason:** Preserves ACID transactions across orders, numbering, inventory, documents, and financial records while keeping operational complexity manageable.

### ADR-003: Pooled PostgreSQL Multi-Tenancy with Defense-in-Depth RLS
- **Status:** Approved (2026-12-21)
- **Decision:** Single PostgreSQL database with `tenant_id` on every tenant-owned table, composite `(tenant_id, id)` foreign keys, non-superuser DB role (`apnaexim_app`), and `FORCE ROW LEVEL SECURITY` using server-resolved `app.current_tenant_id`. Extendable to dedicated enterprise DB instances later without rewriting domain modules.
- **Reason:** Strong isolation at both application and database layers with economical multi-tenant hosting for commercial tiers.

### ADR-004: Design System, Inter, Lucide, and WCAG 2.2 AA Adjustments
- **Status:** Approved (2026-12-21)
- **Decision:** Retain **Inter** (self-hosted WOFF2 assets where practical, with `tabular-nums`) and **Lucide** (consistent 16px outline / 1.75px stroke). Adopt both WCAG 2.2 AA contrast adjustments:
  1. Use `#475569` (`7.13:1` on `#F7F8FA`) for normal-size secondary text over the main canvas, keeping `#64748B` (`4.76:1`) on `#FFFFFF` surfaces only.
  2. Use `#64748B` (`4.76:1` light, `3.62:1` dark on `#111B2E`) for interactive control borders; reserve `#E2E8F0` (`1.23:1`) for decorative dividers only.
- **Anti-Generic Constraint:** Selecting Inter and Lucide must not produce generic AI-styled layouts. Enforce compact typography, high information density, restrained color use, functional data tables, custom layouts, minimal decoration, zero excessive rounded cards/gradients/glassmorphism/shadows, and complete empty/loading/error states.
- **Reason:** Preserves approved brand identity (`#102B46` / `#087F70`) while meeting WCAG 2.2 AA text and non-text contrast criteria.

### ADR-005: Oracle Cloud Infrastructure (OCI) 12 GB Single-Server Hosting (Supersedes AWS Initial Target)
- **Status:** Approved & Updated (2026-12-21)
- **Decision:** Do **not** use AWS as the initial hosting provider. Deploy ApnaExim (when production deployment is explicitly authorized) on the **existing Oracle Cloud Infrastructure (OCI) server with 12 GB RAM** (Ubuntu 24.04 LTS or existing supported Linux).
  - Stack: Nginx virtual hosts (`apnaexim.com`, `app.`, `admin.`, `api.`, `help.`), Laravel + PHP-FPM, React/TS/Inertia (frontend built in GitHub Actions CI/CD), PostgreSQL (private only), Redis (private only), Laravel Horizon under Supervisor/systemd, concurrency-capped Headless Chromium, **private OCI Object Storage** (S3-compatible API + encrypted off-server backups), Cloudflare DNS/proxy (**Full Strict** SSL), Let's Encrypt certs, lightweight monitoring.
  - **Initial 12 GB RAM planning budget (estimates):** OS/Nginx 2 GB, PostgreSQL 3 GB, PHP-FPM/Laravel 2 GB, Redis 1 GB, Jobs/PDF 1.5 GB, Monitoring 0.5 GB, Headroom 2 GB.
  - **ARM64 Verification Gate:** Verify actual CPU architecture (`aarch64` / Ampere ARM64 vs `x86_64`), OS, cores, disk, and network before selecting production packages/images.
  - **Guardrails:** No Kubernetes, no unnecessary microservices, no heavy monitoring stacks, no paid infrastructure purchases, and **zero connections/modifications/deployments to the existing OCI server without explicit authorization**. Local dev continues to use Docker Compose, PostgreSQL, Redis, and MinIO.
- **Future Scalability:** Modular monolith migrates cleanly to separate app/DB/Redis/PDF nodes, load balancers, or OCI managed database services when justified by load.
- **Reason:** Uses already-owned 12 GB OCI capacity for cost-efficient commercial MVP launch without over-engineering or premature AWS spend.

### ADR-006: Razorpay-First Billing Behind a Payment Provider Interface
- **Status:** Approved (2026-12-21)
- **Decision:** Make **Razorpay** the primary payment gateway for Indian subscriptions. Implement subscription architecture, configurable plans, feature entitlements, usage limits, lifecycle states (trial, active, grace/read-only, cancelled, expired), and `PaymentGatewayInterface` in Phase 1. Keep Razorpay sandbox integration in the Commercial MVP billing milestone, and enable live processing only after merchant KYC verification, production credentials, webhook testing, and owner approvals. Defer **Stripe** to future international expansion subject to eligibility.
- **Guardrails:** Never hardcode pricing or feature limits. Never store raw card details. Enforce webhook signature verification and idempotency.
- **Reason:** Decouples core SaaS entitlement logic from gateway specifics while meeting Indian GST/INR billing requirements first.

### ADR-007: Operational Trade Finance First (Deferred Double-Entry Statutory GL)
- **Status:** Approved (2026-12-21)
- **Decision:** Do **not** implement a complete statutory double-entry accounting replacement in the initial commercial release. Build complete **operational trade finance** first: AR, AP, customer/supplier balances, advance payments, partial payments, payment allocations, outstanding invoices, credit/debit notes, export realization tracking (including eBRC records), FX differences, expense tracking, shipment and order profitability, financial reports, and reconciliation workflows.
- **Extensibility:** Design financial records with immutable transaction entries, decimal arithmetic (`NUMERIC(18,4)` / `(18,6)` + `bcmath`/`brick/math`), historical snapshots, controlled adjustments, nullable posting reference columns (`journal_entry_id`), and domain events so a balanced double-entry general ledger can be added later **without rewriting core business modules**. Prioritize supported **Tally** and **Zoho Books** integrations.
- **Honesty Rule:** Never market ApnaExim as a complete statutory accounting solution until a full balanced GL is independently implemented, tested, and professionally reviewed.
- **Reason:** Delivers immediate daily export-import finance value while eliminating statutory accounting risk from early commercial releases.

### ADR-008: Immutable Finalized Documents & Isolated Chromium PDF Worker
- **Status:** Approved (2026-12-21)
- **Decision:** Finalized commercial documents store immutable JSONB snapshots and sequence numbers acquired via `SELECT ... FOR UPDATE`. Render A4/Letter print PDFs inside a dedicated, non-root, read-only, zero-egress Chromium container. Clearly distinguish exporter-issued docs, external application drafts, and official third-party uploaded certificates.
- **Reason:** Prevents retroactive mutation, duplicate invoice numbers, SSRF attacks, and misrepresentation of unofficial drafts as government certificates.

### ADR-009: Commercial Priority Sequencing (India-First MVP)
- **Status:** Approved (2026-12-21)
- **Decision:** Sequence delivery as an India-first commercial SaaS with future international expansion in this strict priority order:
  1. Secure multi-tenancy
  2. Professional enterprise UI/UX
  3. Export documentation
  4. Export costing
  5. Commercial order management
  6. Subscription billing
  7. Shipment management
  8. Compliance workflows
  9. Operational finance
  10. Advanced ERP and automation
- **Release Readiness Pull-Forward:** Pull billing architecture, mandatory security verification, and staging/production deployment readiness forward **before onboarding customers**.

### ADR-010: Honest AI & External Integration Boundaries
- **Status:** Approved (2026-12-21)
- **Decision:** Optional AI features (Phase 5) operate strictly as human-in-the-loop productivity drafts with tenant opt-out, PII minimization, and untrusted-input delimiting. Unconfigured or unauthorized government/third-party integrations remain visibly disabled with setup instructions and never fabricate success responses.

### ADR-011: Local-First Complete Development Before Production Deployment
- **Status:** Approved (2026-12-21)
- **Decision:** Develop, complete, and thoroughly test the **entire** ApnaExim platform (public marketing website, authenticated SaaS, admin portal, help center, local demo environment, and verification suites across Phases 1.1 through 6) on **localhost** via Docker Compose before any production deployment to the existing 12 GB Oracle Cloud server.
  - Local services: Laravel + PHP-FPM, React/TS/Inertia, Nginx, PostgreSQL, Redis, Laravel Horizon, MinIO (private S3-compat), Mailpit (SMTP test inbox), isolated Chromium PDF worker, and scheduler.
  - Synthetic demonstration data (realistic spice export/import scenarios and role-based demo users) lives strictly in isolated local-only seeders (`Database\Seeders\Demo\*`), never inside production seeders.
  - Production deployment to OCI, DNS, live payments, and paid cloud services remain **strictly blocked** until the complete local application is reviewed and explicitly authorized.
- **Reason:** Eliminates premature cloud risk, ensures end-to-end quality across every module before launch, and keeps the architecture ready for single-server 12 GB OCI deployment.

### ADR-012: Phase 4 Operational Finance & Indian EXIM Compliance Architecture
- **Status:** Approved (2026-12-21)
- **Decision:** Phase 4 implements operational trade finance (AR/AP, multi-currency FX snapshots & realized G/L, bank reconciliation, LC tracking, export realization/e-BRC, import settlement/IDPMS, expense allocation, shipment/order profitability, cash flow projections) and configurable Indian EXIM compliance (registrations, effective-dated rules with official source references, GST/LUT records, customs tracking, RoDTEP/Drawback incentives, compliance calendar, trade screening). Posted financial transactions are immutable at the PostgreSQL trigger level and reversed only via controlled reversal entries with maker-checker approval and `BigDecimal` arithmetic.

---

## 2. Requirements Traceability Matrix (`docs/MASTER_SPEC.md` Sections 1 to 41)

| Spec § | Requirement Area | Target Phase | Primary Module(s) | Key Doc Reference | Acceptance Criteria Summary |
|---|---|---|---|---|---|
| 1 | Project overview & commercial SaaS goal | P0-P5 | All | `ARCHITECTURE.md` | Production-oriented modular monolith, persistent DB, no prototype shortcuts |
| 2 | Design philosophy, tokens, UI/UX, WCAG 2.2 AA | P1 | Frontend shell | `DESIGN_SYSTEM.md` | Verified AA contrast (incl. `#475569` / `#64748B`), light/dark parity, zero slop |
| 3 | Technology architecture (Laravel/React/Inertia/PG/Redis) | P1 | Core infra | `ARCHITECTURE.md` | Compatible versions pinned, Docker dev, Horizon, CI green |
| 4 | Multi-tenant SaaS & domain architecture | P1 | `Tenancy`, Edge | `ARCHITECTURE.md`, `DATABASE.md` | Server-resolved context, RLS forced, `tests/Isolation/*` 100% pass |
| 5 | Authentication, MFA, sessions, passkeys/SSO | P1 (SSO/Passkeys P5) | `Identity` | `SECURITY.md` | Argon2id, mandatory admin MFA, session revocation, rate limits |
| 6 | RBAC, 5 platform + 14 org roles, maker-checker | P1 (adv. rules P5) | `AccessControl` | `PERMISSIONS.md` | Role matrix tests pass, self-approval blocked, server-side Policies |
| 7 | Super administrator panel & consented support | P1 (metrics grow P2) | `Platform` | `PERMISSIONS.md`, `ARCHITECTURE.md` | Separate `admin.` guard, MFA required, 60-min audited customer consent |
| 8 | Organization onboarding wizard | P1 | `Tenancy` | `ROADMAP.md` | Format validation only (no fake KYC claim), skippable non-essential fields |
| 9 | Centralized effective-dated master data | P2 | `MasterData` | `DATABASE.md` | Source + version + effective dates; org overrides isolated |
| 10 | CRM and business partner management | P2 | `Crm` | `DATABASE.md`, `API.md` | Duplicate detection, multi-contact/address, CSV/XLSX import/export |
| 11 | Product & catalog management + batches | P2 | `Catalog` | `DATABASE.md` | Configurable attributes, snapshots protect finalized docs |
| 12 | Export costing & Incoterms 2020 engine | P2 | `Costing` | `API.md`, `ROADMAP.md` | Decimal math, transport-mode validation, FX buffer, labeled estimates |
| 13 | Sales & export order lifecycle | P2 | `Sales` | `DATABASE.md` | Strict transitions, partial/split support, duplicate prevention |
| 14 | Import & purchase management | P3 | `Purchasing` | `DATABASE.md` | Quote comparison, BOE records, landed cost allocation math verified |
| 15 | Centralized document generation & PDF engine | P2 | `Documents` | `ARCHITECTURE.md`, `DESIGN_SYSTEM.md` | Immutable finalized snapshots, 50-parallel numbering test, isolated Chromium, QR disclosure |
| 16 | Shipment & logistics management | P3 | `Logistics` | `DATABASE.md` | Multi-container, milestones, manual vs carrier-verified status flag |
| 17 | Container & packaging calculator | P3 | `Logistics` | `ROADMAP.md` | CBM/volumetric/payload warnings, not certified safe-loading claims |
| 18 | Inventory & warehouse management | P3 | `Inventory` | `DATABASE.md` | Immutable ledger matches balance, negative-stock guard, FIFO/FEFO/WAC |
| 19 | Quality management & COA workflows | P3 | `Quality` | `DATABASE.md` | Agri/spice params configurable, never fabricates lab results |
| 20 | Trade finance & accounting strategy | P2-P3 (GL deferred) | `Finance` | `ADR-007`, `DATABASE.md` | Operational AR/AP/profitability + Tally/Zoho priority; GL-ready extension points |
| 21 | International payment management (TT/LC/DP/DA/eBRC) | P3 | `Finance` | `DATABASE.md` | Payment schedules, LC expiry alerts, realization tracking, no unlicensed intermediation |
| 22 | Indian export-import compliance engine | P4 (Accepted) | `Compliance` | `ARCHITECTURE.md` | Effective-dated rules with citations; qualified compliance review before launch |
| 23 | Compliance calendar & reminders | P4 (Accepted) | `Compliance` | `ARCHITECTURE.md` | In-app + email reminders with delivery & retry log |
| 24 | Reporting and analytics | P3 | `Reporting` | `ROADMAP.md` | Tenant/RBAC scoped, saved reports, async PDF/XLSX export |
| 25 | Customer operational dashboard | P2 (grows P3) | `Reporting` | `DESIGN_SYSTEM.md` | Real DB queries only; zero fabricated metrics or deltas |
| 26 | Buyer and supplier external portal | P5 (Verified) | `Portal` | `PERMISSIONS.md` | Strict `partner_id` + `portal_accounts` isolation, internal review queue |
| 27 | Subscription & SaaS billing (Razorpay-first) | P5 (Verified) | `Billing` | `ADR-006`, `API.md` | Atomic usage metering, plan versioning, replay-protected webhooks, portability |
| 28 | AI & intelligent automation (optional) | P5 (Verified) | `AiAssistance` | `SECURITY.md`, `ADR-010` | Opt-in consent, PII redaction, prompt-injection guard, human review |
| 29 | Modular integration framework | P5 (Verified) | `Integrations` | `ARCHITECTURE.md` | Tally XML, scoped API v1, SSRF-safe webhooks, honest disabled states |
| 30 | Enterprise security (OWASP ASVS Level 2) | P1-Launch | All | `SECURITY.md` | SAST/DAST/audit clean, zero-egress PDF, external pen-test zero Crit/High |
| 31 | Tamper-resistant audit logs | P1 | `Governance` | `DATABASE.md`, `SECURITY.md` | `apnaexim_app` INSERT/SELECT only, redacted diffs, request ID |
| 32 | Privacy & data governance (DPDP / GDPR) | P4 | `Governance` | `SECURITY.md` | Consent, DSR export/deletion, retention, legal holds; legal review |
| 33 | Backup and disaster recovery (RPO<=1h, RTO<=4h) | P1-P4 | Infra | `ARCHITECTURE.md`, `ADR-005` | Automated encrypted backups + measured staging restore drill |
| 34 | Performance and scalability | P2-P5 | All | `DATABASE.md`, `ROADMAP.md` | Indexes, N+1 prevention, async queues, measured synthetic load tests |
| 35 | PostgreSQL database architecture | P1-P3 | All | `DATABASE.md` | Normalized tables, FKs, RLS, migrations up/down clean |
| 36 | Public marketing website (`apnaexim.com`) | P2 (post-app UI) | Marketing | `ARCHITECTURE.md` | Real screenshots, SEO/sitemap/robots, legal pages, zero fake claims |
| 37 | Testing and QA (Pest, Playwright, isolation, load) | P1-P5 | QA / CI | `ROADMAP.md` | Unit, feature, isolation, concurrency, idempotency, a11y, E2E suites |
| 38 | Development standards & prohibitions | P1-P5 | All | `AGENTS.md` | Pint, PHPStan, ESLint, strict TS, no hardcoded rates/creds |
| 39 | Implementation phases | P1-P5 | All | `ROADMAP.md` | Phased deployable milestones |
| 40 | Final deliverables (22 artifacts) | P0-Launch | Docs/Ops | `ROADMAP.md`, `PROJECT_STATUS.md` | All guides, registers, checklists, and tests verified before launch |
| 41 | Final execution & incremental governance | P0-P5 | All | `AGENTS.md`, `PROJECT_STATUS.md` | Living status file, incremental verified delivery, honest claims |
