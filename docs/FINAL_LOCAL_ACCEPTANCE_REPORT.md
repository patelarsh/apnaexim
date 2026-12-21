# ApnaExim Final Local Acceptance Report (`FINAL_LOCAL_ACCEPTANCE_REPORT.md`)

**Product:** ApnaExim — *Global Trade. Simplified.* (*A product by Spaceon.*)  
**Environment:** Localhost Docker (`http://localhost:8080`)  
**Date:** 2026-12-21

## 1. Local Acceptance Verdict
All Phases **0 through 6** are implemented and verified on `http://localhost:8080` across **64 Pest test suites (705 assertions)**, **176 Pint-clean PHP files**, **PHPStan Level 6 (0 errors)**, **TypeScript & ESLint (0 errors)**, **Vite production build**, **0 Composer/npm high vulnerabilities**, **0 `axe-core` serious/critical violations across all Phase 1–6 Playwright E2E sweeps**, and an **isolated PostgreSQL backup & restore drill (`138` `FORCE RLS` tables restored in `4.17s`)**.

## 2. Local Demo Login Credentials (Localhost Only — Never in Production Seeders)
- **Origintra Exim Pilot (`OrigintraPilotSeeder`):** `pilot-owner@origintra.example.test` / `PilotDemo!2026`
- **Public Inquiry & Email Verification Inbox (Mailpit):** `http://127.0.0.1:8025`
- **Private Object Storage Console (MinIO):** `http://127.0.0.1:9001`

## 3. Mandatory Pre-Production Gates Before Phase 7 (OCI Deployment)
1. **Explicit Deployment Authorization:** No connection to Oracle Cloud has been made yet.
2. **External Credentials:** Razorpay KYC/sandbox/live keys, production SMTP, Zoho/WhatsApp/FX/carrier API keys, and authorized government GSP access remain external dependencies.
3. **Legal & Compliance Sign-off:** All 8 draft legal policies (`/legal/*`), commercial pricing, and Indian EXIM regulatory rule templates require owner, legal counsel, and qualified trade compliance review.
4. **Independent Penetration Test & Manual A11y Walkthrough:** Recommended before onboarding paying production customers.
5. **Phase 7 Checklist:** See `docs/PHASE_7_READINESS_CHECKLIST.md` and `docs/PRODUCTION_DEPLOYMENT_RUNBOOK.md`.
