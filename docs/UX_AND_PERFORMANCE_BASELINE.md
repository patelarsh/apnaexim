# ApnaExim UX & Performance Baseline (`UX_AND_PERFORMANCE_BASELINE.md`)

**Audit Date:** 2026-12-21  
**Environment:** Localhost Docker (`http://localhost:8080`, `phase-6.2-ux-transformation` baseline from `e7b935a`)

## 1. Observed Baseline Cold Page Load Times (Playwright `networkidle`)
| Page | URL | Baseline Load Time |
|---|---|---:|
| Dashboard | `/dashboard` | `9,553 ms` |
| Commercial | `/commercial` | `13,779 ms` |
| Documents | `/documents` | `6,365 ms` |
| Partners | `/partners` | `5,861 ms` |
| Shipments | `/shipments` | `3,004 ms` |
| Finance | `/finance` | `5,988 ms` |

## 2. Identified UX & Performance Root Causes
1. **Navigation Overload:** Flat 29+ link sidebar exposes advanced ERP modules alongside core daily tasks; ordinary exporters cannot immediately find "Create Invoice" or "Record Payment".
2. **Multi-Step Document Creation Friction:** Creating a commercial invoice previously required navigating through Inquiries -> Costing -> Quotations -> Export Orders -> Commercial Invoices (5+ screens, 25+ clicks).
3. **No Global Quick-Create or Synonym-Aware Search:** Users must remember which module owns a record type; `Ctrl+K` only filtered static sidebar links.
4. **Database & Shared-Prop Overhead:** Every Inertia request re-queries tenant/membership/permission metadata without request-level/short-TTL Redis caching, and search/list queries lack dedicated composite trigram/prefix indexes.
5. **Onboarding Friction:** New users are greeted with a dense multi-section compliance form before exploring the workspace.

## 3. Before-Redesign Screenshots
Captured in `docs/screenshots/before-6-2/` (`before-dashboard.png`, `before-commercial.png`, `before-documents.png`, `before-partners.png`, `before-shipments.png`, `before-finance.png`).
