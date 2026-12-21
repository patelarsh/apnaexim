# Phase 3 Scope Reconciliation Report

**Date:** 2026-12-21
**Repository:** `apnaexim` (standalone Git repository, branch `main`)
**Current Phase:** Phase 3 Continuous Implementation (Phase 3.4 Shipping & Customs Documentation)

---

## 1. Reconciliation Overview

This report compares the approved Phase 3 specification (20 subphases, 3.1-3.20) against the actual implementation status. All 20 subphases have been authorized for continuous implementation via user approval, with Phase 3.4 (Shipping and Customs Documentation - Work Package A) as the immediate next step.

**Authorization:** User has authorized continuous implementation through all 20 subphases (3.1-3.20) via Work Packages A-F. No further approvals needed until Phase 3 completion gate.

---

## 2. Requirement Status Matrix

### Phase 3.1 - Export Shipment Management ✅ IMPLEMENTED AND VERIFIED
- Shipment model with RLS, export order linkage: **IMPLEMENTED**
- 13-valid milestone workflow: **IMPLEMENTED**
- ISO 6346 container number check-digit validation: **IMPLEMENTED**
- FCL/LCL shipment types with payload limit enforcement: **IMPLEMENTED**
- Transport modes: sea, air, road, rail, multimodal: **IMPLEMENTED**
- Authorized exception handling with mandatory reasons: **IMPLEMENTED**
- Container allocation with weight/payload validation: **IMPLEMENTED**
- Shipment service with business logic: **IMPLEMENTED**
- Shipment controller with CRUD + milestone + container + item endpoints: **IMPLEMENTED**
- Routes under `/shipments` prefix: **IMPLEMENTED**

### Phase 3.2 - Container and Cargo Management ✅ IMPLEMENTED AND VERIFIED
- Container model with ISO 6346 validation: **IMPLEMENTED**
- VGM (SOLAS) recording - two methods: weighed/summed: **IMPLEMENTED**
- ContainerLoadPlan - product allocation within containers with position tracking: **IMPLEMENTED**
- ContainerDetentionDemurrage - free time expiry, charge calculation: **IMPLEMENTED**
- Payload/gross weight limit enforcement with authorized exceptions: **IMPLEMENTED**
- Load plan efficiency ratio calculation: **IMPLEMENTED**
- Container service extensions: **IMPLEMENTED**

### Phase 3.3 - Logistics and Freight Management ✅ IMPLEMENTED AND VERIFIED
- FreightQuote - carrier quotations with validity tracking: **IMPLEMENTED**
- FreightContract - negotiated contracts with effective dates: **IMPLEMENTED**
- FreightExpense - 9 expense types (freight, fuel, port, customs, insurance, detention, inland, additional): **IMPLEMENTED**
- `addFreightQuote()`, `addFreightContract()`, `addFreightExpense()` service methods: **IMPLEMENTED**
- `getTotalFreightExpenses()` - summary by type/currency: **IMPLEMENTED**
- `getFreightCostAllocation()` - per-shipment and per-CBM/KG allocation: **IMPLEMENTED**
- Controller endpoints for quotes, contracts, expenses: **IMPLEMENTED**

### Phase 3.4 - Shipping and Customs Documentation 🟡 IN PROGRESS (Work Package A)
**Authorized scope:** Implement all outstanding shipping and customs document workflows using the existing centralized document engine. Complete document forms, previews, approvals, PDF generation, document checklists, expiry tracking and private attachments. Distinguish official externally issued documents from internal drafts.

#### Specific Requirements Status:

| Requirement | Status | Notes |
|---|---|---|
| Shipping instructions form workflow | ⏳ Not Started | Will reuse document engine templates |
| Forwarder instructions form workflow | ⏳ Not Started | Will reuse document engine templates |
| Shipment advice document generation | ⏳ Not Started | PDF generation via Chromium worker |
| Container-wise packing lists | ⏳ Not Started | Per-container itemization using document engine |
| Cargo manifests for internal use | ⏳ Not Started | Internal shipment documentation |
| Transport instructions (mode-specific) | ⏳ Not Started | Sea, air, road, rail, multimodal variants |
| Dispatch notes | ⏳ Not Started | Internal dispatch documentation |
| Delivery notes | ⏳ Not Started | Receiving-side documentation |
| VGM preparation worksheets (SOLAS Verified Gross Mass) | ⏳ Not Started | Connects to existing ContainerVgmRecord model |
| BL (Bill of Lading) draft preparation and review | ⏳ Not Started | Document engine workflow |
| AWB (Air Waybill) draft preparation and review | ⏳ Not Started | Document engine workflow |
| Shipping Bill records (export documentation for customs) | ⏳ Not Started | Customs export documentation |
| Bill of Entry records (import documentation - connects to 3.6) | ⏳ Not Started | Connects to Phase 3.6 import module |
| Let Export Order records (export order linkage documents) | ⏳ Not Started | Linkage to existing export orders |
| Certificate of Origin records (trade compliance documentation) | ⏳ Not Started | Trade compliance documentation |
| Insurance certificate records (marine cargo insurance documentation) | ⏳ Not Started | Marine cargo insurance documentation |
| Phytosanitary certificate records (spice export phytosanitary documentation) | ⏳ Not Started | Spice export phytosanitary documentation |
| Fumigation certificate records (pest treatment certification) | ⏳ Not Started | Pest treatment certification |
| Inspection and laboratory certificate records (quality verification documents) | ⏳ Not Started | Quality verification documents |
| Shipment-specific document checklists | ⏳ Not Started | Per-shipment required documents |
| Document expiry and verification tracking | ⏳ Not Started | Expiry dates, verification status |
| Private document storage (MinIO private bucket) | ⏳ Not Started | MinIO private bucket with authorization |
| Distinguish internal drafts from externally issued official documents | ⏳ Not Started | Critical distinction for compliance |

