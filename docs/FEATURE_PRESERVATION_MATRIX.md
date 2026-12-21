# Phase 6.2 — Feature Preservation Matrix

All existing Phase 0–6.1 business modules, security controls, RLS policies, and document templates remain intact:

| Domain / Module | Status | Notes |
| :--- | :--- | :--- |
| Multi-tenant PostgreSQL FORCE RLS & Composite FKs | Preserved | Tested via `Phase6_2UxAndDirectDocumentTest` + full Pest suite |
| Global Master Data & HS/ITC-HS Codes | Preserved | Accessible under `More Tools` / `Settings` & Global Search |
| CRM & Business Partners (`/partners`) | Preserved | Primary nav `Contacts`; inline quick-create added |
| Product Catalog & Packaging (`/products`) | Preserved | Accessible via `Inventory` / `More Tools`; inline quick-create added |
| Export Costing Engine & Commercial Chain (`/commercial`) | Preserved | Primary nav `Sales`; direct creation added alongside chain |
| Centralized 41-Template Document Engine (`/documents`) | Preserved | Primary nav `Documents`; categorized filter & search added |
| Shipments, Containers & Freight (`/shipments`) | Preserved | Primary nav `Shipments` |
| Procurement, Imports & Landed Cost (`/procurement`, `/imports`) | Preserved | Primary nav `Purchases` (Business/Enterprise workspace modes) |
| Warehouse, Inventory, Batch Traceability & Quality (`/inventory`, `/quality`) | Preserved | Primary nav `Inventory` / `More Tools` |
| Operational Finance, AR/AP, Banking, LC & Compliance (`/finance`, `/compliance`) | Preserved | Primary nav `Payments` / `More Tools` |
| Reports & Dashboards (`/reports`) | Preserved | Primary nav `Reports` |
| Customer, Supplier & Forwarder Portals | Preserved | Untouched portal routes and isolation |
| SaaS Billing, Razorpay Sandbox, Super Admin, Support, Help Center | Preserved | Untouched routes, policies, and controls |
