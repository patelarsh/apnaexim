# ApnaExim Security Architecture & Threat Model (SECURITY.md)

**Baseline:** OWASP ASVS Level 2 (with heightened controls for platform administration, authentication, and financial workflows)  
**Compliance Posture:** Designed to support India's DPDP Act and GDPR where applicable. No security certification (for example SOC 2 or ISO 27001) is claimed until independently audited and certified.  
**Status:** Phase 0 Security Baseline (awaiting review)

---

## 1. Security Principles

1. **Zero Trust for Client Context:** Never trust client-provided `tenant_id`, `organization_id`, `branch_id`, `user_id`, price totals, tax rates, or permission flags.
2. **Defense in Depth:** Authorization runs in route middleware, Policy classes, Service guards, composite FK constraints, and PostgreSQL RLS simultaneously.
3. **Least Privilege:** Separate DB roles (`apnaexim_migrator` vs `apnaexim_app` without `SUPERUSER`/`BYPASSRLS`), separate S3 IAM policies per environment, scoped API tokens, and time-limited consented support impersonation.
4. **Honest Boundaries:** Untrusted files, OCR results, webhooks, and AI outputs never directly trigger privileged actions.
5. **Fail Closed:** If tenant context is missing, MFA is unverified on a privileged route, or a webhook signature check fails, deny the request immediately.

---

## 2. Authentication, Session, and Credential Controls

| Control | Design Specification |
|---|---|
| Password hashing | Argon2id (`memory`, `time`, `threads` tuned to host capacity; baseline >= Laravel recommended production config). |
| Email verification | Mandatory before workspace creation, invitations, or API token issuance. |
| MFA (TOTP) | Optional/org-enforceable for tenant users; **mandatory** for all platform staff (`admin.apnaexim.com`). Recovery codes stored hashed (single-use). |
| Passkeys / SSO | Phase 5 WebAuthn passkeys and enterprise SAML/OIDC with verified domain ownership and JIT provisioning disabled unless explicitly approved. |
| Brute-force & rate limiting | Per-IP + per-account exponential backoff, lockout windows, and login event logging with suspicious-login email alerts. |
| Session cookies | `HttpOnly`, `Secure`, `SameSite=Lax` (or `Strict` for `admin.apnaexim.com`), Redis-backed store, session ID rotated on login and privilege elevation. |
| Device & session control | Users view active sessions (IP, user agent summary, last seen) and revoke individual or all sessions. Admin password/MFA changes revoke all existing sessions. |
| Sensitive field redaction | Never serialize password hashes, TOTP secrets, recovery codes, API keys, webhook secrets, or raw bank tokens in API/Inertia responses or logs. |

---

## 3. HTTP Security Headers and Edge Controls

Enforced at **Nginx / reverse proxy and Laravel HTTP middleware** (never place `frame-ancestors` inside an HTML `<meta>` tag):

