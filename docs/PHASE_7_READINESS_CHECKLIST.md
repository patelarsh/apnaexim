# ApnaExim Phase 7 Readiness Checklist (`PHASE_7_READINESS_CHECKLIST.md`)

1. [ ] Explicit user authorization to connect to Oracle Cloud Infrastructure (12 GB RAM server).
2. [ ] Configure DNS records (`apnaexim.com`, `app.apnaexim.com`, `admin.apnaexim.com`, `api.apnaexim.com`, `help.apnaexim.com`).
3. [ ] Provision production secrets (DB passwords, `APP_KEY`, OCI Object Storage keys, SMTP credentials).
4. [ ] Legal counsel sign-off on all 8 draft legal policies in `resources/js/pages/Public/Legal.tsx`.
5. [ ] Qualified Indian EXIM compliance expert sign-off on regulatory rule templates and document checklists.
6. [ ] Independent third-party penetration test (OWASP ASVS Level 2) with zero open Critical/High findings.
7. [ ] Razorpay KYC & live/sandbox merchant keys configured before enabling paid checkout.
8. [ ] Execute production load test & encrypted off-server OCI backup restore drill on the live OCI node.
