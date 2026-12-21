# ApnaExim Role and Permission Matrix (PERMISSIONS.md)

**Model:** Deny-by-default RBAC with explicit module + action permissions, custom org roles, branch/entity scoping, maker-checker workflows, and server-side policy enforcement.  
**Status:** Phase 0 Access Control Baseline (awaiting review)

---

## 1. Action Taxonomy

Every module permission follows `<module>.<action>` notation:

| Action | Meaning |
|---|---|
| `view` | Read list and detail records (within tenant/branch scope). |
| `create` | Create new draft records. |
| `edit` | Modify non-finalized records. |
| `delete` | Delete draft/unused records (finalized/ledger records are never hard-deleted). |
| `approve` | Approve records under maker-checker workflow (cannot approve own submission when SoD enabled). |
| `reject` | Reject or return records with required reason. |
| `download` | Download private files/PDFs (audited, pre-signed URL). |
| `export` | Bulk export CSV/XLSX/PDF datasets (audited, plan-gated). |
| `share` | Share records externally (buyer/supplier portal, expiring link, email). |
| `manage` | Configure module rules, templates, mappings, or user/role assignments. |

Special actions where required: `finalize` (lock document + allocate number), `post` (post accounting journal), `amend` (create revision), `impersonate` (time-limited consented support access only).

---

## 2. Platform-Level Roles (`admin.apnaexim.com`)

Platform staff **never** receive unrestricted access to tenant business records. Mandatory TOTP MFA on all 5 roles.

| Platform Module | Super Admin | Platform Admin | Billing Admin | Support Exec | Security Auditor |
|---|---|---|---|---|---|
| Platform Overview & Metrics | V, E | V | V (billing) | - | V (security) |
| Organizations (metadata/status) | V, C, U, M | V, U | V | V (summary) | V |
| Subscriptions, Plans, Coupons | V, C, U, M | V | V, C, U, A, M | V | V |
| Invoices & Refunds | V, C, A, E | V | V, C, A, D, E | V | V |
| Feature Flags & Usage Limits | V, U, M | V, U | V | - | V |
| Support Tickets | V, C, U, M | V, U | V | V, C, U | V |
| Tenant Data Access (Impersonate) | Request only* | Request only* | - | Request only* | - |
| Announcements & Email Templates | V, C, U, A, M | V, C, U | - | V | - |
| Global Masters & Doc Templates | V, C, U, A, M | V, C, U | - | V | V |
| Integrations & Horizon/Health | V, U, M | V, U | - | V (health) | V |
| Security Events & Audit Logs | V, E | V | - | - | V, E |
| Data Retention & Legal Holds | V, A, M | V | - | - | V, E |

*Legend: `V`=View, `C`=Create, `U`=Edit/Manage, `A`=Approve, `D`=Download, `E`=Export, `M`=Full Manage. `*` = **Requires explicit customer-approved, time-limited (max 60 min), reason-tagged `support_access_grants` record.** Every action performed during support access is stamped with both `actor_platform_user_id` and `grant_id` in `audit_logs`.*

---

## 3. Organization-Level Roles (`app.apnaexim.com`)

Organizations start with 14 default roles (plus ability to clone and create custom roles).

**Role abbreviations:**
`OWN` Owner | `MD` Managing Director | `EXM` Export Mgr | `IMM` Import Mgr | `DOC` Documentation Exec | `SLS` Sales Exec | `PUR` Purchase Exec | `LOG` Logistics Mgr | `WH` Warehouse Mgr | `ACC` Accountant | `CMP` Compliance Officer | `QA` Quality Inspector | `VW` Viewer | `AUD` External Auditor

**Code legend:** `F`=Full (`view,create,edit,delete,download,export,share,approve,reject,manage`), `A`=Approve/Reject + View/Download, `W`=Write (`view,create,edit,download`), `X`=Write + Share/Export (`view,create,edit,download,export,share`), `R`=Read (`view,download`), `E`=Read + Export (`view,download,export`), `-`=No access.

