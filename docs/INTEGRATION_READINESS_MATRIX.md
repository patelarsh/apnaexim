# ApnaExim External Integration Readiness Matrix (`INTEGRATION_READINESS_MATRIX.md`)

**Generated:** 2026-12-21  
**Policy:** Unconfigured or unauthorized integrations remain visibly disabled and never fabricate live responses.

| Provider | Implemented Capabilities | Auth / Credentials Required | Local / Contract Status | Sandbox / Live Status | Production Activation Owner |
|---|---|---|---|---|---|
| **Mailpit (Local SMTP)** | Transactional & portal emails | Local Docker SMTP (`1025`) | **Sandbox Verified** | Local only | DevOps (swap to prod SMTP) |
| **MinIO (Local S3)** | Private document & PDF storage | Local access/secret key | **Sandbox Verified** | Local only | DevOps (swap to OCI Object Storage) |
| **Razorpay** | Subscription checkout, HMAC webhooks, replay guard, refunds | `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` | **Contract & Webhook Verified** | **Blocked by Missing Sandbox Keys** | Founder / Finance |
| **Tally** | Ledger mappings, Tally XML voucher export, dedup | None (file export) | **Local Sample Verified** (`docs/samples/phase5-tally-voucher.xml`) | Live TallyPrime import untested | Customer Accounting Team |
| **Zoho Books** | OAuth & mapping/sync schema | Zoho OAuth Client ID/Secret | **Contract Tested** | **Disabled (Missing Credentials)** | Product / Customer |
| **WhatsApp Business / SMS** | Consent registry, opt-out guard, audit log | Meta Business / DLT approval + API token | **Contract Tested** | **Disabled (Missing Credentials)** | Founder / Compliance |
| **Exchange-Rate Providers** | Market/bank/customs-notified rate types, snapshots | Provider API key | **Contract Tested** | **Disabled (Missing Credentials)** | Finance Admin |
| **Shipment Tracking** | Carrier event vs internal milestone separation | Carrier/aggregator API key | **Contract Tested** | **Disabled (Missing Credentials)** | Operations |
| **DGFT / ICEGATE / GST GSP / e-Invoice** | Disabled reference & checklist interfaces | Authorized GSP/API license & KYC | **Disabled Interface Only** | **Blocked by Unavailable Authorized API Access** | Legal / Compliance |
| **Optional AI / OCR** | Opt-in config, PII redaction, injection guard, human review queue | Org API key + consent | **Local Draft & Fixture Verified** | **Disabled by Default** | Org Admin |
| **Outbound Webhooks** | Event subscriptions, HMAC-SHA256, SSRF IP guard | Tenant endpoint URL | **Local & Security Verified** | Ready per tenant | Org Admin |
