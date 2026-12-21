# ApnaExim API Specification (API.md)

**Base URL:** `https://api.apnaexim.com/v1`  
**Contract Standard:** OpenAPI 3.1 (generated/verified in CI once Phase 1 routes ship)  
**Internal UI vs Public API:** Customer web app uses Inertia.js session routes; external ERP/partner integrations and mobile clients use versioned REST endpoints under `/v1`. Both share the exact same domain Services, FormRequests, and Policies.  
**Status:** Phase 0 API Design Blueprint (awaiting review)

---

## 1. Authentication and Tenant Context

| Caller Type | Mechanism | Scope |
|---|---|---|
| First-party Inertia app (`app.`) | HttpOnly, Secure, SameSite=Lax session cookie + CSRF token | Authenticated user + server-stored active tenant |
| External API integrations (`api.`) | Scoped Bearer token (`Authorization: Bearer ax_live_...`, hashed via SHA-256 in DB) | Token is bound at creation to a single `tenant_id` and explicit permission scopes (for example `orders:read`, `shipments:write`) |
| External Buyer/Supplier Portal | Scoped portal session or short-lived signed access token | Restricted strictly to `partner_id` + `shared_with_partner = true` records |
| Incoming Webhooks | Provider-specific HMAC-SHA256 signature verification against raw request body + replay timestamp window | Tenant resolved strictly from verified webhook subscription/integration mapping |

**Never trust client-supplied `tenant_id` or `organization_id` headers/params.** Any mismatched or unauthorized identifier returns `403` or `404` without confirming cross-tenant existence.

---

## 2. Standard Headers, Versioning, and Idempotency

### Request Headers
- `Accept: application/json`
- `Content-Type: application/json` (or `multipart/form-data` for uploads)
- `Authorization: Bearer <token>` (for `/v1` API callers)
- `Idempotency-Key: <uuid-or-unique-key>` (**required** on state-mutating payment, invoice finalization, stock posting, and order conversion `POST` endpoints; cached for 24h keyed by `(tenant_id, route, idempotency_key)`)
- `X-Request-Id: <optional-correlation-id>` (echoed in response headers and audit logs)

### Versioning Policy
- URI major version (`/v1`).
- Additive optional fields are non-breaking.
- Breaking changes require `/v2` with a minimum documented deprecation window (`Sunset` and `Deprecation` HTTP headers).

---

## 3. Standard Response and Error Envelopes

### Single Resource (`200 OK`, `201 Created`)
```json
{
  "data": {
    "id": "0194b7f0-3c4a-7e2b-9a10-8a1f1c2e9d01",
    "order_number": "EXP-2026-27-0001",
    "status": "approved",
    "currency_code": "USD",
    "total_amount": "24500.0000",
    "created_at": "2026-12-21T08:30:00Z"
  },
  "meta": {
    "request_id": "req_0194b7f0..."
  }
}
```
Note: All monetary, weight, and FX fields are serialized as **decimal strings** (never IEEE 754 JSON numbers) to prevent client-side floating-point precision loss.

### Paginated Collection (`200 OK`)
Supports cursor pagination (`?cursor=...&limit=25`, default 25, max 100) for large datasets and optional page pagination (`?page=1&per_page=25`) for bounded UI tables.
```json
{
  "data": [],
  "meta": {
    "request_id": "req_...",
    "per_page": 25,
    "next_cursor": "eyJ...",
    "has_more": true
  }
}
```

### Error Response (RFC 9457-compatible JSON)
```json
{
  "error": {
    "code": "VALIDATION_FAILED",
    "message": "The request payload failed validation.",
    "details": {
      "incoterm_code": ["FOB is only valid for sea and inland waterway transport."]
    },
    "request_id": "req_0194b7f0..."
  }
}
```

