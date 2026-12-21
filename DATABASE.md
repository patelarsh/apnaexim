# ApnaExim Database Architecture (DATABASE.md)

**Engine:** PostgreSQL 16+ (or 17 LTS)  
**Primary Key Strategy:** UUIDv7 (time-sortable, non-sequential) for tenant and business records; BIGSERIAL only for high-volume append-only internal partitions if benchmarked later. Never treat UUIDs as authorization.  
**Status:** Phase 0 Schema Blueprint (awaiting review)

---

## 1. Conventions and Integrity Rules

| Concern | Standard |
|---|---|
| Tenant isolation | Every tenant-owned table includes `tenant_id uuid NOT NULL REFERENCES tenants(id)`. Foreign keys between tenant-owned tables use composite keys `(tenant_id, foreign_id)` referencing `UNIQUE (tenant_id, id)` so cross-tenant linking is impossible at the DB level. |
| Row-Level Security | Enable and `FORCE ROW LEVEL SECURITY` on every tenant-owned table. Policy: `USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)`. App connects via non-superuser role `apnaexim_app`. |
| Monetary values | `NUMERIC(18,4)` for line totals, unit prices, invoice totals, and ledger postings; `NUMERIC(18,6)` for FX rates and high-precision per-kg costing. Store ISO-4217 `currency_code char(3)` alongside every amount. |
| Weights & volumes | `NUMERIC(18,4)` for net/gross weights and CBM (`weight_uom`, `volume_uom`). |
| Timestamps | `TIMESTAMPTZ` stored in UTC. Organization timezone converts only for display and legal document dates. |
| Enumerations | `VARCHAR(40)` + `CHECK` constraints (preferred over rigid Postgres `ENUM` types so additive migrations remain lock-free). |
| Snapshots | Finalized documents, invoices, and orders store `JSONB` snapshots (`parties_snapshot`, `items_snapshot`, `tax_snapshot`, `fx_snapshot`) so master-data edits never mutate history. |
| Soft deletes | `deleted_at` allowed only on drafts, master records, and CRM entities. Forbidden on audit logs, stock movement ledger, journal lines, finalized documents, and payment allocations. Data erasure under DPDP/GDPR uses explicit anonymization/deletion jobs respecting legal holds and statutory retention. |
| Safe numbering | `document_sequences` uses `UNIQUE (tenant_id, branch_id, financial_year_id, document_type, prefix)` with transactional `SELECT ... FOR UPDATE` inside the same transaction that commits the finalized document. |
| Naming | Lowercase `snake_case`, plural table names, singular FK names (`buyer_id`), explicit index and constraint names (`idx_<table>_<cols>`, `uq_<table>_<cols>`, `fk_<table>_<col>`). |

### RLS Policy Template (applied per tenant table in Phase 1 migrations)

```sql
ALTER TABLE export_orders ENABLE ROW LEVEL SECURITY;
ALTER TABLE export_orders FORCE ROW LEVEL SECURITY;

CREATE POLICY tenant_isolation_export_orders
    ON export_orders
    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid);
```

---

## 2. ER Diagrams by Domain

### 2.1 Tenancy, Identity, Access Control, and Billing

