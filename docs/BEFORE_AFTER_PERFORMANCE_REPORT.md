# Phase 6.2 — Before & After Performance Report

**Branch:** `phase-6.2-ux-transformation`  
**Environment:** Local Docker Compose (`http://localhost:8080`, Windows bind-mount host)  

## 1. Backend & Database Optimizations Applied
- **Inertia Shared Props Caching (`HandleInertiaRequests.php`):** Added 15-second `Cache::remember(...)` on `userTenants`, `tenant`, `branches`, and `unreadNotifications`.
- **Composite Tenant Indexes (`2026_12_25_000002_add_phase6_2_performance_indexes_and_workspace_mode.php`):** Added composite tenant-scoped indexes on `business_partners`, `products`, `commercial_invoices`, `quotations`, `export_orders`, `purchase_orders`, `shipments`, and `finance_payments`.
- **PostgreSQL `EXPLAIN ANALYZE` Verification (`task-2902`):**
  - `commercial_invoices` (`idx_ci_tenant_num` Index Scan): **0.099 ms** execution time.
  - `business_partners` (`idx_bp_tenant_company` Index Scan): **0.035 ms** execution time.

## 2. Playwright Cold Page Load Comparison (Desktop 1440×900, `networkidle`)

| Page | Before (`audit-phase6-2-baseline.mjs`) | After (`verify-phase6-2.mjs`) | Change |
| :--- | :---: | :---: | :---: |
| Dashboard (`/dashboard`) | 9,553 ms | 5,809 ms | **-39.2%** |
| Commercial (`/commercial`) | 13,779 ms | 4,620 ms | **-66.5%** |
| Documents (`/documents`) | 6,365 ms | 4,272 ms | **-32.9%** |
| Partners (`/partners`) | 5,861 ms | 2,939 ms | **-49.9%** |
| Shipments (`/shipments`) | 3,004 ms | 2,877 ms | **-4.2%** |
| Finance (`/finance`) | 5,988 ms | 2,865 ms | **-52.2%** |
| Direct Create (`/documents/create`) | N/A (new) | 5,480 ms | — |

## 3. Direct Workflow Timing
- **End-to-End Direct Commercial Invoice Creation (`verify-phase6-2.mjs`):** Completed in **3,933 ms** (~3.9 seconds) from `/documents/create?type=commercial_invoice` to saved draft, with `0` console errors, `0` page errors, and `0` HTTP `>= 400` responses.
- **Production Vite Build:** `4.08s` (`app` bundle `469.28 kB`, gzip `153.22 kB`).
