# ApnaExim Final Requirements Traceability Matrix (`FINAL_REQUIREMENTS_TRACEABILITY.md`)

**Audit Date:** 2026-12-21  
**Baseline:** `docs/MASTER_SPEC.md` (Sections 1–41) & Approved Phases 1–6  
**Environment:** Localhost Docker (`http://localhost:8080`)

| Spec § | Requirement Area | Classification | Actual Code & Verification Evidence |
|---|---|---|---|
| 1 | Project overview & commercial SaaS goal | **Implemented & Verified** | Modular monolith in `app/Modules/*`, PostgreSQL + Redis + Horizon + MinIO + Chromium |
| 2 | Design philosophy, tokens, WCAG 2.2 AA | **Implemented & Verified** | `resources/css/app.css`, `LogoMark.tsx`, `axe-core` 0 serious/critical across all routes |
| 3 | Technology architecture | **Implemented & Verified** | Laravel 12, React 19, TypeScript, Inertia v2, PostgreSQL 16, Redis 7, `docker-compose.yml` |
| 4 | Multi-tenant SaaS & domain architecture | **Implemented & Verified** | `TenantContext`, `FORCE RLS`, `PostgresRlsIsolationTest` (all tenant tables under `apnaexim_app`) |
| 5 | Authentication, MFA & sessions | **Implemented & Verified** | Argon2id, Mailpit verification, TOTP MFA, recovery codes, `user_sessions` revocation |
| 6 | RBAC, custom roles & maker-checker | **Implemented & Verified** | `PermissionChecker`, `RoleController`, `MakerCheckerGuard`, self-approval blocked |
| 7 | Super administrator panel & consented support | **Implemented & Verified** | `SupportAccessController`, `/admin/*`, 60-min consented `support_access_grants` |
| 8 | Organization onboarding wizard | **Implemented & Verified** | `OnboardingController`, `Onboarding/Wizard.tsx`, GSTIN/IEC format validation |
| 9 | Centralized effective-dated master data | **Implemented & Verified** | `MasterDataController`, HS/ITC-HS/UNLOCODE/currencies/FX snapshots, CSV export |
| 10 | CRM & business partner management | **Implemented & Verified** | `PartnerController`, multi-role `business_partners`, contacts/addresses/activities |
| 11 | Product & catalog management | **Implemented & Verified** | `ProductController`, configurable attributes, packaging configs, immutable doc snapshots |
| 12 | Export costing & Incoterms 2020 engine | **Implemented & Verified** | `CostingController`, `BigDecimal` arithmetic, all 11 Incoterms, container CBM calculator |
| 13 | Sales & export order lifecycle | **Implemented & Verified** | `CommercialController`, Inquiry -> Costing -> Quotation -> PI -> Contract -> EO -> CI/PL |
| 14 | Import & purchase management | **Implemented & Verified** | `ProcurementController`, `ProcurementService`, `LandedCostService`, PO/GRN/Import/Duties |
| 15 | Centralized document generation & PDF engine | **Implemented & Verified** | `DocumentEngineService` (**41 templates**), 50-parallel numbering test, isolated Chromium PDF |
| 16 | Shipment & logistics management | **Implemented & Verified** | `ShipmentController`, `ShipmentService`, milestones, freight quotes/expenses |
| 17 | Container & packaging calculator | **Implemented & Verified** | ISO 6346 check-digit validation, payload guards, VGM worksheets, CBM estimates |
| 18 | Inventory & warehouse management | **Implemented & Verified** | `InventoryService`, `trg_immutable_stock_movements`, FEFO/FIFO, negative-stock guard |
| 19 | Quality management & COA workflows | **Implemented & Verified** | `QualityAndProcessingService`, configurable spice params, QC hold/release, yield/wastage |
| 20 | Operational trade finance (AR/AP/FX/Profitability) | **Implemented & Verified** | `OperationalFinanceService`, `trg_immutable_finance_payments`, 3-way match, aging, cash flow |
| 21 | International payment management (LC/TT/e-BRC) | **Implemented & Verified** | `BankingAndLcService`, `RealizationAndProfitabilityService`, UCP 600 LC, FIRC/e-BRC/IDPMS |
| 22 | Indian export-import compliance engine | **Implemented & Verified** | `EximComplianceService`, IEC/GSTIN/LUT/CRES, effective-dated rules, RoDTEP/Drawback |
| 23 | Compliance calendar & reminders | **Implemented & Verified** | `compliance_calendar_items`, `OperationalReminderService`, Mailpit & in-app alerts |
| 24 | Reporting & analytics | **Implemented & Verified** | `ExecutiveReportController`, `OperationsReportController`, formula-injection-safe CSV exports |
| 25 | Customer operational & executive dashboards | **Implemented & Verified** | Live DB queries in `Dashboard/Index.tsx`, `Operations/Reports.tsx`, `Reports/Center.tsx` |
| 26 | Buyer, supplier & service partner portals | **Implemented & Verified** | `PortalAndCommsService`, strict `portal_accounts` isolation, internal review queue |
| 27 | Subscription & SaaS billing | **Implemented & Verified (Sandbox Keys Pending)** | `UsageMeteringService`, plan versioning, replay-guarded Razorpay webhooks, portability rights |
| 28 | Optional AI & OCR assistance | **Implemented & Verified** | `AiAndOcrService`, disabled by default, PII redaction, prompt-injection guard, human review |
| 29 | Modular integration framework & API v1 | **Implemented & Verified (External Creds Pending)** | Tally XML export, scoped `/api/v1/*`, SSRF-safe HMAC webhooks, disabled Zoho/FX/Gov |
| 30 | Enterprise security (OWASP ASVS L2 baseline) | **Implemented & Verified (External Pen-Test Pending)** | Nonce CSP, Argon2id, RLS, SSRF/CSRF/SQLi/XSS/CSV-injection/formula-prefix guards |
| 31 | Tamper-resistant audit logs | **Implemented & Verified** | Append-only `audit_logs`, `AuditLogger`, redacted diffs |
| 32 | Privacy & data governance (DPDP / GDPR) | **Implemented & Verified (Legal Review Pending)** | `data_portability_requests` (export & closure), `messaging_consents`, draft legal pages |
| 33 | Backup and disaster recovery | **Implemented & Verified Locally** | `scripts/backup-local.ps1` / `restore-drill-local.ps1` + `docs/BACKUP_AND_DISASTER_RECOVERY.md` |
| 34 | Performance & 12 GB OCI scalability | **Implemented & Verified Locally** | Bounded workers, paginated queries, `docs/PERFORMANCE_AND_CAPACITY_REPORT.md` |
| 35 | PostgreSQL database architecture | **Implemented & Verified** | Normalized schema, composite FKs, `FORCE RLS`, `apnaexim_app` vs `apnaexim_migrator` |
| 36 | Public marketing website (`apnaexim.com`) | **Implemented & Verified (Phase 6)** | `PublicController`, homepage, product, industry, pricing, contact/demo, resources, legal, SEO |
| 37 | Testing & QA | **Implemented & Verified** | Pest unit/feature/isolation, Playwright + `axe-core`, Pint, PHPStan L6, `tsc`, ESLint |
| 38 | Development standards & prohibitions | **Implemented & Verified** | Zero fabricated claims, zero hardcoded statutory rates, zero live external calls |
| 39 | Implementation phases (P0–P6) | **Implemented & Verified** | All Phases 0–6 delivered incrementally on localhost |
| 40 | Final deliverables & runbooks | **Implemented & Verified** | All Phase 6 acceptance, security, integration, performance, DR & deployment docs |
| 41 | Final execution & incremental governance | **Implemented & Verified** | Living status, changelog, ADRs, and traceability matrix maintained |
