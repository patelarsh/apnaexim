# ApnaExim Owner Acceptance & Review Guide (`OWNER_ACCEPTANCE_GUIDE.md`)

**Local URL:** `http://localhost:8080`  
**Mailpit Email Inbox:** `http://127.0.0.1:8025`  
**MinIO Private Object Storage:** `http://127.0.0.1:9001`

---

## 1. Quick Start Commands (Localhost Docker)
```powershell
docker compose up -d
```
Shutdown:
```powershell
docker compose down
```

---

## 2. Isolated Demonstration Accounts (`OwnerReviewSeeder`)
> **Security Notice:** These accounts exist **only** in the local demonstration environment (`OwnerReviewSeeder` / `OrigintraPilotSeeder`) and are never seeded in production.

| Role | Email | Password | Primary Review URL |
|---|---|---|---|
| **Platform Super Administrator** | `superadmin@apnaexim.example.test` | `OwnerReview!2026` | `/admin` (requires MFA setup on first login) |
| **Organization Owner** | `pilot-owner@origintra.example.test` | `PilotDemo!2026` | `/dashboard` |
| **Export Documentation Employee** | `docs@origintra.example.test` | `OwnerReview!2026` | `/documents`, `/commercial` |
| **Procurement Employee** | `procurement@origintra.example.test` | `OwnerReview!2026` | `/procurement` |
| **Warehouse Employee** | `warehouse@origintra.example.test` | `OwnerReview!2026` | `/inventory` |
| **Quality Employee** | `quality@origintra.example.test` | `OwnerReview!2026` | `/quality` |
| **Finance Employee** | `finance@origintra.example.test` | `OwnerReview!2026` | `/finance`, `/finance/banking`, `/finance/profitability` |
| **Compliance Employee** | `compliance@origintra.example.test` | `OwnerReview!2026` | `/compliance` |
| **Customer Portal User** | `buyer@albarakah.example.test` | `OwnerReview!2026` | `/portal/buyer` |
| **Supplier Portal User** | `supplier@unjhaagro.example.test` | `OwnerReview!2026` | `/portal/supplier` |
| **Freight Forwarder Portal User** | `forwarder@kaverifreight.example.test` | `OwnerReview!2026` | `/portal/partner` |

---

## 3. Owner Review Checklists
- **Public Website:** Visit `/`, `/features`, `/solutions`, `/pricing`, `/about`, `/contact` (submit a test inquiry and verify it arrives in Mailpit `127.0.0.1:8025`), `/resources`, and `/legal`.
- **Export Workflow:** Log in as Organization Owner -> `/partners` -> `/products` -> `/costing` -> `/commercial` -> `/shipments` -> generate Shipping Instructions PDF -> verify download.
- **Finance & Compliance:** Visit `/finance`, `/finance/banking`, `/finance/profitability`, `/compliance`, and `/reports/center`.
- **Partner Portals:** Log in as `buyer@albarakah.example.test` (`/portal/buyer`), `supplier@unjhaagro.example.test` (`/portal/supplier`), and `forwarder@kaverifreight.example.test` (`/portal/partner`) to confirm strict partner isolation.
- **Generated PDF Samples:** All 41 template PDFs are saved in `docs/samples/phase6-1/` and indexed in `docs/DOCUMENT_TEMPLATE_INVENTORY.md`.
- **Reporting Defects:** Record any defect with the exact URL, user role, steps to reproduce, and screenshot.
