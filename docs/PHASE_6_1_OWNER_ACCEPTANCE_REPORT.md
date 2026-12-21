# ApnaExim Phase 6.1 Owner Acceptance & Pre-Deployment Readiness Report

**Generated:** 2026-12-21  
**Environment:** Localhost Docker (`http://localhost:8080`) — Zero Oracle Cloud connections, zero DNS changes, zero live payments, zero real customer emails or government filings.  
**Purpose:** Final owner acceptance package prior to Phase 7 (Oracle Cloud Deployment) authorization.

---

## 1. Owner Review Environment (11 Isolated Synthetic Accounts)
Seeded via `database/seeders/OwnerReviewSeeder.php` (strictly excluded from `DatabaseSeeder.php` and production):
- Platform Super Administrator (`superadmin@apnaexim.example.test`)
- Organization Owner (`pilot-owner@origintra.example.test`)
- Export Documentation, Procurement, Warehouse, Quality, Finance, and Compliance Employees
- Buyer Portal (`buyer@albarakah.example.test`), Supplier Portal (`supplier@unjhaagro.example.test`), and Freight Forwarder Portal (`forwarder@kaverifreight.example.test`)
- Complete login instructions & checklists: `docs/OWNER_ACCEPTANCE_GUIDE.md`

---

## 2. Document Template Quality Audit (41 Templates + Multi-Page Unicode)
- **All 41 templates** + **35-item multi-page Unicode stress test (`3` pages)** rendered via isolated Chromium (`PdfRendererClient`) into `docs/samples/phase6-1/`.
- Full inventory with page counts and file sizes: `docs/DOCUMENT_TEMPLATE_INVENTORY.md`.
- **Defects found & fixed during audit:** Added defensive `??` fallbacks for `shipment_mode`, `incoterm`, `subtotal`, `discount_amount`, `additional_charges`, `tax_amount`, and `generated_at` in `resources/views/pdf/trade_document.blade.php`.

---

## 3. Backup, Recovery, Performance & Security Verification
- **Linux Ubuntu OCI Backup & Restore Scripts:** `scripts/backup-prod.sh` (OpenSSL AES-256-CBC encrypted `pg_dump`) & `scripts/restore-drill-prod.sh` (isolated `apnaexim_restore_drill` verification).
- **Local PostgreSQL Restore Drill:** `RESTORE_DRILL_OK rls_tables=138 tenants=1 elapsed_ms=4172`.
- **Measured Performance (`docs/PERFORMANCE_AND_CAPACITY_REPORT.md`):**
  - 40 concurrent HTTP requests: `errors=0`, `p50=239.2 ms`, `p95=4047.7 ms`, `p99=4076.2 ms`.
  - Combined 9-container Docker footprint: `~738 MiB` (`docker stats --no-stream`), compatible with 12 GB OCI budget.
- **SBOM & Security:** `docs/sbom-composer.json` & `docs/sbom-npm.json` generated; `composer audit` = `0` advisories; `npm audit --audit-level=high` = `0` vulnerabilities; `docs/SECURITY_AUDIT_REPORT.md`.

---

## 4. Commercial Decisions & External Blockers
- **24 Unresolved Owner Decisions:** `docs/OWNER_DECISIONS_REQUIRED.md` (legal entity details, pricing, trial/limits, legal counsel sign-off, Razorpay KYC, SMTP, OCI Object Storage, external pen-test).
- **External Integrations:** `docs/INTEGRATION_READINESS_MATRIX.md` (Mailpit & MinIO local verified; Tally XML local sample verified; Razorpay contract/webhook verified & credential-blocked; Zoho/WhatsApp/FX/Tracking/Gov explicitly disabled until credentials/authorized API access).

---

## 5. Final Regression Verification
- **Pest Full Suite:** `64 passed (705 assertions)`, `0` failed, `0` skipped.
- **Laravel Pint:** `PASS (176 files)`.
- **PHPStan Level 6:** `[OK] No errors`.
- **TypeScript (`tsc --noEmit`) & ESLint:** `0` errors.
- **Vite Production Build:** `PASS`.
- **Playwright + `axe-core`:** `0` serious/critical violations across all 42 public & authenticated routes.

**Status:** **READY FOR OWNER REVIEW & PHASE 7 AUTHORIZATION** (`docs/PHASE_7_READINESS_CHECKLIST.md`).
