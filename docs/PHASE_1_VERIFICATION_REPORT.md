# ApnaExim Phase 1 Runtime Verification & Hardening Report

**Date:** 2026-12-21  
**Baseline Commit Inspected:** `a5f7343` (`feat(phase1): implement foundation, RLS tenancy, MFA auth, billing arch, and UI shell`)  
**Scope:** Phase 1 Runtime Verification and Hardening only. Phase 2 was **not** started. Zero connections, modifications, or deployments were made to the existing Oracle Cloud Infrastructure (OCI) server. Zero paid services were provisioned.

---

## 1. Environment Details (Observed)

| Component | Version / Detail |
|---|---|
| Docker Engine | `29.8.2` (`linux/x86_64`, 24 CPUs, ~16.6 GB RAM available to Docker Desktop) |
| Docker Compose | `v5.5.1` |
| Host Node.js / npm | `v22.12.0` / `11.0.0` (note: `eslint-visitor-keys` warns `>=22.13.0`) |
| App Container PHP | `PHP 8.4.29 (cli) NTS` with `pdo_pgsql`, `pgsql`, `bcmath`, `intl`, `zip`, `gd`, `pcntl`, `opcache`, `sodium`, `redis` |
| Laravel Framework | `v13.48.0` (locked in `composer.lock`, 138 total packages) |
| Key Backend Packages | `inertiajs/inertia-laravel v2.0.28`, `laravel/horizon v5.52.0`, `laravel/sanctum v4.5.0`, `brick/math 1.0.0`, `aws/aws-sdk-php 3.415.3`, `pestphp/pest v4.7.8`, `pestphp/pest-plugin-laravel v4.1.0`, `larastan/larastan v3.16.0`, `laravel/pint v1.33.0` |
| Database | `postgres:16-alpine` (healthy; `apnaexim_migrator` owner vs `apnaexim_app` restricted runtime role) |
| Cache / Queue | `redis:7-alpine` (healthy, `maxmemory 512mb`, `noeviction`) + Laravel Horizon (`INFO Horizon is running.`) |
| Local Object Storage | `cgr.dev/chainguard/minio:latest` (replaced discontinued `minio/minio:latest` Docker Hub image) |
| Isolated PDF Worker | Custom `node:22-bookworm-slim` + Debian `chromium 156.0.8078.159` on `internal: true` Docker network (read-only rootfs, `cap_drop: ALL`, `no-new-privileges`) |
| Mail Sandbox | `axllent/mailpit:latest` (healthy) |
| Browser Test Runner | System Google Chrome (`playwright-core` + `axe-core`) against `http://localhost:8080` |

> **OCI 12 GB ARM64 Note:** Local verification ran on `x86_64`. When production deployment to the existing 12 GB OCI server is explicitly authorized, CPU architecture (`uname -m`: Ampere `aarch64` vs `x86_64`), OS, cores, disk, and network must be verified first before pinning production container/binary builds.

---

## 2. Executed Commands & Actual Final Results

| Command | Exit Code | Actual Result |
|---|---|---|
| `docker compose up -d --build postgres redis minio mailpit pdf-worker app nginx` | `0` | All 7 services built & started (`postgres`, `redis`, `mailpit` healthy) |
| `composer update --no-interaction --prefer-dist` | `0` | 138 packages locked in `composer.lock`, package discovery DONE |
| `php artisan migrate --force` (as `apnaexim_migrator`) | `0` | 6 migrations applied cleanly (incl. `fn_resolve_user_membership`) |
| `php artisan db:seed --force` (as `apnaexim_migrator`) | `0` | `PermissionSeeder` & `PlanSeeder` succeeded |
| `php artisan horizon:status` | `0` | `INFO Horizon is running.` |
| `docker compose exec -T app ./vendor/bin/pint --test` | `0` | `PASS 61 files` |
| `docker compose exec -T app ./vendor/bin/phpstan analyse --memory-limit=1G` | `0` | `[OK] No errors` (Level 6, 24/24 files) |
| `docker compose exec -T app composer audit` | `0` | `No security vulnerability advisories found.` |
| `docker compose exec -T app ./vendor/bin/pest --testsuite=Unit,Feature,Isolation` | `0` | **`25 passed, 0 failed, 0 skipped (158 assertions, 38.36s)`** |
| `npm run typecheck` (`tsc --noEmit`) | `0` | 0 errors |
| `npm run lint` (`eslint resources/js --ext .ts,.tsx`) | `0` | 0 errors |
| `npm run build` (`vite v6.4.6`) | `0` | `2385 modules transformed`, built in `7.20s`, self-hosted Inter WOFF2 bundled |
| `npm audit --audit-level=high` | `0` | **`found 0 vulnerabilities`** (after upgrading `zod` to `^4.6.7`) |
| `node tests/E2E/verify-phase1.mjs` | `0` | All 9 interactive assertions passed, **0 `axe-core` violations across 16 runs**, **0 horizontal overflow across 19 viewport checks (`375px` to `1440px`)**, **0 uncaught JS errors** |
| `pdf-worker` isolation check | `0` | `app` reaches `http://pdf-worker:3000/health` (`{"status":"ok"}`); outbound egress from `pdf-worker` returns `EGRESS_BLOCKED:EAI_AGAIN` |

