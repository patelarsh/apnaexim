# ApnaExim Owner Decisions Required Before Commercial Launch (`OWNER_DECISIONS_REQUIRED.md`)

**Status:** Pending Owner & Legal/Compliance Decisions (Do Not Hardcode Without Approval)

| # | Decision Area | Current Local State | Required Owner Decision |
|---|---|---|---|
| 1 | Final company legal name | Placeholder: `Spaceon` | Confirm exact registered entity name |
| 2 | Registered office address | Not configured | Provide legal address for invoices & legal pages |
| 3 | Company GSTIN & CIN/LLPIN | Configurable in env/DB | Provide Spaceon GSTIN/PAN/CIN for SaaS invoices |
| 4 | Official support email | Local Mailpit (`hello@apnaexim.local`) | Confirm `support@apnaexim.com` |
| 5 | Official sales email | Local Mailpit | Confirm `sales@apnaexim.com` |
| 6 | Contact telephone number | Omitted on public site | Provide official business phone if desired |
| 7 | Domain ownership | Planned (`apnaexim.com`, `apnaexim.in`) | Confirm DNS registrar control before Phase 7 |
| 8 | Final subscription plans | Trial, Starter, Pro, Business, Enterprise | Approve final plan names & visibility |
| 9 | Monthly pricing (INR/USD) | Configurable / unpriced or demo values | Approve commercial monthly prices |
| 10 | Annual pricing (INR/USD) | Configurable | Approve commercial annual prices |
| 11 | Free trial duration | Default 14 days | Confirm 7 / 14 / 30 days |
| 12 | Included users & branches | Configurable in `plan_entitlements` | Approve per-plan user/branch limits |
| 13 | Storage & document limits | Configurable in `plan_entitlements` | Approve monthly PDF & GB limits |
| 14 | AI usage limits | Disabled by default | Approve AI request/token caps per plan |
| 15 | Refund policy | Draft in `/legal/refund-policy` | Legal counsel + owner sign-off |
| 16 | Cancellation policy | Draft in `/legal/refund-policy` | Legal counsel + owner sign-off |
| 17 | Data retention policy | Draft in `/legal/data-retention` | Legal counsel + statutory retention review |
| 18 | Privacy policy (DPDP/GDPR) | Draft in `/legal/privacy-policy` | Qualified privacy counsel sign-off |
| 19 | Terms of Service | Draft in `/legal/terms-of-service` | Qualified commercial counsel sign-off |
| 20 | Production payment gateway | Razorpay (sandbox/live keys missing) | Complete Razorpay KYC & provide keys |
| 21 | Production SMTP provider | Mailpit locally | Select SES / Postmark / Mailgun / Zoho Mail |
| 22 | Production object storage | MinIO locally | Provision private OCI Object Storage bucket |
| 23 | Independent security review | Internal OWASP ASVS review complete | Schedule external penetration test |
| 24 | Trade compliance sign-off | Effective-dated rules configurable | Qualified EXIM consultant sign-off |
