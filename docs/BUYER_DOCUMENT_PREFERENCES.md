# Buyer-Specific Document Preferences

## 1. Schema (`2026_12_25_000004_add_buyer_document_preferences_to_partners.php`)
- `business_partners.preferred_template_family` (`classic_corporate` | `premium_minimal` | `international_trade`, nullable)
- `business_partners.document_preferences` (`jsonb`, nullable: supports controlled `declaration_text`, `terms_and_conditions`, `required_fields`, `packaging_note`)

## 2. Controlled Inheritance & Safety
- In `DocumentEngineService::buildSnapshot()`, when the source record has a `partner_id`, any valid `preferred_template_family` and controlled text preferences on that buyer override the organization default for newly generated documents.
- Mandatory legal/commercial fields (exporter details, currency, quantities, HS codes, totals) can never be hidden or removed.
- Arbitrary HTML/CSS/JS templates are never permitted; preferences select only from the 3 verified enterprise template families and plain-text terms/declarations.
- Historical finalized PDFs remain immutable via `document_records.branding_snapshot` and `template_family`.