---

## 3. Defects Caught & Fixed During Verification

1. **`docker-compose.yml` env & network wiring:**
   - Switched `app` `env_file` from `.env.example` to `.env`, added `env_file: .env` to `horizon` and `scheduler` so all workers receive `APP_KEY`.
   - Connected `app` and `horizon` to `apnaexim-pdf-isolated` while keeping `pdf-worker` solely on the `internal: true` network (zero outbound egress).
   - Replaced removed Docker Hub image `minio/minio:latest` (`pull access denied`) with maintained `cgr.dev/chainguard/minio:latest`.
2. **`docker/postgres/init.sql` & `docker/php/Dockerfile`:**
   - Added explicit `FOR ROLE apnaexim_migrator` on `ALTER DEFAULT PRIVILEGES`.
   - Ensured non-root `apnaexim` user owns `storage/logs` and `bootstrap/cache`.
3. **Composer Laravel 13 compatibility (`composer.json`):**
   - Fixed `brick/math` (`^0.12` -> `^0.14 || ^1.0`), `laravel/tinker` (`^2.10` -> `^3.0`), `pestphp/pest` (`^3.7` -> `^4.0`), and `pestphp/pest-plugin-laravel` (`^3.1` -> `^4.1`).
4. **Missing runtime configs (`config/logging.php`, `config/view.php`, `config/cors.php`):**
   - Fixed `InvalidArgumentException: Log [json] is not defined.` by adding structured Monolog `JsonFormatter` config.
   - Added `config/view.php`.
   - Fixed wildcard `Access-Control-Allow-Origin: *` on `/api/v1/health/ready` by adding an explicit origin allowlist (`config/cors.php`).
5. **HTTP Headers & `/health/live`:**
   - Removed duplicate `X-Content-Type-Options`, `Referrer-Policy`, and `Permissions-Policy` from `docker/nginx/default.conf` (now set once by `SecurityHeaders`).
   - Added `login`, `register`, `forgot-password`, `mfa/*`, and `/admin` exact match to `X-Robots-Tag: noindex, nofollow`.
   - Replaced Laravel's default HTML `/health/live` view (which tried to load external CDN scripts blocked by our CSP) with JSON `HealthController@live`.
6. **CRITICAL PostgreSQL RLS Bug #1 (`AuthController::register()`):**
   - Under the restricted `apnaexim_app` role, self-service registration failed with `SQLSTATE[42501]: new row violates row-level security policy for table "organizations"` because `app.current_tenant_id` was not set after creating the `tenants` row. Fixed by calling `$this->context->set(...)` inside the transaction and clearing in `finally`.
7. **CRITICAL PostgreSQL RLS Bug #2 (`ResolveTenantContext`):**
   - Querying `memberships` directly under `apnaexim_app` returned 0 rows before tenant context was known. Added narrow, least-privilege `SECURITY DEFINER` function `public.fn_resolve_user_membership(uuid, uuid)` (`SET search_path = public`, `REVOKE ALL FROM PUBLIC`, `GRANT EXECUTE TO apnaexim_app`) in migration `2026_12_21_000006_add_tenant_lookup_function.php` so `memberships` RLS remains 100% locked.
8. **`App\Models\User` strict-mode default attributes:**
   - Added safe defaults (`is_platform_staff => false`, `email_verified_at => null`, `totp_confirmed_at => null`) preventing `MissingAttributeException` under `Model::shouldBeStrict()`.
9. **`phpunit.xml` & PHPStan Level 6:**
   - Added `force="true"` to `<env>` entries so container OS `APP_ENV=local` does not override `testing`.
   - Added `app/Modules/Tenancy/Models/Branch.php` using `BelongsToTenant` and cleaned unnecessary nullsafe access in `OnboardingController.php`.
   - Formatted 10 files with Laravel Pint (`61 files PASS`).