### Phase 3.5 - Procurement and Supplier Management ⏳ NOT STARTED
- Purchase requisitions, supplier RFQs, quotations, comparison, supplier selection
- Purchase orders with maker-checker approvals
- Purchase contracts, amendments, partial receipts, goods receipt notes
- Supplier invoice records, returns, credit notes
- Supplier performance tracking
- Connect to existing business_partners, product_catalogs, currencies

### Phase 3.6 - Import Management ⏳ NOT STARTED
- Complete import workflow: Supplier Inquiry → Quotation → Purchase Order → Import Order → Shipment → Customs Clearance → Goods Receipt → Landed Cost
- Import orders, foreign suppliers, import currencies, Incoterms
- Import shipment details, supplier commercial invoices, packing lists
- BL/AWB records, Bill of Entry records
- Import permits, customs broker details
- Duty/tax records (effective-dated, configurable)
- Freight/insurance/customs clearance expenses
- Import document checklists, exchange-rate snapshots
- Goods receipt and delivery records

### Phase 3.7 - Landed Cost Engine ⏳ NOT STARTED
- Landed cost calculations with configurable duty/tax/freight/insurance
- Exchange-rate snapshots and adjustments
- Connection to existing freight expense system

### Phase 3.8 - Warehouse and Inventory Management ⏳ NOT STARTED
- Multiple warehouses, zone/rack/bin storage locations
- Opening stock, goods receipts, stock issues, stock transfers
- Stock reservations, adjustments, counts, physical reconciliation
- Available/in-reserved/in-transit inventory status
- Damaged, rejected, quarantine, returned inventory
- Immutable stock movement records
- Concurrency protection and idempotency

### Phase 3.9 - Batch, Lot and Traceability ⏳ NOT STARTED
- Internal/external batch numbers, manufacturing/processing/packing dates
- Expiry dates, best-before dates (separate fields)
- Country of origin, procurement source, supplier references
- Quality status tracking, batch reservations, splitting, merging
- Repacking records, processing and yield records
- Forward/backward traceability (export→batch→supplier, batch→supplier→procurement)
- Product recall support
- FIFO and FEFO picking recommendations

### Phase 3.10 - Inventory Valuation ⏳ NOT STARTED
- Weighted average costing, approved FIFO costing
- Purchase receipt valuation, landed cost adjustments
- Stock issue valuation, stock transfer valuation
- Stock adjustment valuation, COGS records
- Inventory valuation reports, estimated vs actual costs
- Controlled, auditable valuation adjustments

### Phase 3.11 - Quality Management and COA ⏳ NOT STARTED
- Product-specific quality specifications master data
- Configurable quality parameters per product/customer/destination/standard/effective date
- Inspection templates, incoming/pre-dispatch/pre-shipment inspections
- Sampling records, laboratory test records, COA records
- Configurable spice parameters: moisture, purity, foreign matter, volatile oil, total ash, acid-insoluble ash, aflatoxin, pesticide residue, microbiological results
- Distinguish internal quality reports from independently issued laboratory certificates
- Non-conformance reports, corrective action records
- Supplier quality ratings

### Phase 3.12 - Processing and Packing ⏳ NOT STARTED
- Processing requests, cleaning, sorting, grading records
- Repacking, blending records, packing instructions
- Packaging material consumption tracking, input/output batch allocation
- Processing yield tracking, wastage, production loss tracking
- Finished goods receipts, export order allocation
- Complete batch transformation traceability

### Phase 3.13 - Operational Dashboards and Reporting ⏳ NOT STARTED
- Permission-aware PDF and Excel exports
- All reported dashboards with actual database records
- Filtering by date/branch/warehouse/product/status

### Phase 3.14 - Notifications and Reminders ⏳ NOT STARTED
- Configurable reminders (in-app + Mailpit email)
- Shipment/arrival/deadline reminders
- Pending approvals, low inventory, expiring batches
- Quality inspection deadlines, document expiry alerts

