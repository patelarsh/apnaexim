# ApnaExim Development Instructions (AGENTS.md)

**Product:** ApnaExim  
**Operator:** Spaceon  
**Tagline:** Global Trade. Simplified.  
**Primary Domain:** apnaexim.com  
**Scope:** Standalone Git repository (`apnaexim`), with Laravel application at the repository root. Never mix configuration, dependencies, CI/CD pipelines, or deployments with SpaceOn Technology's unrelated projects.

This file defines permanent engineering rules for every human and AI agent contributing to ApnaExim.

---

## 1. Source of Truth and Read Order

Before changing code or architecture in this repository, read the relevant document first:

1. `docs/ARCHITECTURE_DECISIONS.md` for approved ADRs, scope adjustments, and the 41-section requirements traceability matrix (`docs/MASTER_SPEC.md` holds the verbatim long-term product vision).
2. `ARCHITECTURE.md` for module boundaries, runtime stack, Oracle Cloud Infrastructure (OCI 12 GB RAM) target hosting, multi-tenancy, and domain routing.
3. `DATABASE.md` for schema design, constraints, RLS, concurrency, and immutability rules.
4. `SECURITY.md` for OWASP ASVS Level 2 controls, threat model, isolation rules, and privacy boundaries.
5. `PERMISSIONS.md` for platform/organization RBAC, maker-checker rules, and policy enforcement.
6. `DESIGN_SYSTEM.md` for visual tokens, verified WCAG 2.2 AA contrast pairings, layout rules, and UI states.
7. `API.md` for `/v1` contracts, envelopes, idempotency, rate limits, and webhook verification.
8. `ROADMAP.md` and `PROJECT_STATUS.md` for active phase scope, exit criteria, and known blockers.

When any external document conflicts with security, financial correctness, or regulatory honesty, stop and flag the conflict to the owner instead of silently picking one side.

---

## 2. Technology Stack Rules

- **Backend:** Latest supported stable Laravel release (verified as Laravel 13.x as of planning; confirm exact minor version via Composer before Phase 1 install) running on PHP 8.3+ (verify patch support against `composer.json` platform constraints).
- **Frontend:** React, strict TypeScript (`strict: true`, no implicit `any`), Inertia.js, Tailwind CSS, shadcn/ui customized to `DESIGN_SYSTEM.md`, TanStack Table, React Hook Form, Zod, accessible charting library, and Lucide icons (with rationale recorded in `DESIGN_SYSTEM.md`).
- **Data & Async:** PostgreSQL (primary store with RLS), Redis (cache, sessions, queues, locks), Laravel Horizon (queue monitoring).
- **Storage & Documents:** S3-compatible private object storage (no public ACLs on tenant files) and isolated Chromium-based PDF rendering over HTML/CSS print templates.
- **Infrastructure:** Docker, Nginx, GitHub Actions CI/CD, separated `development`, `staging`, and `production` environments.
- **Architecture Style:** Modular monolith under `app/Modules/<Domain>/`. Do not introduce microservices unless benchmarked load or isolation requirements justify them.

Verify package compatibility with the installed Laravel and PHP versions before adding dependencies.

---

## 3. Mandatory Engineering Standards

### Code Organization
- Keep controllers thin: authorize, validate via FormRequest, delegate to a domain Service/Action class, and return an Inertia response or API Resource.
- Follow SOLID principles, typed DTOs/value objects for cross-module calls, and domain events for side effects (notifications, audit logs, projections).
- Keep all cross-tenant boundaries explicit in service signatures and repository/query scopes.
- Use `declare(strict_types=1);` in all PHP files and strict TypeScript across `resources/js/`.
- Run automated formatting/linting (Pint, PHPStan/Larastan, ESLint, Prettier, `tsc --noEmit`) in CI and before marking tasks complete.

### Multi-Tenancy (Zero Exceptions)
- Never trust `tenant_id`, `organization_id`, `branch_id`, or `role` values supplied by the client request body, query string, or headers.
- Resolve tenant context strictly on the server from the authenticated session/token membership and verified route/domain context.
- Set the PostgreSQL session variable (`app.current_tenant_id`) inside the request/job lifecycle so Row-Level Security (RLS) provides defense in depth alongside Eloquent global scopes and policies.
- Prefix every cache key, Redis lock, search index document, queue payload context, S3 object key, log context, and rate-limit bucket with the resolved `tenant_id`.
- Every new tenant-owned feature requires automated cross-tenant isolation tests (read, write, delete, download, export, queued job).