| Module | OWN | MD | EXM | IMM | DOC | SLS | PUR | LOG | WH | ACC | CMP | QA | VW | AUD |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Org Settings & Branches | F | A/R | R | R | - | - | - | - | - | R | R | - | R | R |
| Users, Roles & Approvals | F | A/R | - | - | - | - | - | - | - | - | R | - | - | R |
| Subscription & Billing | F | R | - | - | - | - | - | - | - | E | - | - | - | R |
| Master Data | F | E | X | X | R | R | R | R | R | R | X | R | R | R |
| CRM (Leads / Inquiries / Partners) | F | E | X | X | R | W | W | R | - | R | R | - | R | R |
| Product Catalog & Batches | F | E | X | X | R | R | W | R | R | R | R | W | R | R |
| Export Costing | F | A/E | F | - | R | W | - | R | - | R | - | - | R | R |
| Sales / Quotations / Export Orders | F | A/E | F | R | W | W | R | R | R | R | R | R | R | E |
| Purchasing / Import Orders | F | A/E | R | F | W | - | W | R | R | R | R | R | R | E |
| Commercial Docs & PDF Engine | F | A/E | X+A | X+A | X | W | W | W | R | R | X | R | R | E |
| Shipments & Containers | F | E | X | X | W | R | R | F | W | R | R | R | R | E |
| Inventory & Warehouses | F | E | R | R | R | R | R | R | F | R | - | W (hold) | R | E |
| Quality & COA / NCR | F | E | R | R | R | - | R | R | R | - | R | F | R | E |
| Finance, AR/AP & Payments | F | A/E | R | R | - | R (own) | - | R (frt) | - | F | R | - | R | E |
| Double-Entry GL & Journals *(Deferred, ADR-007)* | F | E | - | - | - | - | - | - | - | F* | - | - | - | E |
| Compliance & Certificates | F | A/E | X | X | W | R | R | R | - | R | F | R | R | E |
| Reports & Analytics | F | E | E (ops) | E (ops) | R | R (own) | R (own) | E (log) | E (inv) | E (fin) | E (cmp) | E (qa) | R | E |
| Audit Logs & Privacy Requests | F | E | - | - | - | - | - | - | - | R (fin) | E (cmp) | - | - | E |
| Integrations & AI Controls | F | R | - | - | - | - | - | - | - | R (acc) | R | - | - | R |

*Notes:*
- `ACC` receives `F*` on Journals, excluding approving own high-value manual journal entries when maker-checker is enabled (`OWN` or `MD` or designated senior checker approves).
- `SLS` / `PUR` can be restricted via org config to `own_records_only` scope on CRM leads, inquiries, and quotations.
- `AUD` (External Auditor) is strictly **read-only**, time-boxed to an expiry date, and excluded from `create/edit/delete/approve/share`.

---

## 4. Maker-Checker and Separation of Duties (SoD)

Configurable per organization (recommended defaults enabled on Business/Enterprise plans):

| Workflow | Maker | Checker (must be different user) | Guardrail |
|---|---|---|---|
| Commercial / Export Invoice finalization | DOC / EXM / SLS | EXM / MD / OWN / ACC | Prevent self-approval (`created_by != approved_by`) |
| High-value Purchase Order / Import Order | PUR / IMM | IMM / MD / OWN | Threshold-based rules (configurable amount + currency) |
| Manual Journal Entry posting | ACC | Senior ACC / MD / OWN | Immutable once posted; reversals create linked entries |
| Payment Allocation / Refund / Credit Note | ACC | MD / OWN | Dual check above org threshold |
| Bank Account / Beneficiary change | ACC / OWN | Second OWN / MD (with MFA step-up) | Alert all org owners on change |
| Inventory Adjustment (> threshold) | WH | EXM / IMM / MD / OWN | Mandatory reason code + batch ref |
| Compliance / SCOMET Clearance | DOC / EXM | CMP | AI suggestions never satisfy checker step |
| Role / Permission Escalation | OWN | Logged + owner alert | Last active `OWN` cannot remove self |
| Support Access Grant | Platform Support requests | Tenant `OWN` approves | Auto-expires (default 30 min, max 60 min) |

---

## 5. External Buyer and Supplier Portal Scope

External portal users (`is_external_partner = true`) are **isolated from the internal app** and can only access records tied to their `partner_id` AND explicitly flagged `shared_with_partner = true`:

- **Buyer:** view shared quotations, accept/reject quotation, view order status, view shipment milestones (public fields only), download authorized finalized PDFs, view own outstanding invoices, send inquiry/message.
- **Supplier:** view issued POs, submit supplier quotations, upload supplier invoices/certificates (goes through quarantine + malware scan), update fulfillment ETA notes.
- **Forbidden for external users:** internal costing sheets, profit margins, other partners, internal notes, audit logs, stock valuations, other tenants.

---

## 6. Enforcement Pattern (Server-Side Only)

1. Frontend UI hides/disables unauthorized controls purely for UX clarity; **security never relies on frontend gating**.
2. Every controller action calls `$this->authorize('action', $modelOrClass)` invoking the module's Laravel Policy.
3. Policy checks in order:
   - Authenticated user + active session + MFA satisfied (if required by route/org policy).
   - Resolved `TenantContext` matches `$model->tenant_id`.
   - Subscription entitlement allows the feature/module (expired grace policy sets workspace read-only except billing/export).
   - Active role(s) grant `<module>.<action>` (union of active membership roles, explicit deny overrides allow if configured).
   - Branch/own-record scope matches resource.
   - Maker-checker rule satisfied (`actor != creator` when workflow active).
4. Unauthorized attempts return `403 Forbidden` (or `404 Not Found` for cross-tenant resource lookups to prevent enumeration) and emit a `security_events` / `audit_logs` record on repeated or privileged denials.

---

## 7. Required Authorization Tests

- Matrix test per role verifying allowed (`200/201`) and denied (`403`) endpoints.
- Cross-tenant `404/403` test for every route using Tenant A session with Tenant B UUIDs.
- Maker-checker self-approval rejection test (`422/403`).
- Expired external auditor & revoked support grant access denial test.
- External portal isolation test proving zero leakage of internal costing/margins/other partners.
- Custom role creation/modification test ensuring privilege escalation beyond actor's own grants is blocked.
