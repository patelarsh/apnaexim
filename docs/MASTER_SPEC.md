# APNAEXIM — GLOBAL EXPORT & IMPORT MANAGEMENT PLATFORM

## 1. Project overview

Develop a complete, enterprise-grade, secure, scalable, multi-tenant SaaS platform named **ApnaExim**, owned and operated by Spaceon.

**Brand:** ApnaExim  
**Tagline:** Global Trade. Simplified.  
**Primary domain:** apnaexim.com  
**Target market:** Indian exporters, importers, merchant exporters, manufacturers, trading companies, freight forwarders and international trade professionals.

The platform must centralize the entire export-import business lifecycle, including customer management, quotations, costing, purchase orders, documentation, shipments, compliance, inventory, financial records, payments and analytics.

The application must be commercially sellable through recurring subscriptions.

Do not create a demonstration application, static dashboard, incomplete prototype or superficial CRUD system. Build a functional production-oriented application with real business logic, persistent databases, proper validation, security controls, automated testing and comprehensive documentation.

---

## 2. Design philosophy and UI/UX requirements

Create a premium, professional, human-designed enterprise SaaS interface.

Take inspiration from the usability and maturity of Stripe, Linear, Zoho, Xero, Odoo and established enterprise software without directly copying their designs.

The application must not look AI-generated.

### Strict design rules

- Avoid excessive gradients.
- Avoid unnecessary glassmorphism.
- Avoid oversized headings inside the application.
- Avoid excessive rounded cards.
- Avoid excessive whitespace that reduces information density.
- Avoid generic AI-generated illustrations.
- Avoid decorative emojis.
- Avoid excessive shadows and animations.
- Avoid repetitive dashboard cards.
- Avoid unnecessary badges.
- Avoid generic marketing copy and exaggerated claims.
- Avoid placing every section inside a card.
- Avoid nonfunctional buttons and placeholder interactions.
- Avoid random colors and inconsistent spacing.
- Avoid fake customer testimonials, statistics and company logos.

### Visual identity

Use a restrained enterprise design system.

- Primary color: #102B46
- Accent color: #087F70
- Main background: #F7F8FA
- Surface: #FFFFFF
- Primary text: #17212E
- Secondary text: #64748B
- Border: #E2E8F0
- Success: #15803D
- Warning: #B45309
- Error: #B91C1C

Typography: Inter or a comparable professional sans-serif typeface.

Use consistent spacing, typography, icons, border radii and component sizing.

Support light and dark themes with accessible contrast.

### Application layout

Implement:

- Collapsible left sidebar.
- Compact top navigation.
- Global search.
- Breadcrumb navigation.
- Company and branch switcher.
- Financial year selector.
- Notification center.
- User profile menu.
- Quick-create menu.
- Keyboard shortcuts.
- Responsive data tables.
- Advanced filters.
- Saved views.
- Column customization.
- Bulk actions.
- Pagination.
- Contextual action menus.
- Document preview panels.
- Accessible forms.
- Loading skeletons.
- Useful empty states.
- Clear error and success messages.

Prioritize desktop productivity while ensuring mobile and tablet usability.

Follow WCAG 2.2 AA accessibility requirements.

---

## 3. Technology architecture

Use a production-grade modular monolith architecture with clearly separated business domains.

### Backend

- Latest supported stable Laravel release.
- Compatible supported PHP version.
- RESTful APIs.
- Service classes.
- Form request validation.
- Authorization policies.
- Domain events.
- Queue-based background processing.
- Database transactions.
- Scheduled jobs.
- API versioning.

### Frontend

- React.
- TypeScript.
- Inertia.js.
- Tailwind CSS.
- shadcn/ui components customized to the ApnaExim design system.
- TanStack Table.
- React Hook Form.
- Zod validation.
- Accessible charting library.
- Lucide icons.

### Infrastructure

- PostgreSQL.
- Redis.
- Laravel Horizon.
- S3-compatible private object storage.
- Chromium-based PDF generation.
- Excel and CSV import/export.
- Docker.
- Nginx.
- GitHub Actions CI/CD.
- Separate development, staging and production environments.

Use supported dependency versions. Verify compatibility before installation.

Do not introduce microservices unless justified by actual scaling requirements.

---

## 4. Multi-tenant SaaS architecture

Implement secure multi-tenancy from the beginning.

Every subscribed organization must have a completely isolated workspace.

Support:

- Multiple organizations.
- Multiple branches.
- Multiple legal entities where permitted by subscription.
- Multiple users.
- Multiple warehouses.
- Organization-specific branding.
- Organization-specific document numbering.
- Organization-specific currencies.
- Organization-specific financial years.
- Organization-specific tax configurations.
- Organization-specific document templates.
- Organization-specific roles and permissions.

Use tenant-aware database constraints, authorization policies and PostgreSQL row-level security where appropriate.

Never trust tenant identifiers supplied by the client.

Tenant context must be resolved and verified on the server.

Enforce tenant isolation across:

- Database queries.
- API endpoints.
- File storage.
- Background jobs.
- Search indexes.
- Cache keys.
- Reports.
- Notifications.
- Webhooks.
- Document generation.
- Imports and exports.

Create automated cross-tenant access tests.

### Domain architecture

- apnaexim.com — Marketing website.
- app.apnaexim.com — Customer application.
- admin.apnaexim.com — Restricted platform administration.
- api.apnaexim.com — Versioned API.
- help.apnaexim.com — Documentation and support.
- status.apnaexim.com — Service status.

Support optional custom domains in future enterprise plans.

---

## 5. Authentication and account management

Implement:

- Secure registration.
- Email verification.
- Secure login.
- Password reset.
- Organization invitations.
- Two-factor authentication using TOTP.
- Recovery codes.
- Session management.
- Device management.
- Login history.
- Account recovery.
- Brute-force protection.
- Rate limiting.
- Suspicious login alerts.
- Session revocation.
- Optional enterprise SSO.
- Passkey support where practical.

Use secure password hashing, preferably Argon2id.

Require MFA for platform administrators.

Never expose sensitive authentication details in API responses.

---

## 6. User roles and permissions

Implement granular role-based access control.

### Platform-level roles

- Super Administrator.
- Platform Administrator.
- Billing Administrator.
- Support Executive.
- Security Auditor.

### Organization-level roles

- Organization Owner.
- Managing Director.
- Export Manager.
- Import Manager.
- Documentation Executive.
- Sales Executive.
- Purchase Executive.
- Logistics Manager.
- Warehouse Manager.
- Accountant.
- Compliance Officer.
- Quality Inspector.
- Viewer.
- External Auditor.

Allow organizations to create custom roles.

Permissions must be configurable at module and action levels.

Include view, create, edit, delete, approve, reject, download, export, share and manage permissions.

Enforce all permissions server-side.

Implement maker-checker approval workflows and separation of duties for sensitive actions.

---

## 7. Super administrator panel

Build a separate, secure platform administration portal.

Include:

- Platform overview.
- Total organizations.
- Active subscriptions.
- Trial accounts.
- Monthly recurring revenue.
- Annual recurring revenue.
- Churn metrics.
- Customer onboarding.
- Organization management.
- Subscription management.
- Plan management.
- Feature flags.
- Usage limits.
- Billing management.
- Payment history.
- Coupon management.
- Refund records.
- Support tickets.
- System announcements.
- Email template management.
- Global master data.
- Document template management.
- Integration configuration.
- Background job monitoring.
- System health.
- Security events.
- Audit logs.
- Data retention management.

Do not give support staff unrestricted access to customer data.

Implement time-limited, authorized and audited support access with appropriate customer consent.

---

## 8. Organization onboarding

Create a guided onboarding wizard.

Collect:

- Legal company name.
- Trade name.
- Organization type.
- Registered address.
- Factory and warehouse addresses.
- Country.
- State.
- Contact information.
- Website.
- GSTIN.
- IEC.
- PAN.
- CIN or LLPIN where applicable.
- RCMC details.
- AD code details.
- LUT details.
- Relevant licenses and registrations.
- Financial year.
- Default currency.
- Time zone.
- Company logo.
- Authorized signatories.
- Bank accounts.
- SWIFT/BIC.
- Payment instructions.
- Default document numbering.
- Default Incoterms.
- Default payment terms.

Allow users to skip nonessential fields and complete them later.

Validate Indian identifiers using appropriate format rules without claiming official verification unless an authorized verification service is used.

---

## 9. Centralized master data

Create reusable master records for:

- Countries.
- States.
- Cities.
- Currencies.
- Exchange rates.
- Ports.
- Airports.
- Inland container depots.
- Units of measurement.
- HS and ITC-HS codes.
- HSN codes.
- Product categories.
- Packaging types.
- Container types.
- Shipping lines.
- Airlines.
- Freight forwarders.
- Customs brokers.
- Banks.
- Incoterms.
- Payment terms.
- Tax rates.
- Document types.
- Certification authorities.
- Inspection agencies.
- Transport modes.
- Export promotion councils.

Maintain source information, version history and effective dates for regulatory master data.

Allow organization-specific overrides where legally appropriate.

Never assume that an HS code, tax rate or regulatory rule remains permanently valid.

---

## 10. CRM and business partner management

Create a complete international trade CRM.

Support:

- Leads.
- Prospects.
- Buyers.
- Importers.
- Exporters.
- Suppliers.
- Manufacturers.
- Consignees.
- Notify parties.
- Agents.
- Distributors.
- Freight forwarders.
- Customs brokers.
- Inspection agencies.

Each business partner profile should support:

- Company information.
- Multiple contacts.
- Billing addresses.
- Shipping addresses.
- Country.
- Tax identification.
- Registration details.
- Bank details.
- Payment terms.
- Credit limits.
- Preferred currency.
- Communication history.
- Notes.
- Attachments.
- Quotations.
- Orders.
- Shipments.
- Outstanding balances.
- Risk and compliance review records.

