import { Head, Link } from '@inertiajs/react';
import { PublicLayout } from '@/layouts/PublicLayout';

const FEATURE_GROUPS = [
  {
    slug: 'commercial-docs',
    title: 'Export Documentation & Costing',
    status: 'Available',
    items: [
      'Export documentation (41 A4 PDF templates via isolated Chromium worker)',
      'Export costing across all 11 Incoterms 2020 with BigDecimal precision',
      'Quotations, Proforma Invoices, Sales Contracts, Export Orders & Commercial Invoices',
      'Packing Lists, Combined Invoice/Packing List, Bill of Exchange & Bank Covering Letters',
    ],
  },
  {
    slug: 'logistics-inventory',
    title: 'Shipments, Procurement, Inventory & Quality',
    status: 'Available',
    items: [
      'Shipment management (sea/air/road/rail/multimodal, partial & split shipments)',
      'ISO 6346 container check-digit validation, payload limits & VGM worksheets',
      'Procurement, import orders, duty records & BigDecimal landed cost allocation',
      'Multi-warehouse immutable stock ledger, FEFO/FIFO batches, COA & quarantine holds',
    ],
  },
  {
    slug: 'finance-compliance',
    title: 'Operational Finance & Indian EXIM Compliance',
    status: 'Available',
    items: [
      'Accounts Receivable & Payable with maker-checker approvals & 3-way matching',
      'Multi-currency FX snapshots, realized FX gain/loss & bank statement reconciliation',
      'Letter of Credit tracking, export realization (FIRC/e-BRC) & import settlements',
      'IEC, GSTIN, LUT, CRES, APEDA registrations, RoDTEP/Drawback & compliance calendar',
    ],
  },
  {
    slug: 'portals-integrations',
    title: 'Portals, Automation, Integrations & Optional AI',
    status: 'Mixed (Local + Credential-Dependent)',
    items: [
      'Isolated Buyer, Supplier & Freight Forwarder portals with internal review queues',
      'Tally XML voucher export, scoped Public API v1 & SSRF-protected outbound webhooks',
      'Loop-guarded workflow automation, team tasks & formula-safe bulk CSV/Excel import',
      'Optional AI & OCR (disabled by default; external Zoho/WhatsApp/FX/Gov adapters require credentials)',
    ],
  },
];

export default function PublicFeatures() {
  return (
    <PublicLayout>
      <Head title="Features — ApnaExim" />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <div className="max-w-3xl space-y-2">
          <h1 className="text-[30px] font-bold">Platform Capabilities</h1>
          <p className="text-[15px] text-[var(--color-text-muted)]">
            Every feature listed below corresponds to implemented modules in ApnaExim. External third-party adapters that require merchant or government API credentials remain explicitly disabled until configured.
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {FEATURE_GROUPS.map((g) => (
            <section key={g.slug} id={g.slug} className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 space-y-3">
              <div className="flex items-center justify-between gap-2">
                <h2 className="text-[17px] font-semibold">{g.title}</h2>
                <span className="text-[11px] font-medium px-2 py-0.5 rounded bg-[var(--color-bg)] border border-[var(--color-border)]">
                  {g.status}
                </span>
              </div>
              <ul className="list-disc pl-5 space-y-1.5 text-[13px] text-[var(--color-text-muted)]">
                {g.items.map((item) => (
                  <li key={item}>{item}</li>
                ))}
              </ul>
            </section>
          ))}
        </div>

        <div className="pt-2">
          <Link href="/contact" className="text-[14px] font-medium text-[var(--color-accent)] hover:underline">
            Request a walkthrough of any module →
          </Link>
        </div>
      </section>
    </PublicLayout>
  );
}