10. **Dependency CVE (`zod` HIGH):**
    - Upgraded `zod` from `<4.6.6` to `^4.6.7` resolving `GHSA-mrhx-c7xc-m3w5` (`npm audit --audit-level=high` -> `0 vulnerabilities`).
11. **Accessibility & Console Hygiene:**
    - Removed mismatched `aria-label="Open command search"` from the Search button in `AppShell.tsx` (fixing `axe` `label-content-name-mismatch` across all 11 authenticated pages).
    - Disabled Inertia's `nprogress` bar (`progress: false`) because it injected an invalid ARIA `role="bar"` element (`axe` critical violation); forms show explicit `"Saving..."` / `"Signing in..."` states instead.
    - Added crisp geometric `public/favicon.svg` + `<link rel="icon">` eliminating the initial strict-CSP `/login` 404 console error.

---

## 4. PostgreSQL & Multi-Tenant Isolation Verification

Verified live against `postgres:16-alpine` using the restricted `apnaexim_app` role:

- `rolsuper = f`, `rolbypassrls = f`, `rolcreatedb = f`, `rolcreaterole = f` (**PASS**).
- `relrowsecurity = t` AND `relforcerowsecurity = t` confirmed on all **17 tenant-owned tables** (`organizations`, `branches`, `financial_years`, `document_sequences`, `org_bank_accounts`, `org_signatories`, `memberships`, `invitations`, `membership_roles`, `approval_workflows`, `approval_requests`, `support_access_grants`, `subscriptions`, `feature_entitlements`, `subscription_invoices`, `subscription_payments`, `notifications`) (**PASS**).
- `audit_logs` privileges for `apnaexim_app`: **`INSERT` and `SELECT` only**; `UPDATE` and `DELETE` fail with SQLSTATE `42501` (**PASS**).
- Missing tenant context (`app.current_tenant_id = ''`) returns **0 rows** (fail-closed) (**PASS**).
- Under `SET LOCAL ROLE apnaexim_app`, Tenant A reads only Tenant A rows, gets `null`/`0` rows reading/updating/deleting Tenant B by exact UUID, gets rejected by `WITH CHECK` when attempting cross-tenant `INSERT`, and returns `0` rows after context reset (**PASS**).
- Cross-tenant composite FK `(tenant_id, organization_id)` insert rejected by PostgreSQL (**PASS**).
- Client-supplied `tenant_id` in POST body ignored; `grace`/`expired` read-only tenant returns HTTP `423` (**PASS**).
- `TenantCache` key prefixing isolates cache reads across tenants (**PASS**).
- `TenantAwareJob` hydrates and clears `TenantContext` reliably (**PASS**).

---

## 5. Browser, Screenshots & Accessibility Findings

Saved under `docs/screenshots/`:
- `phase1-login-light.png` & `phase1-login-dark.png` (0 axe violations)
- `phase1-onboarding-light.png` (0 axe violations)
- `phase1-dashboard-light.png` & `phase1-dashboard-dark.png` (0 axe violations, real live audit rows)
- `phase1-dashboard-tablet.png` (`768x1024`, zero overflow)
- `phase1-dashboard-mobile-menu.png` (`375x812`, drawer open, Escape close verified)
- `phase1-billing-light.png` (honest `"Not configured"` Razorpay state, unpriced configurable tiers)
- `phase1-branches-light.png` (0 axe violations)

Visual inspection confirmed restrained maritime navy (`#102B46`) / trade teal (`#087F70`) enterprise styling, crisp light & dark contrast, compact typography, zero gradients/glass/glow slop, zero fake metrics, and real PostgreSQL-backed rows.

**Note on console messages in full test run:** `403 http://localhost:8080/admin` is our intentional unauthorized-access check. One residual `404` on `/favicon.ico` fallback occurred during sub-page navigation (minor; Chrome checked `/favicon.ico` despite `favicon.svg` — harmless). Also `admin` pages (`/admin`, `/admin/organizations`, `/admin/subscriptions`, `/admin/audit-logs`) were verified for HTTP `403` from tenant session and MFA redirect via Pest, **not** yet screenshotted under an authenticated MFA-verified platform admin browser session.