Include lead pipelines, follow-up reminders and activity timelines.

Provide duplicate detection and bulk import/export.

---

## 11. Product and catalog management

Support physical goods across industries including spices, agriculture, textiles, chemicals, ceramics, engineering goods and general merchandise.

Product fields:

- Product name.
- SKU.
- Internal product code.
- Description.
- HS code.
- ITC-HS code.
- HSN code.
- Country of origin.
- Product category.
- Product specifications.
- Grade.
- Quality parameters.
- Unit of measurement.
- Purchase price.
- Selling price.
- Currency.
- Net weight.
- Gross weight.
- Packaging dimensions.
- Packaging type.
- Shelf life.
- Storage conditions.
- Batch number.
- Lot number.
- Manufacturing date.
- Expiry date.
- Product photographs.
- Technical data sheets.
- Certificates.
- Supplier information.
- Regulatory restrictions.

Support configurable product attributes for different industries.

Maintain historical snapshots so changes to product master data do not alter finalized documents.

---

## 12. Export costing and pricing engine

Build an advanced export costing calculator.

Support:

- Product procurement cost.
- Processing cost.
- Packaging cost.
- Labeling cost.
- Inland transportation.
- Loading charges.
- Customs clearance.
- Documentation charges.
- Port handling.
- Terminal handling.
- Ocean freight.
- Air freight.
- Insurance.
- Inspection charges.
- Certification charges.
- Bank charges.
- Agent commission.
- Financing cost.
- Miscellaneous expenses.
- Contingency.
- Profit margin.
- Markup.
- Exchange rate.
- Currency fluctuation buffer.

Support Incoterms 2020:

- EXW.
- FCA.
- CPT.
- CIP.
- DAP.
- DPU.
- DDP.
- FAS.
- FOB.
- CFR.
- CIF.

Validate transport-mode compatibility and clearly distinguish seller and buyer cost responsibilities.

Support:

- Per kilogram costing.
- Per metric ton costing.
- Per carton costing.
- Per unit costing.
- Per container costing.
- Multi-product costing.
- Margin analysis.
- Break-even analysis.
- Cost comparison.
- Exchange-rate sensitivity.
- Estimated landed cost.
- Estimated import duties.

Use decimal arithmetic for financial calculations.

Store calculation inputs, formulas and exchange-rate snapshots.

Clearly label estimated duties, taxes and freight charges.

---

## 13. Sales and export order management

Implement the complete sales lifecycle:

Lead → Inquiry → Quotation → Negotiation → Proforma Invoice → Purchase Order → Sales Contract → Export Order → Production/Procurement → Packing → Shipment → Commercial Invoice → Payment → Closure.

Support:

- Multiple products per order.
- Partial shipments.
- Split shipments.
- Multiple invoices.
- Multiple purchase orders.
- Order amendments.
- Approval workflows.
- Discounts.
- Additional charges.
- Advance payments.
- Outstanding balances.
- Currency conversion.
- Delivery schedules.
- Order attachments.
- Order activity history.
- Order profitability.

Create clear status transitions with authorization and audit logging.

Prevent accidental duplicate invoices and shipments.

---

## 14. Import and purchase management

Implement the import lifecycle:

Purchase Inquiry → Supplier Quotation → Purchase Order → Supplier Proforma Invoice → Payment/LC → Shipment → Arrival → Customs Clearance → Goods Receipt → Landed Cost → Supplier Settlement.

Support:

- Supplier quotation comparison.
- Purchase orders.
- Import orders.
- Supplier invoices.
- Freight expenses.
- Insurance expenses.
- Bill of Entry records.
- Customs duty records.
- IGST records.
- Port expenses.
- Demurrage and detention records.
- Goods receipt notes.
- Quality inspections.
- Landed cost allocation.
- Purchase returns.
- Supplier payments.

Support landed cost allocation by quantity, weight, volume or value.

Maintain links between imports, inventory and financial records.

---

## 15. Centralized document generation engine

This is the core feature of ApnaExim.

Users must enter information once and reuse it across the complete shipment and documentation lifecycle.

Build a reusable document engine that supports:

- Dynamic templates.
- Organization branding.
- Logos.
- Letterheads.
- Custom fields.
- Conditional sections.
- Configurable tables.
- Page headers and footers.
- Page numbering.
- Multiple currencies.
- Multiple languages.
- A4 and Letter formats.
- Print-ready PDFs.
- Excel export where applicable.
- Digital signature workflows.
- Document versioning.
- Draft and finalized states.
- Approval workflows.
- Document numbering.
- Revision history.
- QR-based verification with controlled information disclosure.
- Secure document sharing.
- Document duplication.
- Bulk document generation.
- Document bundles.

Generate PDFs using professional HTML/CSS print templates and a reliable Chromium rendering engine.

Ensure documents have correct pagination, repeating table headers, consistent alignment and no clipped content.

### Commercial documents

