# ApnaExim Performance & Capacity Report (`PERFORMANCE_AND_CAPACITY_REPORT.md`)

**Generated:** 2026-12-21  
**Local Hardware:** Windows Docker Desktop (localhost:8080)  
**Target Production Hardware:** Oracle Cloud Infrastructure (OCI) Single-Node Server — **12 GB RAM** (ARM64/AMD64 compatible modular monolith).

## 1. Observed Local Measurements
- **HTTP Concurrency Benchmark (40 concurrent requests across `/`, `/pricing`, `/login`, `/api/v1/openapi.json`):** `errors=0`, `p50=239.2 ms`, `p95=4047.7 ms`, `p99=4076.2 ms`.
- **Docker Stack Memory Footprint (`docker stats --no-stream`):**
  - `apnaexim-app`: `94.72 MiB` | `apnaexim-horizon`: `316.5 MiB` | `apnaexim-scheduler`: `72.63 MiB`
  - `apnaexim-postgres`: `70.11 MiB` | `apnaexim-redis`: `9.65 MiB` | `apnaexim-nginx`: `20.71 MiB`
  - `apnaexim-minio`: `72.03 MiB` | `apnaexim-mailpit`: `34.67 MiB` | `apnaexim-pdf-worker`: `47.54 MiB`
  - **Combined stack footprint:** `~738 MiB` (well within the planned 12 GB OCI budget).
- **Vite Production Frontend Bundle:** `app-*.js` `469.11 kB` raw / `153.16 kB` gzip; route-split lazy chunks; built in `10.03s`.
- **Full Pest Suite (64 test files, 705 assertions across PostgreSQL):** `85.19s`.
- **Chromium PDF Generation:** Single-invoice / payment receipt A4 PDF rendered in isolated container (`~82.5 kB`, `< 2s`).
- **50-Parallel Document Numbering Concurrency Test:** Verified zero duplicate or skipped invoice sequence numbers under `SELECT ... FOR UPDATE`.
- **Pagination & N+1 Prevention:** All index tables, API v1 endpoints, and report queries use explicit `.limit()` / `.paginate(25)` and indexed composite `(tenant_id, ...)` lookups.

## 2. 12 GB OCI RAM Resource Allocation Budget (Planned)
| Service | Memory Cap | Concurrency / Tuning |
|---|---|---|
| Linux OS + Nginx | `~1.0 GB` | `worker_processes auto`, gzip/brotli static assets |
| PostgreSQL 16 | `~3.5 GB` | `shared_buffers = 2GB`, `work_mem = 16MB`, `max_connections = 100` |
| PHP-FPM (`app`) | `~2.5 GB` | `pm = dynamic`, `pm.max_children = 24`, `memory_limit = 256M` |
| Laravel Horizon + Scheduler | `~1.5 GB` | Separate queues (`notifications`, `default`, `pdf`, `imports`, `ai`) with bounded workers |
| Redis 7 | `~512 MB` | `maxmemory 384mb`, `allkeys-lru` for cache + dedicated queue DB |
| Chromium PDF Worker | `~1.5 GB` | Bounded `PDF_MAX_CONCURRENCY=2`, non-root, zero egress |
| Headroom / OS Cache | `~1.5 GB` | Prevents OOM swap thrashing under burst PDF/import jobs |

> **Honesty Note:** Local Docker Desktop measurements do not guarantee OCI production throughput; repeatable load tests must be executed on the provisioned OCI instance during Phase 7 before onboarding customers.