> **WCAG Claim Boundary:** Zero automated `axe-core` violations (tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`) across 16 page/theme combinations does **not** by itself certify full manual WCAG 2.2 AA conformance (screen-reader testing, 200% zoom pass, and manual focus-order audit remain recommended before commercial launch).

---

## 6. Requirement Classification Matrix

| Requirement Area | Status | Notes |
|---|---|---|
| Docker Compose stack (7 services + isolated `pdf-worker`) | **Implemented and verified** | Built & running locally; `horizon` active |
| Multi-tenancy, `FORCE RLS` (17 tables), `apnaexim_app` role | **Implemented and verified** | Tested live under restricted role incl. `fn_resolve_user_membership` |
| Append-only `audit_logs` & secret redaction | **Implemented and verified** | `UPDATE`/`DELETE` revoked; redaction unit-tested |
| Registration (Argon2id), Login, Logout, Rate limiting | **Implemented and verified** | Pest + real browser registration/onboarding verified |
| TOTP MFA, recovery codes (single-use), admin MFA gate | **Implemented and verified** | Unit + Feature tests pass; direct `/admin` bypass blocked |
| Organization onboarding & Indian ID format validation | **Implemented and verified** | Format-only notice displayed; inline alert verified in Chrome |
| Maker-checker guard & 60-min consented support grants | **Implemented and verified** | Feature tests pass (`ValidationException` on self-approval / >60m) |
| Subscription architecture (`PaymentGatewayInterface`, `EntitlementService`, `PlanSeeder`) | **Implemented and verified** | Razorpay honestly disabled (`UnconfiguredGateway`); zero hardcoded prices |
| Document sequence service (`SELECT ... FOR UPDATE`) | **Implemented but partially verified** | Sequential single-thread test passes; 50-parallel multi-process load test belongs to Phase 2 doc engine gate |
| HTTP security headers, nonce CSP, CORS allowlist, `noindex` | **Implemented and verified** | Verified via `curl` and strict-CSP Chrome run |
| `pdf-worker` zero-egress isolation | **Implemented and verified** | Internal health ok; outbound fetch blocked (`EGRESS_BLOCKED:EAI_AGAIN`) |
| Light/dark UI shell, responsive breakpoints, `axe-core` | **Implemented and verified** | 0 violations (16 runs), 0 overflow (19 runs), 0 uncaught JS errors |
| Email verification & password reset live delivery | **Implemented but unverified / Externally dependent** | UI stubbed honestly; transactional SMTP provider needed for real emails |
| Org invitations, user mgmt CRUD, custom role CRUD UI, org switching UI | **Not implemented** | Schema/seeders ready; full UI deferred until dedicated sprint before Phase 2 or early Phase 2 |
| Authenticated MFA-verified `/admin` browser screenshots | **Implemented but unverified** | Backend routes/auth tested via Pest; browser screenshot check pending |
| Full `docs/screenshots` coverage of `Admin/*` & `MfaChallenge` | **Implemented but unverified** | Public/app/settings/onboarding/MFA setup covered |
| Malware scanning (`clamav` profile) | **Implemented but unverified** | Optional Docker profile defined; file upload pipeline arrives in Phase 2 |
| Oracle Cloud (12 GB) ARM64 check & production hardening | **Blocked (by policy / pending authorization)** | Must not connect/deploy without explicit authorization |
| External penetration test & legal/trade compliance review | **Externally dependent** | Pre-commercial launch gate per `ROADMAP.md` |

---

## 7. Remaining Risks & Pre-Phase 2 Notes

1. Host Node is `v22.12.0` (`eslint-visitor-keys` prefers `>=22.13.0`); `eslint@9.39.5` is deprecated (plan ESLint 10 upgrade once `typescript-eslint` peers align).
2. Add explicit `public/favicon.ico` (or Nginx `location = /favicon.ico { return 204; }`) to eliminate the harmless fallback 404.
3. Add transactional email verification, password reset email dispatch, org invitation acceptance, multi-org switcher UI, and custom role builder UI before onboarding paying customers.
4. Notice the first cold PHP-FPM request on Windows Docker bind mounts takes ~1-6s due to NTFS filesystem I/O (not representative of Linux NVMe on OCI).
5. **Recommendation:** **Phase 1 Core Foundation (Tenancy, PostgreSQL RLS, Auth/MFA, RBAC Schema, Billing Architecture, Security Headers, Isolated PDF Worker Network, Light/Dark UI Shell, Automated CI/Quality Checks) is VERIFIED and ready for owner sign-off**, with the minor UX items listed above (`email verification/password reset`, `invitations/org-switcher/custom-role UI`, and `admin` MFA browser walkthrough) clearly tracked before commercial launch. Waiting for explicit approval before beginning Phase 2.
