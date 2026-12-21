# ApnaExim Security Audit Report (OWASP ASVS Level 2 Baseline)

**Audit Date:** 2026-12-21  
**Target:** Localhost Docker (`http://localhost:8080`)  
**Scope:** Authorized local application & architecture review only. **No independent third-party penetration test or formal ISO 27001 / SOC 2 certification is claimed.**

| Control Domain | Verification Method | Result | Evidence / Notes |
|---|---|---|---|
| **Authentication & Passwords** | Code + Pest | **Pass** | Argon2id password hashing, Mailpit email verification, throttled password reset, login history |
| **Admin MFA** | Code + Middleware + Pest | **Pass** | `RequirePlatformMfa` enforces TOTP MFA on all `/admin/*` routes (`admin.` guard) |
| **Session Management** | Code + Pest | **Pass** | `user_sessions` tracking & individual/other-session revocation |
| **CSRF & Security Headers** | `SecurityHeaders` middleware + Pest | **Pass** | Per-request nonce CSP, `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff`, `X-Robots-Tag: noindex, nofollow` on private/local routes |
| **SQL Injection** | Parameterized queries + PHPStan | **Pass** | Eloquent/Query Builder bindings throughout; zero raw unparameterized user input |
| **Multi-Tenant Isolation (IDOR)** | PostgreSQL `FORCE RLS` + Pest | **Pass** | All tenant-owned tables across Phases 1–6 enforced under non-superuser `apnaexim_app` with `USING` & `WITH CHECK` |
| **SSRF Protection** | `IntegrationHubService` + Chromium worker + Pest | **Pass** | Webhook URLs block loopback/private/metadata IPs (`127.0.0.1`, `169.254.169.254`); Chromium PDF worker runs with zero egress |
| **Spreadsheet / CSV Formula Injection** | `ExecutiveReportController`, `MigrationAutomationTaskService` + Pest | **Pass** | CSV exports prefix `=`, `+`, `-`, `@`, `\t`, `\r` with `'`; bulk import rejects formula-prefixed cells |
| **Webhook & API Security** | `BillingWebhookController`, `ApiV1Controller` + Pest | **Pass** | HMAC-SHA256 verification, 300s replay window, DB-unique idempotency, SHA-256 scoped Bearer tokens with expiration & revocation |
| **AI & OCR Security** | `AiAndOcrService` + Pest | **Pass** | Disabled by default, explicit consent required, PII/GSTIN/email redaction, prompt-injection blocker, mandatory human confirmation |
| **Dependency Vulnerabilities** | `composer audit` & `npm audit --audit-level=high` | **Pass** | `0` Composer advisories, `0` high/critical npm vulnerabilities |

## Outstanding Pre-Launch Security Gates
1. Independent third-party penetration test before accepting paying production customers.
2. External container image vulnerability scan (Trivy) in CI prior to OCI deployment.
