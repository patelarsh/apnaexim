# Expodite Competitive Analysis (Public Benchmark)

**Reference Product:** Expodite (`https://www.expodite.in/`) by EnterPi Software Solutions  
**Scope:** Publicly documented workflows from `expodite.in`, feature pages, export ERP, export documentation, and costing & pricing pages. No unauthorized access or proprietary copying.

## 1. Key Product Strengths Observed in Expodite Public Materials
1. **End-to-End Connected Export Lifecycle:** Inquiry → Costing → Quotation → Sales Order → Back-to-Back Procurement → Batch/Expiry Inventory → Shipment → Post-Shipment Documentation → Realization/eBRC.
2. **One-Shipment, Multiple-Document Automation:** Single-point entry of shipment/container/buyer particulars populating Commercial Invoices, Packing Lists, Export Tax Invoices (LUT/IGST), SLI, Bill of Exchange, Bank Negotiation Letters, VGM, Shipment Advice, and Certificate of Origin drafts.
3. **Buyer-Specific Document Formatting:** Configurable templates aligned with buyer or regional mandates without re-entering data.
4. **Dynamic Export Costing & Margin Floor Protection:** Live margin updates as quantities/Incoterms change, dual-currency costing, and margin-floor warnings before quoting.
5. **Tally Companion Architecture:** Operational EXIM workflows live in the platform while statutory accounting remains in Tally via structured synchronization.

## 2. Where ApnaExim Already Matches or Exceeds Expodite (Backend Capability)
- **Full Import & Landed Cost Engine:** ApnaExim already includes end-to-end Import Orders, Bill of Entry worksheets, duty components, and Landed Cost allocation (beyond export-only flows).
- **41-Template Chromium PDF Engine + White-Label Branding:** Supports 3 enterprise template families (`classic_corporate`, `premium_minimal`, `international_trade`), tenant-private MinIO storage, SHA-256 integrity hashes, and immutable finalized snapshots.
- **Multi-Tenant PostgreSQL `FORCE RLS` + 3 Partner Portals:** Dedicated Buyer, Supplier, and Freight Forwarder portals with strict row-level isolation.
- **Self-Service Commercial SaaS:** Built-in subscription plans, usage metering, and Razorpay sandbox billing.

## 3. Usability & Workflow Gaps Addressed in Phase 6.2
1. **Connected Transaction Workspace:** Users previously had to jump across separate modules (`/commercial`, `/procurement`, `/inventory`, `/shipments`, `/finance`) for one export deal. **Solution:** Unified Connected Export Workspace (`/commercial/workspace/{type}/{id}`).
2. **One-Shipment Multi-Document Generator:** Users previously generated PDFs one record at a time. **Solution:** Centralized `Prepare Shipping Documents` workspace (`/documents/shipment-pack`).
3. **Buyer-Specific Document Preferences:** Added per-buyer template family, required fields, packaging display, and terms preferences.
4. **Tally-Inspired Keyboard-First Operation:** Added centralized global shortcuts (`Ctrl+K`, `Alt+N`, `G+H/S/D/P/C`, `?` shortcut guide, `Enter`-to-next-field in editors).
5. **Forward Contract Management Audit:** Verified that `finance_fx_rates` & `export_realizations` exist; forward contract booking/utilization (amount, currency pair, contracted rate, maturity date, settlement reference) is documented as an explicit Phase 4/6.2 extension item if requested.