```mermaid
erDiagram
    TENANTS ||--o{ ORGANIZATIONS : owns
    ORGANIZATIONS ||--o{ BRANCHES : has
    ORGANIZATIONS ||--o{ LEGAL_ENTITIES : registers
    ORGANIZATIONS ||--o{ FINANCIAL_YEARS : configures
    TENANTS ||--o{ MEMBERSHIPS : grants
    USERS ||--o{ MEMBERSHIPS : holds
    USERS ||--o{ SESSIONS : creates
    USERS ||--o{ INVITATIONS : sends
    TENANTS ||--o{ ROLES : defines
    ROLES ||--o{ ROLE_PERMISSIONS : contains
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : mapped_in
    MEMBERSHIPS ||--o{ MEMBERSHIP_ROLES : assigned
    ROLES ||--o{ MEMBERSHIP_ROLES : used_by
    SUBSCRIPTION_PLANS ||--o{ SUBSCRIPTIONS : defines
    TENANTS ||--o{ SUBSCRIPTIONS : subscribes
    SUBSCRIPTIONS ||--o{ SUBSCRIPTION_INVOICES : bills
    SUBSCRIPTION_INVOICES ||--o{ PAYMENTS : settled_by
    SUBSCRIPTION_PLANS ||--o{ PLAN_ENTITLEMENTS : grants
    TENANTS ||--o{ FEATURE_ENTITLEMENTS : overrides
    TENANTS ||--o{ DOCUMENT_SEQUENCES : sequences

    TENANTS {
        uuid id PK
        varchar slug UK
        varchar status
        varchar data_region
        timestamptz trial_ends_at
        timestamptz grace_ends_at
    }
    ORGANIZATIONS {
        uuid id PK
        uuid tenant_id FK
        varchar legal_name
        varchar trade_name
        varchar gstin
        varchar iec
        varchar pan
        varchar default_currency
        varchar timezone
    }
    BRANCHES {
        uuid id PK
        uuid tenant_id FK
        uuid organization_id FK
        varchar code
        varchar name
        boolean is_head_office
    }
    USERS {
        uuid id PK
        varchar email UK
        varchar password_hash
        boolean is_platform_staff
        timestamptz email_verified_at
        text totp_secret_encrypted
    }
    MEMBERSHIPS {
        uuid id PK
        uuid tenant_id FK
        uuid user_id FK
        uuid default_branch_id FK
        varchar status
        boolean is_external_partner
    }
    SUBSCRIPTIONS {
        uuid id PK
        uuid tenant_id FK
        uuid plan_id FK
        varchar status
        varchar billing_cycle
        timestamptz current_period_end
    }
    SUBSCRIPTION_INVOICES {
        uuid id PK
        uuid tenant_id FK
        uuid subscription_id FK
        varchar invoice_number UK
        numeric subtotal_amount
        numeric tax_amount
        numeric total_amount
        char currency_code
        varchar status
    }
```

### 2.2 Master Data, CRM, Catalog, and Export Costing

```mermaid
erDiagram
    HS_CODES ||--o{ PRODUCTS : classifies
    PRODUCT_CATEGORIES ||--o{ PRODUCTS : groups
    PRODUCTS ||--o{ PRODUCT_ATTRIBUTES : describes
    PRODUCTS ||--o{ PRODUCT_BATCHES : tracks
    BUSINESS_PARTNERS ||--o{ PARTNER_CONTACTS : has
    BUSINESS_PARTNERS ||--o{ PARTNER_ADDRESSES : has
    BUSINESS_PARTNERS ||--o{ LEADS : converts_from
    LEADS ||--o{ INQUIRIES : generates
    BUSINESS_PARTNERS ||--o{ INQUIRIES : submits
    INQUIRIES ||--o{ COSTING_SHEETS : estimates
    COSTING_SHEETS ||--o{ COSTING_ITEMS : details
    PRODUCTS ||--o{ COSTING_ITEMS : prices
    EXCHANGE_RATES ||--o{ COSTING_SHEETS : snapshots

    BUSINESS_PARTNERS {
        uuid id PK
        uuid tenant_id FK
        varchar partner_type
        varchar legal_name
        varchar country_code
        varchar tax_id
        numeric credit_limit
        char preferred_currency
        varchar risk_status
    }
    PRODUCTS {
        uuid id PK
        uuid tenant_id FK
        varchar sku
        varchar name
        uuid hs_code_id FK
        varchar hsn_code
        char origin_country_code
        numeric purchase_price
        numeric selling_price
        char currency_code
        numeric net_weight
        numeric gross_weight
    }
    PRODUCT_BATCHES {
        uuid id PK
        uuid tenant_id FK
        uuid product_id FK
        varchar batch_number
        varchar lot_number
        date manufactured_on
        date expires_on
        varchar quality_status
    }
    COSTING_SHEETS {
        uuid id PK
        uuid tenant_id FK
        varchar costing_number
        varchar incoterm_code
        varchar transport_mode
        numeric fx_rate_snapshot
        numeric margin_percent
        numeric total_cost_base
        char base_currency
        char quote_currency
    }
    COSTING_ITEMS {
        uuid id PK
        uuid tenant_id FK
        uuid costing_sheet_id FK
        uuid product_id FK
        varchar cost_bucket
        varchar responsibility
        numeric quantity
        numeric unit_cost
        numeric total_cost
    }
```