- Inquiry.
- Quotation.
- Proforma Invoice.
- Sales Contract.
- Purchase Order.
- Commercial Invoice.
- Tax Invoice.
- Export Invoice.
- Packing List.
- Combined Invoice and Packing List.
- Delivery Challan.
- Debit Note.
- Credit Note.
- Purchase Invoice.
- Receipt Voucher.
- Payment Advice.

### Shipping and logistics documents

- Shipping Instructions.
- Shipping Order records.
- Booking Request.
- Container Loading List.
- Container Packing List.
- Shipment Advice.
- Cargo Details.
- Dispatch Note.
- Transport Instructions.
- Freight Forwarder Instructions.
- Verified Gross Mass declaration preparation.
- Bill of Lading draft data.
- Air Waybill draft data.
- Delivery Order records.
- Cargo manifest preparation where applicable.

### Banking and payment documents

- Bill of Exchange.
- Bank covering letter.
- Document submission letter.
- Letter of Credit checklist.
- Documentary Collection checklist.
- Payment Request.
- Beneficiary Certificate where appropriate.
- Remittance records.
- eBRC record management.
- Export realization tracking.

### Compliance and certificate workflows

- Certificate of Origin application preparation.
- Preferential Certificate of Origin application preparation.
- Phytosanitary Certificate application preparation.
- Fumigation Certificate request.
- Certificate of Analysis records.
- Health Certificate request.
- Inspection Certificate request.
- Insurance Certificate records.
- Weight Certificate request.
- Quality Certificate records.
- Halal and Kosher certificate records.
- Organic certification records.
- MSDS/SDS records.
- Dangerous goods declaration preparation where applicable.
- Shipping Bill data preparation and records.
- Bill of Entry data preparation and records.
- Customs declaration supporting data.

Clearly distinguish between:

1. Documents that an exporter may legitimately issue.
2. Drafts or applications requiring external submission.
3. Official documents issued by authorized authorities, banks, carriers, laboratories or certification agencies.

Never generate fake government certificates, official approval numbers, customs acknowledgments or carrier-issued documents.

Do not present internally generated documents as government-issued or externally certified.

### Document lifecycle

Draft → Under Review → Approved → Finalized → Issued/Shared → Amended/Cancelled → Archived.

Finalized documents must be immutable.

Corrections must create controlled revisions or legally appropriate adjustment documents.

---

## 16. Shipment and logistics management

Support:

- Sea freight.
- Air freight.
- Road transport.
- Rail transport.
- Multimodal transport.
- Courier shipments.

Shipment information:

- Shipment number.
- Linked export/import orders.
- Shipping line.
- Freight forwarder.
- Customs broker.
- Vessel.
- Voyage.
- Flight number.
- Booking reference.
- Port of loading.
- Port of discharge.
- Place of receipt.
- Final destination.
- ETD.
- ETA.
- Actual departure.
- Actual arrival.
- Container number.
- Seal number.
- Container type.
- Number of packages.
- Gross weight.
- Net weight.
- CBM.
- Freight terms.
- BL/AWB reference.
- Shipping Bill reference.
- Bill of Entry reference.
- Customs clearance status.
- Delivery status.

Support multiple containers and shipments per order.

Include shipment timelines, milestone tracking, delay alerts and document readiness checklists.

Integrate tracking services only through legitimate, supported APIs.

Distinguish manually entered shipment statuses from externally verified tracking events.

---

## 17. Container and packaging calculator

Implement:

- Carton volume calculation.
- CBM calculation.
- Total shipment volume.
- Net and gross weight.
- Pallet calculation.
- Volumetric weight.
- Chargeable air freight weight.
- Container utilization estimates.
- Packaging optimization.
- Mixed-product loading estimates.

Support standard container types and configurable dimensions.

Allow users to configure carrier-specific volumetric weight factors.

Display assumptions and warnings for payload limits, stacking constraints and packaging requirements.

Do not represent estimated loading plans as certified safe loading instructions.

---

## 18. Inventory and warehouse management

Implement:

- Multiple warehouses.
- Stock receipts.
- Stock issues.
- Stock transfers.
- Stock adjustments.
- Batch tracking.
- Lot tracking.
- Serial tracking where relevant.
- Manufacturing and expiry dates.
- Stock reservations.
- Available stock.
- Committed stock.
- Reorder levels.
- Inventory valuation.
- Goods receipt notes.
- Pick lists.
- Packing lists.
- Damaged stock.
- Quality hold stock.
- Stock reconciliation.

Maintain an immutable stock movement ledger.

Prevent negative inventory unless explicitly configured and authorized.

Support FIFO, FEFO and weighted-average workflows where appropriate.

---

## 19. Quality management

Support industry-specific quality workflows.

Include:

- Product specifications.
- Quality inspection plans.
- Sample records.
- Laboratory records.
- Test parameters.
- Certificate of Analysis attachments.
- Supplier quality history.
- Batch inspection.
- Pass/fail results.
- Nonconformance reports.
- Corrective actions.
- Quality approval.
- Shipment release.