### Financial & Data Correctness
- Use PostgreSQL `NUMERIC` and PHP decimal arithmetic (`bcmath` or `brick/math`) for all money, weight, volume, tax, FX rate, margin, and duty calculations. Never use IEEE 754 floats for financial values.
- Wrap multi-table state changes (order conversion, invoicing, stock movement, journal posting, payment allocation, document numbering) in database transactions.
- Use row-level locking (`SELECT ... FOR UPDATE`) on `document_sequences` for gap-free or concurrent-safe document numbering.
- Store immutable snapshots of party details, product specs, tax rates, HS codes, and FX rates on finalized documents.
- Never allow negative inventory unless explicitly enabled by tenant configuration and authorized by a privileged role.
- Start with **operational trade finance** (AR/AP, balances, advances, partial payments, allocations, credit/debit notes, export realization/eBRC tracking, FX differences, expenses, order/shipment profitability, reconciliation). Prioritize Tally and Zoho Books integrations.
- Keep records extensible (immutable entries, nullable `journal_entry_id`, domain events) so a balanced double-entry GL can be added later without rewriting core modules. Never market ApnaExim as a complete statutory accounting solution until implemented, tested, and professionally reviewed.
- Do not provision paid cloud infrastructure or connect to, modify, or deploy onto the existing Oracle Cloud server without explicit authorization. Use Docker + PostgreSQL + Redis + MinIO locally; target the 12 GB OCI server (verify ARM64 vs x86-64 first) for production.
- **Local-First Complete Development Rule (ADR-011):** Develop, complete, and verify the entire ApnaExim platform (Phases 1.1 through 6) on localhost via Docker Compose before requesting production deployment approval. Never expose local services publicly, never include demo credentials or synthetic records in production seeders, and never simulate successful external payments or government submissions.
- Keep payment gateways behind `PaymentGatewayInterface` (Razorpay primary for India; Stripe deferred). Never hardcode subscription pricing or limits, and never store raw card details.

### Security & Privacy Baseline
- Follow OWASP ASVS Level 2 controls documented in `SECURITY.md`.
- Passwords must use Argon2id. Platform administrators must have MFA (TOTP) enabled.
- Apply HTTP security headers (`Content-Security-Policy`, HSTS, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`) at the Nginx/HTTP middleware layer. Never put `frame-ancestors` inside an HTML `<meta>` tag.
- Admin and restricted portals must send `X-Robots-Tag: noindex, nofollow` and be excluded from public `robots.txt`.
- Never log passwords, tokens, MFA secrets, recovery codes, raw bank credentials, API secrets, or unnecessary personal data.
- Treat uploaded files, OCR output, and AI-extracted content as untrusted data. Never execute tool calls or approve compliance/financial actions from AI output without explicit human confirmation.
- Never commit `.env` files, API keys, private keys, or production credentials. Keep `.env.example` synchronized with every new configuration variable.

### Regulatory Honesty & Anti-Fabrication Rules
- Never fabricate customer counts, testimonials, uptime claims, security certifications (such as SOC 2 or ISO 27001), Lighthouse scores, keyword metrics, or revenue figures.
- Never invent GSTIN, IEC, PAN, CIN, AD code, LUT, RCMC, FSSAI, APEDA, Spices Board IDs, lab COA percentages, shipping bill numbers, or customs acknowledgments.
- Label drafts and application packets clearly as exporter-prepared drafts; never style them as government-issued, bank-issued, or carrier-issued official certificates.
- Store regulatory rules, HS/ITC-HS codes, GST rates, RoDTEP/Drawback schedules, and compliance checklists as versioned, effective-dated master data with source citations.
- Never fake external integration success responses. Unconfigured or unapproved integrations must remain clearly disabled with setup documentation.

---

## 4. UI/UX & Anti-Slop Rules

- Read `DESIGN_SYSTEM.md` before building or modifying any UI component or page.
- Follow the `antislop` filter in `during` mode: avoid decorative emojis, generic AI buzzwords, em dashes in UI/prose copy (use commas, colons, periods, or parentheses), fake metrics/avatars/testimonials, excessive gradients/glassmorphism/shadows/pill-badges, dead buttons, and ghost navigation links.
- Every data view must ship with four real states: loading, empty (with cause and next action), error (with recovery action), and populated (plus filtered-empty and permission-denied where applicable).
- Verify WCAG 2.2 AA contrast ratios, 44px minimum touch targets on mobile/tablet, visible `:focus-visible` indicators, `cursor: pointer` on enabled controls, native semantics (`button` for actions, `a` for navigation), `prefers-reduced-motion` support, and full light/dark theme parity.
- Do not patch CSS or source files using external string-replacement scripts. Edit source files directly.
- Never mark UI work done without checking it across breakpoints (mobile, tablet, desktop) and both themes.

---

## 5. Testing, Verification & Completion Gate

A task is not complete until:

1. Database migrations run cleanly up and down (`migrate:fresh` in test env; rollback verified for additive migrations).
2. Relevant Pest/PHPUnit unit, feature, authorization, and cross-tenant isolation tests pass.
3. Relevant TypeScript checks (`tsc --noEmit`), ESLint, Pint, and PHPStan checks pass.
4. For UI flows, Playwright E2E and accessibility checks pass (or manual gap is explicitly documented if browser runner is unavailable).
5. `PROJECT_STATUS.md` and `CHANGELOG.md` are updated accurately to reflect what is verified versus pending or blocked.
6. Any external dependency, manual setup step, or unverified regulatory assumption is explicitly recorded.

Never weaken authorization, disable CSRF/RLS, skip validation, silence exceptions, or remove failing tests to force a green build.