### 2.3 Sales/Export Orders and Import/Purchase Orders

```mermaid
erDiagram
    INQUIRIES ||--o{ QUOTATIONS : quoted_in
    QUOTATIONS ||--o{ QUOTATION_ITEMS : contains
    QUOTATIONS ||--o{ EXPORT_ORDERS : converts_to
    EXPORT_ORDERS ||--o{ SALES_ORDER_ITEMS : contains
    EXPORT_ORDERS ||--o{ COMMERCIAL_INVOICES : bills
    COMMERCIAL_INVOICES ||--o{ INVOICE_ITEMS : contains
    EXPORT_ORDERS ||--o{ PACKING_LISTS : packs
    PACKING_LISTS ||--o{ PACKAGES : contains
    EXPORT_ORDERS ||--o{ ORDER_AMENDMENTS : amended_by
    BUSINESS_PARTNERS ||--o{ PURCHASE_ORDERS : supplies
    PURCHASE_ORDERS ||--o{ PURCHASE_ORDER_ITEMS : contains
    PURCHASE_ORDERS ||--o{ IMPORT_ORDERS : fulfills
    IMPORT_ORDERS ||--o{ BILLS_OF_ENTRY : clears
    IMPORT_ORDERS ||--o{ LANDED_COST_ALLOCATIONS : allocates

    QUOTATIONS {
        uuid id PK
        uuid tenant_id FK
        uuid buyer_id FK
        varchar quotation_number
        varchar incoterm_code
        char currency_code
        numeric total_amount
        varchar status
        date valid_until
    }
    EXPORT_ORDERS {
        uuid id PK
        uuid tenant_id FK
        uuid branch_id FK
        uuid buyer_id FK
        varchar order_number
        varchar incoterm_code
        char currency_code
        numeric fx_rate_snapshot
        numeric total_amount
        varchar status
        date target_ship_date
    }
    COMMERCIAL_INVOICES {
        uuid id PK
        uuid tenant_id FK
        uuid export_order_id FK
        varchar invoice_number
        varchar invoice_type
        varchar status
        numeric subtotal_amount
        numeric tax_amount
        numeric total_amount
        jsonb parties_snapshot
        jsonb fx_snapshot
        timestamptz finalized_at
    }
    IMPORT_ORDERS {
        uuid id PK
        uuid tenant_id FK
        uuid supplier_id FK
        varchar order_number
        varchar incoterm_code
        char currency_code
        numeric total_amount
        varchar status
    }
    LANDED_COST_ALLOCATIONS {
        uuid id PK
        uuid tenant_id FK
        uuid import_order_id FK
        varchar allocation_method
        numeric total_duty
        numeric total_freight
        numeric total_other_costs
    }
```

### 2.4 Document Engine, Shipments, and Containers

```mermaid
erDiagram
    DOCUMENT_TEMPLATES ||--o{ DOCUMENT_VERSIONS : renders
    DOCUMENT_RECORDS ||--o{ DOCUMENT_VERSIONS : stores
    DOCUMENT_RECORDS ||--o{ DOCUMENT_APPROVALS : reviewed_by
    DOCUMENT_RECORDS ||--o{ DOCUMENT_SHARES : shared_via
    EXPORT_ORDERS ||--o{ SHIPMENTS : ships_as
    IMPORT_ORDERS ||--o{ SHIPMENTS : arrives_as
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : carries
    SHIPMENTS ||--o{ CONTAINERS : loads
    SHIPMENTS ||--o{ SHIPMENT_MILESTONES : logs
    SHIPMENTS ||--o{ DOCUMENT_RECORDS : attaches

    DOCUMENT_TEMPLATES {
        uuid id PK
        uuid tenant_id FK
        varchar document_type
        varchar name
        varchar page_size
        integer version
        boolean is_default
    }
    DOCUMENT_RECORDS {
        uuid id PK
        uuid tenant_id FK
        varchar document_type
        varchar issuance_category
        varchar document_number
        varchar status
        varchar source_type
        uuid source_id
        uuid supersedes_id FK
        timestamptz finalized_at
    }
    DOCUMENT_VERSIONS {
        uuid id PK
        uuid tenant_id FK
        uuid document_record_id FK
        integer version_number
        jsonb payload_snapshot
        varchar pdf_object_key
        varchar sha256_hash
        varchar qr_token_hash
    }
    SHIPMENTS {
        uuid id PK
        uuid tenant_id FK
        varchar shipment_number
        varchar transport_mode
        varchar pol_code
        varchar pod_code
        varchar booking_ref
        varchar bl_awb_ref
        date etd
        date eta
        varchar status
    }
    CONTAINERS {
        uuid id PK
        uuid tenant_id FK
        uuid shipment_id FK
        varchar container_number
        varchar seal_number
        varchar container_type
        numeric gross_weight_kg
        numeric cbm
    }
```