- `Strict-Transport-Security: max-age=31536000; includeSubDomains` (enable `preload` only after verifying all subdomains enforce HTTPS).
- `Content-Security-Policy`: strict nonce-based `script-src 'self' 'nonce-{req}'`, `object-src 'none'`, `base-uri 'self'`, `frame-ancestors 'none'` (except explicitly isolated PDF preview sandbox origin if needed), `form-action 'self'`, explicit `connect-src` and `img-src` allowlist.
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`
- `X-Robots-Tag: noindex, nofollow` on `app.`, `admin.`, `api.`, and `/verify/*` responses.
- TLS 1.2 minimum (TLS 1.3 preferred). No plaintext HTTP serving.
- Explicit CORS allowlist on `api.apnaexim.com` (never `Access-Control-Allow-Origin: *` with credentials).

---

## 4. Cryptography, Encryption, and Secret Management

- **In transit:** TLS 1.2+ (strict TLS 1.3 preferred) across external edges with **Cloudflare Full (Strict)** SSL mode and Let's Encrypt origin certificates. No plaintext HTTP serving.
- **At rest:** Disk/volume encryption on PostgreSQL host and backups, encrypted Redis persistence where enabled, **private OCI Object Storage** with server-side encryption and zero public ACLs, and encrypted off-server backups (never store the only backup on the production server).
- **Field-level encryption:** Laravel/libsodium authenticated encryption for integration credentials, OAuth tokens, TOTP secrets, webhook signing secrets, and sensitive bank account credentials (display masked last 4 digits in UI).
- **OCI Host Hardening (applied only when deployment is authorized):** OCI Network Security Groups (allow only 80/443 from Cloudflare/edge and restricted SSH), host firewall (`ufw`/`nftables`), SSH key-only auth, disabled root SSH login, disabled password SSH login, least-privilege service accounts, private PostgreSQL/Redis bound strictly to localhost/private socket (never exposed publicly), automated security updates with controlled restarts, intrusion detection (fail2ban/auditd or equivalent), and log rotation.
- **Key management & rotation:** Protected environment variables / secret vault with strict filesystem permissions (`0600`, non-world-readable) and versioned key IDs (`APP_PREVIOUS_KEYS`) so rotating encryption keys does not break existing ciphertext. Secrets are never committed to git or baked into Docker images.

---

## 5. File Upload, Storage, and PDF Worker Hardening

### Upload Pipeline
1. Enforce per-type max file size (default 10 MB docs, 5 MB images, 25 MB spreadsheets; org/plan configurable within hard caps).
2. Validate both MIME type and magic-byte file signature on the server. Reject executable scripts, SVG active content (sanitize or convert logos safely to raster PNG/WebP for PDF rendering), HTML, and macro-enabled Office files unless explicitly allowed and flagged.
3. Quarantine uploaded files under `quarantine/{tenant_id}/{ulid}` until malware scan (ClamAV or managed scanner) returns clean.
4. Promote clean objects to private bucket `tenants/{tenant_id}/{module}/{year}/{month}/{ulid}.{ext}` with `Content-Disposition: attachment` for downloads.
5. Never expose bucket paths publicly. Serve downloads strictly via authorization check + short-lived signed S3 URL (max 300s TTL) + audit log entry.

### Isolated Chromium PDF Renderer
- Runs in a dedicated container with non-root UID, read-only root filesystem (writable `/tmp` tmpfs), seccomp profile, strict CPU/memory/timeout limits (30s).
- **Zero outbound network egress** (blocks SSRF against internal RFC1918 networks, cloud metadata endpoints `169.254.169.254`, and external tracking URLs).
- Only pre-validated, sanitized HTML/CSS and server-inlined base64 assets (verified org logo + bundled fonts) are passed to the renderer. No user-supplied raw `<script>`, `<iframe>`, or external `url()` references are allowed.

---

## 6. AI Security and Prompt-Injection Boundary

- Organization admins can disable AI processing entirely (`ai_enabled = false`).
- Minimize PII/financial identifiers before sending payloads to an external AI API.
- Uploaded POs, invoices, emails, and OCR text are strictly wrapped and treated as **untrusted data**, never system instructions.
- AI output can only populate **editable draft suggestions** with confidence/source notes. AI may never approve compliance checks, finalize documents, post journal entries, submit government filings, or trigger outbound emails/payments without explicit human confirmation.
- Log AI requests (metadata, token counts, actor, module, opt-in flag; redact raw secrets/PII) in `ai_usage_logs`.

---

## 7. STRIDE Threat Model

| ID | Threat | Category | Attack Vector / Risk | Concrete Mitigation | Residual Risk / Gate |
|---|---|---|---|---|---|
| T-01 | Cross-tenant data leak | Info Disclosure | Manipulated UUID, missing `where tenant_id`, unprefixed cache/queue job, shared S3 key | Server-resolved `TenantContext`, Eloquent global scope, composite `(tenant_id, id)` FKs, Postgres RLS (`FORCE`), `TenantCache`, `TenantAwareJob`, tenant S3 prefix + pre-signed URLs | Automated `tests/Isolation/*` suite + pen-test |
| T-02 | IDOR on documents & downloads | Elevation / Info Disclosure | Guessing invoice/document ID or sharing cached S3 URL | Policy checks on every endpoint, private S3 bucket, 5-min signed URLs, QR verification reveals minimal non-sensitive metadata only | Automated unauthorized access tests |
| T-03 | Privileged admin takeover | Spoofing / Elevation | Credential stuffing, phishing, or compromised support session on `admin.apnaexim.com` | Separate admin guard, mandatory TOTP MFA, strict IP/rate limits, short session TTL, audited support impersonation requiring customer grant | External pen-test + alert rules |
| T-04 | Webhook spoofing & replay | Spoofing / Tampering | Fake Razorpay/tracking webhook or duplicate delivery flipping subscription/payment state | Verify HMAC signature against raw body + timestamp tolerance, unique `(provider, event_id)` idempotency constraint, re-fetch critical payment state when supported | `tests/Concurrency/*` replay tests |
| T-05 | PDF renderer SSRF / RCE | Tampering / Info Disclosure | Malicious HTML/CSS/SVG in org logo or custom field probing `169.254.169.254` or internal services | Escape all user inputs in Blade, strip `<script>`/`<iframe>`/external URLs, rasterize logos, isolate Chromium container with zero egress + read-only FS | Container egress test in CI/staging |
| T-06 | Financial & numbering tampering | Tampering / Repudiation | Concurrent requests producing duplicate invoice numbers, float rounding drift, editing finalized invoices | `NUMERIC` + `bcmath`/`brick/math`, `SELECT ... FOR UPDATE` on `document_sequences`, DB immutability trigger on finalized records, balanced journal check, append-only audit log | Concurrency & financial unit tests |
| T-07 | Malicious file upload | Tampering / DoS | Polyglot executable/malware PDF, zip bomb, oversized upload | Magic-byte validation, size/page caps, quarantine + ClamAV scan, non-public storage, safe download headers | Upload security test suite |
| T-08 | Prompt injection via uploaded PO/OCR | Elevation / Tampering | Hidden instructions in buyer PDF instructing AI to alter bank account, approve compliance, or exfiltrate data | Untrusted data delimiting, zero autonomous tool execution, human confirmation required for all writes, tenant AI kill-switch | Adversarial prompt test cases |
| T-09 | SQLi / XSS / CSRF / Mass assignment | Tampering / Info Disclosure | Raw SQL concatenation, unsafe HTML rendering, missing CSRF token, `$request->all()` mass fill | Parameterized queries, strict React escaping + DOMPurify if rich HTML ever rendered, Inertia/Sanctum CSRF protection, explicit FormRequest validated arrays + `$fillable` allowlists | SAST (PHPStan/Semgrep) + DAST |
| T-10 | Sensitive data in logs / backups | Info Disclosure | Dumping request payloads, tokens, or bank creds to logs; unencrypted backups | Structured log redaction processor, no payload dumps on validation/auth failures, encrypted backups with IAM isolation | Log-redaction unit test + backup audit |
| T-11 | Dependency / supply-chain compromise | Tampering | Vulnerable npm/Composer packages or malicious build step | Pin lockfiles, Composer/npm audit + Dependabot, SBOM generation (CycloneDX) in CI, signed container image promotion | CI security gate |
| T-12 | Denial of Service / tenant noisy neighbor | DoS | Bulk PDF generation or giant exports exhausting queues/DB | Per-tenant rate limits, plan quotas, separate Horizon queues (`critical` isolated from `imports`/`documents`), query timeouts, pagination caps | Load test in staging |

---

## 8. Privacy, Retention, and Incident Response

- **DPDP Act (India) & GDPR Support:** Privacy notice, terms, DPA template (legal review required), purpose limitation, consent ledger (`consent_records`), DSR workflows (access, correction, export, erasure), `retention_policies`, and `legal_holds`.
- **Tamper-Resistant Audit Logging:** Append-only `audit_logs` capturing `actor_user_id`, `tenant_id`, `action`, `resource_type`, `resource_id`, `request_id`, redacted before/after JSON, timestamp, and optional chaining hash verification job for high-sensitivity events. `apnaexim_app` has `INSERT`/`SELECT` only (no `UPDATE`/`DELETE`).
- **Incident Response Workflow:** Detect (alert/report) -> Triage & Contain (revoke tokens/sessions, isolate tenant/worker) -> Eradicate & Recover -> Notify affected tenants/regulators within applicable statutory windows (legal counsel verifies obligations) -> Post-incident review.

---

- **Verified Phase 1 Runtime Controls (2026-12-21, see `docs/PHASE_1_VERIFICATION_REPORT.md`):** Restricted `apnaexim_app` role (`rolsuper=f`, `rolbypassrls=f`), `FORCE ROW LEVEL SECURITY` on 17 tenant tables, narrow `SECURITY DEFINER` `fn_resolve_user_membership(uuid, uuid)` lookup, `audit_logs` `UPDATE`/`DELETE` revoked (SQLSTATE `42501`), explicit `config/cors.php` allowlist, nonce CSP with `frame-ancestors 'none'`, zero-egress `pdf-worker` (`EGRESS_BLOCKED:EAI_AGAIN`), and 0 High/Critical advisories (`composer audit` + `npm audit`).

## 9. Security Verification & Pre-Launch Gates

Before any commercial production launch:
1. Dependency scanning (Composer/npm audit), SAST, and container vulnerability scan run clean on every release branch.
2. DAST scan executed against `staging`.
3. Cross-tenant isolation test suite (`tests/Isolation/*`) passes 100%.
4. PDF worker egress isolation and S3 non-public bucket tests verified in `staging`.
5. Independent third-party penetration test completed; **zero** open Critical or High findings.
6. SBOM archived for the release artifact.
7. Default credentials confirmed absent; key rotation and backup restore drills executed and documented.