For agricultural and spice products, support configurable parameters such as moisture, purity, foreign matter, pesticide residue, microbiological results, aflatoxin and other applicable specifications.

Never fabricate laboratory results or certificates.

---

## 20. Finance and accounting

Implement trade-focused financial management.

Support:

- Accounts receivable.
- Accounts payable.
- Customer ledgers.
- Supplier ledgers.
- Bank accounts.
- Advance payments.
- Partial payments.
- Payment allocations.
- Outstanding invoices.
- Credit notes.
- Debit notes.
- Expense management.
- Freight expenses.
- Commission expenses.
- Bank charges.
- Foreign exchange gains and losses.
- Order profitability.
- Shipment profitability.
- Aging reports.
- Cash flow reports.
- Tax summaries.
- Financial year closing.
- Bank reconciliation workflows.

If implementing full accounting, use a balanced double-entry general ledger with a chart of accounts, journal entries, trial balance and financial statements.

Do not label incomplete transaction tracking as full statutory accounting.

Use decimal data types, transactional posting and immutable financial audit trails.

Support accounting integration with Tally, Zoho Books and other supported systems.

---

## 21. International payment management

Support:

- Advance payment.
- Telegraphic Transfer.
- Letter of Credit.
- Documentary Collection.
- Documents Against Payment.
- Documents Against Acceptance.
- Open Account.
- Partial payment.
- Credit terms.

Include:

- Payment schedules.
- Due dates.
- Bank references.
- Remittance references.
- Exchange-rate snapshots.
- Payment reconciliation.
- LC expiry reminders.
- LC document checklist.
- Discrepancy tracking.
- Export proceeds realization tracking.
- Outstanding payment reminders.

Do not act as an unlicensed payment intermediary or foreign exchange provider.

---

## 22. Indian export-import compliance

Design a configurable compliance module for Indian businesses.

Support relevant workflows and records relating to:

- DGFT.
- IEC.
- ICEGATE.
- Indian Customs.
- GST.
- LUT.
- IGST.
- E-invoicing.
- E-way bills.
- AD codes.
- RCMC.
- Export promotion councils.
- Certificate of Origin.
- eBRC.
- EDPMS.
- IDPMS.
- RoDTEP.
- Duty Drawback.
- Advance Authorization.
- EPCG.
- FSSAI.
- APEDA.
- Spices Board.
- Plant quarantine.
- Restricted and prohibited goods.
- SCOMET classification review.

Implement regulatory rules using versioned, configurable rules with effective dates and source references.

Do not hardcode changing regulatory thresholds or assume that all requirements apply to every exporter.

Support compliance checklists based on:

- Product.
- HS code.
- Origin country.
- Destination country.
- Transport mode.
- Shipment value.
- Incoterm.
- Payment method.
- Exporter registration status.

Official submissions must use authorized integrations or clearly identified manual submission workflows.

Never claim direct government integration unless access, credentials, authorization and integration testing have been completed.

Require qualified trade and compliance professionals to review regulatory functionality before production launch.

---

## 23. Compliance calendar and reminders

Implement reminders for:

- IEC-related requirements.
- LUT renewal.
- RCMC expiry.
- License expiry.
- Certificate expiry.
- Insurance expiry.
- Payment due dates.
- Shipment deadlines.
- LC expiry.
- Export realization deadlines.
- Regulatory filing deadlines.
- Product expiry.
- Inspection dates.

Support configurable reminders through in-app notifications, email and authorized messaging integrations.

Store notification delivery status and retry history.

---

## 24. Reporting and analytics

Create meaningful, actionable reports.

### Sales reports

- Monthly export sales.
- Country-wise sales.
- Buyer-wise sales.
- Product-wise sales.
- Salesperson performance.
- Quotation conversion.
- Order status.

### Logistics reports

- Active shipments.
- Shipment delays.
- Freight costs.
- Container utilization.
- Delivery performance.
- Shipment profitability.

### Financial reports

- Receivables.
- Payables.
- Aging analysis.
- Cash flow.
- Revenue by currency.
- Foreign exchange variance.
- Profit margins.
- Expense breakdown.

### Inventory reports

- Stock summary.
- Batch inventory.
- Inventory valuation.
- Low stock.
- Expiring stock.
- Stock movement.

### Compliance reports

- Missing documents.
- Expiring licenses.
- Pending approvals.
- Outstanding compliance tasks.

Support date filters, saved reports, PDF export, Excel export and scheduled report delivery.

All reports must respect tenant and role permissions.

---

## 25. Customer dashboard

Build a professional operational dashboard using actual database records.

Display:

- Export order value.
- Import order value.
- Active shipments.
- Pending documentation.
- Outstanding receivables.
- Outstanding payables.
- Upcoming deadlines.
- Recent transactions.
- Pending approvals.
- Sales trends.
- Shipment timeline.
- Compliance alerts.
- Recent activity.

Allow users to customize widgets according to their role.

Do not populate production dashboards with fake metrics.

---

## 26. Buyer and supplier portal

Create an optional external business partner portal.

Authorized buyers should be able to:

- View shared quotations.
- Accept or reject quotations.
- View order status.
- View shipment status.
- Download authorized documents.
- View outstanding invoices.
- Submit inquiries.
- Communicate with the exporter.

Authorized suppliers should be able to:

- View purchase orders.
- Submit quotations.
- Upload supplier invoices.
- Upload certificates.
- Update fulfillment information.

External users must only access explicitly shared records.

Use expiring secure links or authenticated portal access.

---

## 27. Subscription and SaaS billing

Implement centralized subscription management.

Support configurable plans:

- Free Trial.
- Starter.
- Professional.
- Business.
- Enterprise.

Plan limits may include:

- Number of users.
- Number of organizations.
- Number of branches.
- Monthly document generation.
- Storage.
- API usage.
- Advanced reports.
- AI credits.
- Custom templates.
- Integrations.
- Priority support.

Implement:

- Monthly subscriptions.
- Annual subscriptions.
- Trial periods.
- Upgrades.
- Downgrades.
- Renewals.
- Cancellation.
- Grace periods.
- Coupons.
- GST billing where applicable.
- Subscription invoices.
- Payment history.
- Failed payment handling.
- Webhook verification.
- Idempotent payment processing.
- Feature entitlement checks.

Integrate Razorpay or another eligible Indian payment provider.

Support international billing through an eligible provider when required.

Never store raw card details.

Do not hardcode subscription pricing.

Expired subscriptions must follow a documented grace-period, read-only access and data-retention policy.

---

## 28. AI and intelligent automation

Implement optional AI features as productivity tools.

Support:

- Purchase order extraction.
- Invoice data extraction.
- OCR for uploaded documents.
- Document classification.
- Suggested product descriptions.
- Suggested HS codes for human review.
- Missing field detection.
- Document consistency checks.
- Commercial email drafting.
- Shipment summary generation.
- Compliance checklist assistance.
- Natural-language report queries with permission controls.

AI must never autonomously approve compliance decisions, finalize documents, submit government filings or execute financial transactions.

Require human confirmation for consequential actions.

Display confidence and source information where available.

Treat uploaded documents and extracted content as untrusted data.

Protect against prompt injection and unauthorized tool execution.

Minimize sensitive information sent to external AI services.

Provide organization-level controls to disable AI processing.

---

## 29. Integration architecture

Create a modular integration framework.

Potential integrations:

- Razorpay.
- Stripe, subject to eligibility.
- Tally.
- Zoho Books.
- Email providers.
- WhatsApp Business API.
- Exchange-rate providers.
- Shipping tracking providers.
- Freight providers.
- Authorized GST service providers.
- Authorized government services.
- Cloud storage providers.
- Digital signature providers.
- OpenAI API.

Every integration must support:

- Encrypted credentials.
- Secure OAuth where available.
- Connection status.
- Configuration validation.
- Retry policies.
- Rate-limit handling.
- Webhook signature verification.
- Idempotency.
- Integration logs.
- Failure notifications.
- Disconnect and credential revocation.

Never create fake integration success responses.

Where external credentials or approvals are unavailable, provide a clearly marked disabled integration with documented setup requirements.

---

## 30. Enterprise security requirements

Security is mandatory, not optional.

Follow OWASP ASVS Level 2 as a baseline, with stronger controls for privileged administration and financial workflows.

Implement:

- HTTPS everywhere.
- TLS 1.2 or newer.
- HSTS.
- Content Security Policy.
- Secure cookies.
- HttpOnly cookies.
- Appropriate SameSite settings.
- CSRF protection.
- XSS prevention.
- SQL injection prevention.
- SSRF prevention.
- IDOR prevention.
- Mass-assignment protection.
- Secure CORS configuration.
- API rate limiting.
- Request validation.
- Output encoding.
- Secure file upload handling.
- Malware scanning.
- File size restrictions.
- MIME and file signature validation.
- Private object storage.
- Expiring signed download URLs.
- Encryption at rest.
- Field-level encryption for sensitive data.
- Secret management.
- Key rotation.
- Least-privilege database access.
- MFA for administrators.
- Tenant isolation.
- Server-side authorization.
- Security event logging.
- Dependency vulnerability scanning.
- Static application security testing.
- Dynamic application security testing.
- Software bill of materials.
- Secure production configuration.

Do not expose stack traces, secrets, credentials or internal infrastructure information.

Do not log passwords, access tokens, recovery codes, raw banking credentials or unnecessary personal data.

Protect PDF rendering and file processing workers through isolation and restricted network access.

Implement protection against unauthorized access to documents even when their identifiers or URLs are known.

Never use default production credentials.

Require an independent penetration test and remediation of critical and high-risk findings before commercial production launch.

---

## 31. Audit logs and activity history

Maintain tamper-resistant audit records for:

- Login attempts.
- Permission changes.
- User invitations.
- Company changes.
- Document creation.
- Document revisions.
- Document approvals.
- Document downloads.
- Financial postings.
- Payment allocations.
- Subscription changes.
- Integration changes.
- Administrative access.
- Data exports.
- Data deletion requests.