### 2.5 Inventory, Warehouses, and Quality Management

```mermaid
erDiagram
    WAREHOUSES ||--o{ INVENTORY_MOVEMENTS : records
    PRODUCTS ||--o{ INVENTORY_MOVEMENTS : moves
    PRODUCT_BATCHES ||--o{ INVENTORY_MOVEMENTS : tracks
    WAREHOUSES ||--o{ STOCK_BALANCES : summarizes
    WAREHOUSES ||--o{ STOCK_RESERVATIONS : holds
    IMPORT_ORDERS ||--o{ GOODS_RECEIPT_NOTES : receives
    GOODS_RECEIPT_NOTES ||--o{ INVENTORY_MOVEMENTS : posts
    PRODUCTS ||--o{ QUALITY_SPECS : defines
    PRODUCT_BATCHES ||--o{ QUALITY_INSPECTIONS : inspected_in
    QUALITY_INSPECTIONS ||--o{ QUALITY_TEST_RESULTS : records
    QUALITY_INSPECTIONS ||--o{ NONCONFORMANCE_REPORTS : raises

    WAREHOUSES {
        uuid id PK
        uuid tenant_id FK
        uuid branch_id FK
        varchar code
        varchar name
        varchar city
    }
    INVENTORY_MOVEMENTS {
        uuid id PK
        uuid tenant_id FK
        uuid warehouse_id FK
        uuid product_id FK
        uuid batch_id FK
        varchar movement_type
        numeric quantity_delta
        numeric unit_cost
        varchar ref_type
        uuid ref_id
        timestamptz occurred_at
    }
    STOCK_BALANCES {
        uuid id PK
        uuid tenant_id FK
        uuid warehouse_id FK
        uuid product_id FK
        uuid batch_id FK
        numeric on_hand_qty
        numeric reserved_qty
        numeric weighted_avg_cost
    }
    QUALITY_INSPECTIONS {
        uuid id PK
        uuid tenant_id FK
        uuid batch_id FK
        varchar status
        varchar disposition
        date inspected_on
        uuid approved_by FK
    }
```

### 2.6 Finance (Operational First + GL Extension), Payments, Compliance, Integrations, and Audit

> **ADR-007 Note:** `financial_accounts`, `journal_entries`, and `journal_lines` below represent the **future Phase 3+/deferred double-entry GL schema**, included so core operational finance tables (`receivables`, `payables`, `trade_payments`, `payment_allocations`, `expenses`, `ebrc_records`) carry clean nullable `journal_entry_id` hooks and do not require rewriting later.