### Standard Error Codes
| HTTP | Code | Meaning |
|---|---|---|
| 400 | `BAD_REQUEST` | Malformed JSON, unsupported query parameter, or missing required header |
| 401 | `UNAUTHENTICATED` | Missing, invalid, or expired token/session |
| 403 | `FORBIDDEN` | Authenticated, but lacking module/action permission or MFA step-up |
| 404 | `NOT_FOUND` | Resource missing or outside actor's tenant scope (prevents enumeration) |
| 409 | `CONFLICT` | State-machine violation, duplicate business key, or idempotency payload mismatch |
| 413 | `PAYLOAD_TOO_LARGE` | File upload exceeds configured limit |
| 422 | `VALIDATION_FAILED` | Domain or field validation errors (including Incoterm/transport mismatch, unbalanced journal, self-approval blocked) |
| 423 | `SUBSCRIPTION_READ_ONLY` | Grace/expired subscription permits read, export, and billing actions only |
| 429 | `RATE_LIMITED` | Rate limit or plan quota exceeded (`Retry-After` header returned) |
| 500 | `INTERNAL_ERROR` | Unexpected fault (no stack trace or secret details returned) |

---

## 4. Filtering, Sorting, and Field Conventions

- Filtering: `?filter[status]=approved,dispatched&filter[buyer_id]=...&filter[date_from]=2026-04-01&filter[date_to]=2026-12-31`
- Search: `?q=turmeric` (tenant-scoped, parameterized)
- Sorting: `?sort=-created_at,order_number` (allowlisted fields only per resource)
- Sparse includes: `?include=items,shipments,documents` (allowlisted relations only; prevents N+1 and unintended exposure)

---

## 5. Rate Limiting Tiers

| Bucket | Default Limit | Keying |
|---|---|---|
| Public auth endpoints (login/reset/register) | Strict (for example 5-10 req/min + progressive lockout) | IP + normalized email hash |
| Standard API reads | Configurable per plan (starting baseline 120 req/min) | `(tenant_id, token_id)` |
| API writes / mutations | Configurable per plan (starting baseline 60 req/min) | `(tenant_id, token_id)` |
| PDF generation / bulk export triggers | Lower burst cap + plan monthly quota | `tenant_id` |
| Incoming webhooks | High burst allowlist per verified provider | Provider + endpoint |

Expose `X-RateLimit-Limit`, `X-RateLimit-Remaining`, and `Retry-After` on throttled responses.

---

## 6. Endpoint Catalog (`/v1`)