Capture:

- Actor.
- Tenant.
- Action.
- Resource.
- Timestamp.
- Request identifier.
- Relevant before/after values with sensitive information redacted.

Prevent ordinary users from modifying audit records.

Implement configurable retention and controlled audit exports.

---

## 32. Privacy and data governance

Design the platform to support applicable privacy obligations, including India's Digital Personal Data Protection framework and GDPR where applicable.

Implement:

- Privacy notice.
- Terms of service.
- Data processing agreements where required.
- Consent management where applicable.
- Data minimization.
- Purpose limitation.
- Data access requests.
- Data correction requests.
- Data export.
- Account closure.
- Data deletion workflows.
- Retention policies.
- Legal holds.
- Subprocessor records.
- Incident response procedures.
- Configurable data residency where commercially supported.

Do not claim legal compliance or security certification without proper assessment.

Ensure customer data is not sold or shared without an appropriate lawful basis.

---

## 33. Backup and disaster recovery

Implement:

- Automated database backups.
- Point-in-time recovery where supported.
- Encrypted backup storage.
- Object storage versioning.
- Backup retention policies.
- Disaster recovery procedures.
- Restore testing.
- Infrastructure monitoring.
- Application health checks.
- Error tracking.
- Queue monitoring.
- Database monitoring.
- Incident alerting.

Define initial recovery targets:

- Target RPO: 1 hour or less.
- Target RTO: 4 hours or less.

Validate these targets through actual restore and recovery tests before making contractual commitments.

---

## 34. Performance and scalability

Implement:

- Efficient database indexing.
- Tenant-aware caching.
- Server-side pagination.
- Query optimization.
- Prevention of N+1 queries.
- Background document generation.
- Chunked data imports.
- Asynchronous exports.
- CDN for public assets.
- Optimized images.
- Lazy loading.
- Connection pooling where appropriate.
- Horizontal scaling support.
- Queue worker scaling.
- Resource usage monitoring.

Design for growth from small exporters to enterprise organizations.

Perform realistic load testing using synthetic multi-tenant data.

Document actual performance results rather than making unsupported scalability claims.

---

## 35. Database architecture

Create a normalized, properly indexed PostgreSQL database.

Include domains and tables for:

- Tenants.
- Organizations.
- Branches.
- Users.
- Memberships.
- Roles.
- Permissions.
- Invitations.
- Sessions.
- Subscription plans.
- Subscriptions.
- Subscription invoices.
- Payments.
- Feature entitlements.
- Customers.
- Suppliers.
- Contacts.
- Addresses.
- Products.
- Product attributes.
- HS codes.
- Product batches.
- Warehouses.
- Inventory movements.
- Leads.
- Inquiries.
- Quotations.
- Quotation items.
- Sales orders.
- Sales order items.
- Purchase orders.
- Purchase order items.
- Export orders.
- Import orders.
- Costing sheets.
- Costing items.
- Commercial invoices.
- Invoice items.
- Packing lists.
- Packages.
- Shipments.
- Shipment items.
- Containers.
- Shipment milestones.
- Certificates.
- Compliance rules.
- Compliance tasks.
- Document templates.
- Document versions.
- Document approvals.
- Document sequences.
- Document shares.
- Bank accounts.
- Financial accounts.
- Journal entries.
- Journal lines.
- Receivables.
- Payables.
- Payment allocations.
- Exchange rates.
- Expenses.
- Quality inspections.
- Notifications.
- Integrations.
- Webhook events.
- Support tickets.
- Audit logs.
- Attachments.
- Activity logs.

Use appropriate foreign keys, unique constraints, tenant-scoped relationships, decimal precision and timestamps.

Use UUIDs or ULIDs where appropriate, but never treat unguessable identifiers as authorization.

Implement safe concurrent document numbering.

Store financial and finalized document snapshots.

Use soft deletion only where appropriate. Do not use it to bypass legal retention or permanent deletion requirements.

---

## 36. Public marketing website

Create a premium, conversion-focused marketing website.

Pages:

- Home.
- Features.
- Export Documentation.
- Export Management.
- Import Management.
- Shipment Management.
- Export Costing.
- Finance.
- Compliance.
- Industries.
- Pricing.
- Integrations.
- Security.
- About.
- Contact.
- Book a Demo.
- Help Center.
- Blog.
- Login.
- Register.
- Privacy Policy.
- Terms of Service.
- Refund and Cancellation Policy.

Use genuine product screenshots after application development.

Use concise, professional content.

Do not fabricate testimonials, customer counts, certifications, partner logos or product capabilities.

Implement SEO metadata, structured data where appropriate, sitemap, robots configuration, canonical URLs and optimized page performance.

---

## 37. Testing and quality assurance

Implement:

- Unit tests.
- Feature tests.
- API tests.
- Integration tests.
- End-to-end tests.
- Authorization tests.
- Tenant isolation tests.
- Financial calculation tests.
- Document rendering tests.
- Concurrent numbering tests.
- Inventory consistency tests.
- Subscription entitlement tests.
- Webhook idempotency tests.
- Accessibility tests.
- Security tests.
- Load tests.
- Backup restoration tests.

Use Pest or PHPUnit for Laravel and Playwright for browser-based testing.

Test complete real-world export and import scenarios.

Include edge cases:

- Partial shipments.
- Multiple currencies.
- Exchange-rate changes.
- Duplicate payment webhooks.
- Concurrent document creation.
- Subscription expiration.
- Unauthorized document access.
- Cross-tenant access attempts.
- Invalid file uploads.
- Failed external integrations.
- Document amendments.
- Financial rounding.
- Cancelled orders.
- Returned inventory.

Do not mark a feature complete until its acceptance criteria and tests pass.

---

## 38. Development standards

Follow:

- SOLID principles.
- Clean code.
- Modular architecture.
- Strict TypeScript.
- Laravel coding standards.
- Consistent naming conventions.
- Reusable UI components.
- Centralized business logic.
- Server-side validation.
- Database migrations.
- Environment-based configuration.
- Secure secret handling.
- Structured logging.
- Consistent API responses.
- OpenAPI documentation.
- Meaningful error handling.
- Automated formatting and linting.

Do not:

- Hardcode credentials.
- Hardcode tenant identifiers.
- Hardcode financial totals.
- Hardcode regulatory rates.
- Hardcode subscription permissions.
- Use fake APIs in production.
- Create nonfunctional buttons.
- Suppress errors silently.
- Disable security controls to make tests pass.
- Leave critical functionality as TODO comments.
- Claim implementation is complete without verification.

Use clearly labeled synthetic seed data only in development and demonstration environments.

---

## 39. Implementation phases

### Phase 1 — Foundation

- Repository setup.
- Architecture documentation.
- Database design.
- Authentication.
- Multi-tenancy.
- Organization onboarding.
- Roles and permissions.
- Design system.
- Application shell.
- Super administrator foundation.

### Phase 2 — Commercial MVP

- Customer management.
- Supplier management.
- Product management.
- Master data.
- Quotations.
- Proforma invoices.
- Commercial invoices.
- Packing lists.
- Export costing.
- Export orders.
- Document generation.
- PDF downloads.
- Subscription billing.
- Audit logging.

### Phase 3 — Operational ERP

- Shipment management.
- Container calculations.
- Purchase management.
- Import management.
- Inventory.
- Warehouse management.
- Quality management.
- Payment tracking.
- Reports.

### Phase 4 — Compliance and integrations

- Compliance engine.
- Certificate workflows.
- Regulatory master data.
- Accounting integrations.
- Authorized government integrations.
- Freight tracking integrations.
- External portals.

### Phase 5 — Enterprise automation

- Advanced approvals.
- AI assistance.
- OCR.
- Advanced analytics.
- Enterprise SSO.
- Custom domains.
- API access.
- Workflow automation.

Each phase must be functional, tested and deployable before progressing.

---

## 40. Final deliverables

Provide:

1. Complete application source code.
2. Database migrations.
3. Database relationship diagrams.
4. Architecture documentation.
5. Software requirements specification.
6. API documentation.
7. Environment configuration example.
8. Docker configuration.
9. CI/CD workflows.
10. Automated test suite.
11. Deployment guide.
12. Administrator guide.
13. Customer user guide.
14. Security documentation.
15. Threat model.
16. Backup and recovery guide.
17. Integration setup guides.
18. Regulatory source and verification register.
19. Document template catalog.
20. Production readiness checklist.
21. Known limitations and outstanding dependencies.
22. Commercial launch checklist.

---

## 41. Final execution instructions

Act as a senior software architect, enterprise SaaS engineer, UI/UX designer, database architect, application security engineer and international trade software specialist.

Before writing application code:

1. Analyze the complete requirements.
2. Inspect the existing repository, if any.
3. Identify dependencies and regulatory uncertainties.
4. Create the system architecture.
5. Define tenant isolation strategy.
6. Create the database ER diagram.
7. Define the permission matrix.
8. Define module boundaries.
9. Create the route and page inventory.
10. Define document generation architecture.
11. Create the threat model.
12. Establish acceptance criteria.
13. Create a phased implementation backlog.

Then begin implementation with Phase 1.

Maintain a project status file showing implemented, tested, pending, blocked and externally dependent functionality.

Do not attempt to generate the entire application as one superficial response.

Implement the platform incrementally, with working code and automated tests for each module.

Preserve previously working functionality during subsequent development.

Ask for clarification only when a decision materially affects security, legal compliance, financial correctness or architecture.

Make reasonable, documented decisions for minor implementation details.

Never falsely claim that the platform is production-ready, fully secure, legally compliant or certified.

The final result must be a mature, commercially viable, professional export-import management SaaS that real businesses can use for their daily international trade operations.

**Product: ApnaExim**

**Developed by Spaceon**

**Global Trade. Simplified.**