```mermaid
erDiagram
    BANK_ACCOUNTS ||--o{ TRADE_PAYMENTS : receives_or_pays
    FINANCIAL_ACCOUNTS ||--o{ JOURNAL_LINES : classifies
    JOURNAL_ENTRIES ||--o{ JOURNAL_LINES : contains
    RECEIVABLES ||--o{ PAYMENT_ALLOCATIONS : settled_by
    PAYABLES ||--o{ PAYMENT_ALLOCATIONS : settled_by
    TRADE_PAYMENTS ||--o{ PAYMENT_ALLOCATIONS : allocates
    SHIPMENTS ||--o{ EXPENSES : incurs
    COMPLIANCE_RULES ||--o{ COMPLIANCE_TASKS : triggers
    SHIPMENTS ||--o{ COMPLIANCE_TASKS : requires
    TENANTS ||--o{ CERTIFICATES : stores
    TENANTS ||--o{ INTEGRATIONS : configures
    INTEGRATIONS ||--o{ WEBHOOK_EVENTS : logs
    TENANTS ||--o{ AUDIT_LOGS : records

    FINANCIAL_ACCOUNTS {
        uuid id PK
        uuid tenant_id FK
        varchar code
        varchar name
        varchar account_type
        uuid parent_id FK
    }
    JOURNAL_ENTRIES {
        uuid id PK
        uuid tenant_id FK
        uuid financial_year_id FK
        varchar entry_number
        date entry_date
        varchar status
        varchar ref_type
        uuid ref_id
        timestamptz posted_at
    }
    JOURNAL_LINES {
        uuid id PK
        uuid tenant_id FK
        uuid journal_entry_id FK
        uuid account_id FK
        numeric debit_base
        numeric credit_base
        numeric txn_amount
        char txn_currency
        numeric fx_rate
    }
    RECEIVABLES {
        uuid id PK
        uuid tenant_id FK
        uuid buyer_id FK
        uuid invoice_id FK
        numeric original_amount
        numeric balance_amount
        char currency_code
        date due_date
        varchar status
    }
    COMPLIANCE_RULES {
        uuid id PK
        uuid tenant_id FK
        varchar rule_code
        varchar authority
        varchar source_reference
        date effective_from
        date effective_to
        jsonb condition_json
    }
    AUDIT_LOGS {
        uuid id PK
        uuid tenant_id FK
        uuid actor_user_id
        varchar action
        varchar resource_type
        uuid resource_id
        varchar request_id
        jsonb before_redacted
        jsonb after_redacted
        timestamptz occurred_at
    }
```

---

## 3. Complete Table Catalog

| Domain | Tables |
|---|---|
| Tenancy & Org | `tenants`, `organizations`, `branches`, `legal_entities`, `financial_years`, `document_sequences`, `org_bank_accounts`, `org_signatories`, `org_registrations` |
| Identity & Access | `users`, `memberships`, `invitations`, `sessions`, `personal_access_tokens`, `login_events`, `mfa_recovery_codes`, `passkey_credentials`, `sso_providers`, `roles`, `permissions`, `role_permissions`, `membership_roles`, `approval_workflows`, `approval_requests`, `approval_steps`, `support_access_grants` |
| Billing & Platform | `subscription_plans`, `plan_entitlements`, `subscriptions`, `feature_entitlements`, `coupons`, `coupon_redemptions`, `subscription_invoices`, `subscription_payments`, `refunds`, `system_announcements`, `email_templates`, `support_tickets`, `support_ticket_messages`, `platform_settings` |
| Master Data | `countries`, `states`, `cities`, `currencies`, `exchange_rates`, `ports`, `airports`, `icds`, `uoms`, `hs_codes`, `hsn_codes`, `product_categories`, `packaging_types`, `container_types`, `carriers`, `banks`, `incoterms`, `payment_terms`, `tax_rates`, `document_types`, `certification_authorities`, `inspection_agencies`, `transport_modes`, `export_promotion_councils` |
| CRM & Partners | `leads`, `lead_activities`, `inquiries`, `business_partners`, `partner_contacts`, `partner_addresses`, `partner_bank_accounts`, `partner_notes`, `partner_risk_reviews` |
| Catalog | `products`, `product_attribute_definitions`, `product_attributes`, `product_batches`, `product_suppliers`, `product_media`, `product_restrictions` |
| Costing | `costing_sheets`, `costing_items`, `costing_comparisons`, `duty_estimate_rules` |
| Sales / Export | `quotations`, `quotation_items`, `proforma_invoices`, `proforma_invoice_items`, `sales_contracts`, `export_orders`, `sales_order_items`, `order_amendments`, `commercial_invoices`, `invoice_items`, `credit_debit_notes`, `packing_lists`, `packages`, `package_items` |
| Import / Purchase | `purchase_inquiries`, `supplier_quotations`, `purchase_orders`, `purchase_order_items`, `import_orders`, `supplier_invoices`, `bills_of_entry`, `landed_cost_allocations`, `landed_cost_items`, `purchase_returns` |
| Documents | `document_templates`, `document_records`, `document_versions`, `document_approvals`, `document_shares`, `document_bundles`, `attachments` |
| Shipments & Logistics | `shipments`, `shipment_items`, `containers`, `container_load_plans`, `shipment_milestones`, `tracking_events` |
| Inventory | `warehouses`, `inventory_movements`, `stock_balances`, `stock_reservations`, `goods_receipt_notes`, `grn_items`, `stock_transfers`, `stock_adjustments`, `pick_lists`, `stock_reconciliations` |
| Quality | `quality_specs`, `quality_inspection_plans`, `quality_inspections`, `quality_samples`, `quality_test_results`, `nonconformance_reports`, `corrective_actions` |
| Finance & Payments | `bank_accounts`, `financial_accounts`, `journal_entries`, `journal_lines`, `receivables`, `payables`, `trade_payments`, `payment_allocations`, `letters_of_credit`, `lc_checklists`, `ebrc_records`, `expenses`, `bank_reconciliations`, `fx_revaluations` |
| Compliance | `compliance_rules`, `compliance_tasks`, `certificates`, `organization_licenses`, `rodtep_drawback_rates`, `scomet_reviews`, `compliance_reminders` |
| Notifications & Integrations | `notifications`, `notification_deliveries`, `integrations`, `integration_logs`, `webhook_events`, `saved_views`, `saved_reports`, `report_schedules`, `ai_usage_logs` |
| Governance & Audit | `audit_logs`, `activity_logs`, `security_events`, `privacy_requests`, `retention_policies`, `legal_holds`, `consent_records` |