| Domain | Endpoints | Key Rules |
|---|---|---|
| Auth & Account | `POST /auth/tokens`, `DELETE /auth/tokens/{id}`, `GET /me`, `GET /me/sessions`, `DELETE /me/sessions/{id}` | Token scopes checked; MFA step-up for sensitive actions |
| Organization | `GET /organization`, `GET /branches`, `GET /financial-years`, `GET /entitlements` | Read-only via API initially; admin edits in Inertia app |
| Master Data | `GET /masters/{countries,ports,airports,icds,currencies,exchange-rates,hs-codes,hsn,uoms,containers,incoterms,payment-terms,tax-rates,document-types}` | Effective-dated query support (`?as_of=YYYY-MM-DD`) |
| CRM & Partners | `GET/POST /partners`, `GET/PATCH /partners/{id}`, `POST /partners/import`, `GET/POST /leads`, `GET/POST /inquiries` | Duplicate detection check; scoped `partner_type` filter |
| Catalog | `GET/POST /products`, `GET/PATCH /products/{id}`, `GET/POST /products/{id}/batches`, `GET /products/{id}/media` | Private pre-signed URLs for TDS/COAs/images |
| Costing | `GET/POST /costing-sheets`, `GET/PATCH /costing-sheets/{id}`, `POST /costing-sheets/{id}/calculate`, `POST /costing-sheets/{id}/compare` | Server recalculates all totals with decimal math & Incoterm checks |
| Sales & Export | `GET/POST /quotations`, `POST /quotations/{id}/convert`, `GET/POST /proforma-invoices`, `GET/POST /export-orders`, `GET/PATCH /export-orders/{id}`, `POST /export-orders/{id}/amendments` | Strict state machine transitions + idempotency |
| Commercial Invoices & Packing | `GET/POST /commercial-invoices`, `POST /commercial-invoices/{id}/finalize`, `GET/POST /packing-lists`, `GET/POST /credit-debit-notes` | Immutable once finalized; concurrent sequence lock |
| Import & Purchasing | `GET/POST /purchase-orders`, `GET/POST /import-orders`, `GET/POST /bills-of-entry`, `POST /import-orders/{id}/landed-cost`, `GET/POST /purchase-returns` | Landed cost allocates by qty/weight/volume/value |
| Documents | `GET /documents`, `POST /documents`, `GET /documents/{id}`, `POST /documents/{id}/submit`, `POST /documents/{id}/approve`, `POST /documents/{id}/reject`, `POST /documents/{id}/finalize`, `POST /documents/{id}/render-pdf`, `GET /documents/{id}/download-url`, `POST /documents/{id}/share`, `POST /documents/bundles` | Returns `202 Accepted` with job status URL for async PDF/ZIP; `download-url` returns max 300s signed URL |
| Public Verification | `GET /verify/{signed_token}` (non-sensitive summary) | Discloses doc number, status, issue date, org name only; rate limited |
| Shipments & Containers | `GET/POST /shipments`, `GET/PATCH /shipments/{id}`, `POST /shipments/{id}/containers`, `POST /shipments/{id}/milestones`, `POST /calculators/container-loading` | Labels carrier-verified vs manual tracking events |
| Inventory | `GET /warehouses`, `GET /stock-balances`, `GET /inventory-movements`, `POST /grns`, `POST /stock-transfers`, `POST /stock-adjustments`, `POST /stock-reservations` | Ledger append-only; checks negative-stock policy |
| Quality | `GET/POST /quality/specs`, `GET/POST /quality/inspections`, `POST /quality/inspections/{id}/release`, `GET/POST /quality/ncrs` | Never fabricates lab COA results |
| Finance & Payments | `GET /receivables`, `GET /payables`, `GET/POST /trade-payments`, `POST /trade-payments/{id}/allocate`, `GET/POST /expenses`, `GET/POST /letters-of-credit`, `GET/POST /ebrc-records`, `GET /reports/profitability`, `GET /reports/aging` *(Future GL endpoints deferred per ADR-007: `/journal-entries`, `/reports/trial-balance`)* | Operational-first; decimal string amounts; nullable `journal_entry_id` hooks |
| Compliance | `GET /compliance/rules`, `GET/POST /compliance/checklists`, `GET/POST /compliance/tasks`, `GET/POST /certificates`, `GET/POST /licenses`, `GET /compliance/calendar` | Rule responses include `source_reference`, `effective_from`, `effective_to` |
| Reports | `GET /reports/{type}`, `POST /reports/export`, `GET /exports/{job_id}/download-url` | Async export for large datasets; RBAC & tenant scoped |
| Webhooks (Incoming) | `POST /webhooks/razorpay`, `POST /webhooks/stripe`, `POST /webhooks/tracking/{provider}`, `POST /webhooks/whatsapp` | Signature verification + `(provider, event_id)` deduplication; returns `200` fast, processes on `critical` queue |
| Webhooks (Outgoing, Phase 4/5) | `GET/POST /webhook-subscriptions`, `DELETE /webhook-subscriptions/{id}` | Signed with per-tenant secret (`X-ApnaExim-Signature`), exponential retry, SSRF allowlist blocks private IPs |
| AI Assistance (Optional, Phase 5) | `POST /ai/extract-document`, `POST /ai/suggest-hs`, `POST /ai/draft-email` | Respects org `ai_enabled`; returns suggestions only with confidence + source warning |
| Governance & Audit | `GET /audit-logs`, `POST /privacy/exports`, `POST /privacy/requests` | Admin/Auditor scoped; redacted fields |

---

## 7. OpenAPI and Contract Testing

- Generate and commit `openapi/v1.yaml` via automated tooling (Scramble or OpenAPI attribute generator verified in Phase 1).
- Validate response shapes against the OpenAPI schema inside Pest API feature tests in CI.
- Document every breaking/additive change in `CHANGELOG.md`.