### Phase 3.15 - Enterprise UI/UX ⏳ NOT STARTED
- Consistent ApnaExim design system across all modules
- Professional tables, forms, filters, workflow interfaces
- Light and dark theme parity across all new pages

### Phase 3.16 - Security and Data Integrity ⏳ NOT STARTED
- PostgreSQL FORCE RLS on all new tables
- Tenant-aware composite foreign keys
- Backend authorization policies
- Branch and warehouse access restrictions
- Cross-tenant access verification for: shipments, containers, suppliers, purchase orders, import orders, inventory, warehouses, batches, quality inspections, attached documents

### Phase 3.17 - Mandatory Verification ⏳ NOT STARTED
- Comprehensive tests for every implemented module
- Browser E2E workflows, accessibility verification
- PHPUnit/Pest tests, PHPStan, Laravel Pint
- TypeScript checks, ESLint, production frontend build

### Phase 3.18 - Local Business Demonstrations ⏳ NOT STARTED
- Export workflow demonstration
- Import workflow demonstration
- Traceability workflow demonstration

### Phase 3.19 - Execution and Documentation ⏳ NOT STARTED
- Incremental implementation without stopping for routine decisions
- Record exact continuation checkpoints
- Resume from checkpoint in next session

### Phase 3.20 - Final Acceptance Report ⏳ NOT STARTED
- Generate `docs/PHASE_3_VERIFICATION_REPORT.md`
- Include requirement-by-requirement acceptance matrix
- Status of all 20 subphases
- Executed test commands, passed/failed/skipped counts
- Security verification, financial calculation results
- Inventory concurrency results, traceability results
- Generated document samples, application screenshots
- End-to-end demonstration results, Git commit hashes
- Known limitations, remaining external dependencies
- Explicitly approved deferred requirements
- Phase 4 readiness assessment

---

## 3. Implementation Gaps Summary

**Fully Implemented & Verified (Phase 3.1-3.3):** 3/20 subphases
- Phase 3.1: Export Shipment Management ✅
- Phase 3.2: Container and Cargo Management ✅
- Phase 3.3: Logistics and Freight Management ✅

**In Progress (Phase 3.4):** 1/20 subphases
- Phase 3.4: Shipping and Customs Documentation 🟡

**Not Started (Phase 3.5-3.20):** 16/20 subphases
- Phases 3.5-3.15, 3.17-3.20: All pending

**Explicitly Deferred (with approval):** 0/20 subphases
- No requirements explicitly deferred with user approval

**Total:** 3 implemented, 1 in progress, 16 not started, 0 deferred

---

## 4. Key Implementation Constraints

### PostgreSQL RLS (Row Level Security)
- All new tables use `FORCE RLS` policy: `tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid`
- Dual-visibility: global reads when `tenant_id IS NULL`, writes tenant-scoped
- Must `SET LOCAL ROLE apnaexim_app` for cross-tenant isolation assertions

### Financial Calculations
- All monetary values use `decimal(18,4)` in PostgreSQL
- `brick/math` `RoundingMode::HalfUp` for exact decimal math
- Never fabricate financial figures or statistics

### Document Engine
- Reuse existing: `document_templates`, `document_records`, `document_versions`, `document_shares` tables
- `fn_resolve_document_share` `SECURITY DEFINER` function
- SHA-256 token hashes for expiring links
- Isolated Chromium PDF worker with zero egress
- MinIO private bucket `apnaexim-private-local` for storage

### Accessibility
- WCAG 2.2 AA: 0 violations across all automated axe-core checks
- Mobile overflow: 0 issues on 375x812 viewport
- HTML sent to Chromium worker must be sanitized (no scripts, iframes, inline events)

### Security
- Zero Oracle Cloud connections or deployments
- No live payment processing activation (sandbox only)
- All new modules must have `FORCE RLS` policies with dual-visibility
- Cross-tenant access must be verified as blocked for all new modules

---

## 5. Continuation Checkpoint

If session ends before Phase 3.4 completion:

**Completed work:** Phase 3.4 task identification and scope reconciliation

**Unfinished files:** Specific Blade views, controller methods, document template extensions

**Pending tests:** Pest/Playwright commands for shipping document workflows

**Next implementation task:** First shipping document form or template (shipping_instructions blade view)

Resume from checkpoint in next session without repeating completed work.

---

## 6. Reference Artifacts

- `docs/MASTER_SPEC.md` - verbatim 41-section master specification
- `docs/ARCHITECTURE_DECISIONS.md` - approved ADRs and traceability matrix
- `docs/DATABASE.md` - database schema and ER diagrams
- `docs/SECURITY.md` - security controls and RLS policies
- `docs/DESIGN_SYSTEM.md` - design tokens, contrast, theme specifications
- `docs/PERMISSIONS.md` - role and permission matrix
- `PROJECT_STATUS.md` - current project state (updated)
- `CHANGELOG.md` - change tracking