---

## 4. Critical Indexing Strategy

- Every tenant-scoped table starts composite B-tree indexes with `tenant_id` (`(tenant_id, status, created_at DESC)`, `(tenant_id, order_number)`).
- Unique business keys are scoped per tenant: `UNIQUE (tenant_id, sku)`, `UNIQUE (tenant_id, invoice_number)`, `UNIQUE (tenant_id, idempotency_key)` on payment/webhook tables.
- Partial indexes for active work queues: `WHERE status IN ('pending_approval', 'under_review')`, `WHERE balance_amount > 0`, `WHERE expires_on IS NOT NULL`.
- GIN indexes for `JSONB` payload filtering (only where queried) and `pg_trgm` indexes on partner legal names, product names, and HS descriptions for fast scoped search.
- Immutable append-only partitioning plan: partition `audit_logs`, `activity_logs`, `security_events`, `inventory_movements`, and `webhook_events` monthly/quarterly once row volume exceeds benchmarked thresholds (Phase 4/5 operational scaling).

---

## 5. Key Data Integrity Invariants

1. `journal_entries` cannot transition to `posted` unless `SUM(debit_base) = SUM(credit_base)` and total lines >= 2 (verified in app transaction and optional deferred DB trigger).
2. `inventory_movements` is append-only. `stock_balances` is updated atomically inside the same transaction via row lock (`SELECT ... FOR UPDATE`). Negative `on_hand_qty` raises an error unless `allow_negative_stock = true` on tenant config and authorized.
3. `commercial_invoices`, `packing_lists`, and `document_versions` with `finalized_at IS NOT NULL` reject `UPDATE`/`DELETE` on financial/snapshot columns (DB trigger enforcement in Phase 2).
4. `payment_allocations` enforce `SUM(allocated_amount) <= payment.amount` and `<= target.balance_amount` under row locks.
5. `audit_logs` revokes `UPDATE` and `DELETE` privileges from `apnaexim_app`.
6. Deleting/closing a tenant runs a retention-aware workflow: legal holds and statutory accounting records (per applicable Indian law reviewed by counsel) are preserved in cold encrypted archives while personal data eligible for erasure is purged or anonymized.
