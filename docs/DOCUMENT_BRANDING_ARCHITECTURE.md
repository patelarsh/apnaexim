# Document Branding Architecture (White-Label PDF System)

## 1. Tenant-Isolated Branding Data Model
- **Table:** `organizations` (protected by PostgreSQL `FORCE ROW LEVEL SECURITY` on `tenant_id`).
- **Columns Added (`2026_12_25_000003`):** `document_template_family`, `brand_primary_color`, `brand_accent_color`, `logo_placement`, `stamp_object_key`, `signature_object_key`, `signatory_name`, `signatory_designation`, `default_bank_*`, `document_header_text`, `document_footer_text`, `document_declaration_text`, `show_stamp_on_documents`, `show_signature_on_documents`.
- **Historical Immutability (`document_records`):** Stores `template_family` and `branding_snapshot` (JSONB) alongside `data_snapshot`, `sha256_hash`, and `object_key` so changing a company logo, color, or template family later never mutates previously finalized PDFs.

## 2. Private Asset Security & SVG Sanitization (`DocumentBrandingService`)
- Logos, stamps, and signatures are stored exclusively in private `s3_private` MinIO storage under `tenants/{tenantId}/branding/{type}.{ext}`.
- Cross-tenant prefix enforcement (`str_starts_with($objectKey, "tenants/{$tenantId}/")`) prevents any tenant from loading another tenant's assets.
- SVG uploads are stripped of `<script>`, `<foreignObject>`, `on*` event attributes, and external `http(s):` / `javascript:` `href` references before storage, and assets are base64-inlined for zero-egress Chromium rendering.
- **No ApnaExim/Spaceon Fallback:** If a tenant has not uploaded a logo, the header renders a professionally typeset company name — never an ApnaExim or Spaceon mark.
