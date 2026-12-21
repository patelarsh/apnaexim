import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { PublicLayout } from '@/layouts/PublicLayout';

const GUIDES = [
  { category: 'Getting Started', title: 'Organization onboarding & fiscal setup', summary: 'Set up your legal entity, IEC/GSTIN format checks, head office branch, and document numbering series.' },
  { category: 'Documentation', title: 'Commercial Invoice, Proforma Invoice & Packing List', summary: 'Generate immutable A4 PDFs with repeated multi-page headers, SHA-256 hashes, and revocable sharing links.' },
  { category: 'Costing', title: 'Incoterms 2020 Export Costing & Container CBM', summary: 'Compare FOB, CIF, and DDP margins using BigDecimal math and container payload utilization warnings.' },
  { category: 'Logistics & Inventory', title: 'Shipments, Landed Costs & Batch Traceability', summary: 'Allocate import duties across GRNs, enforce QC quarantine holds, and trace finished lots back to supplier batches.' },
  { category: 'Compliance & Finance', title: 'AR/AP, e-BRC Realization & Indian EXIM Rules', summary: 'Educational overview of tracking FIRC/e-BRC references, LUT records, and effective-dated compliance checklists (not legal advice).' },
  { category: 'Portals & Billing', title: 'Buyer/Supplier Portals & Subscription Management', summary: 'Invite external partners with scoped visibility and review every external submission before posting.' },
];

export default function PublicResources() {
  const [query, setQuery] = useState('');
  const filtered = GUIDES.filter(
    (g) =>
      g.title.toLowerCase().includes(query.toLowerCase()) ||
      g.category.toLowerCase().includes(query.toLowerCase()) ||
      g.summary.toLowerCase().includes(query.toLowerCase()),
  );

  return (
    <PublicLayout>
      <Head title="Resources & Help Guides — ApnaExim" />
      <section className="max-w-6xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4">
          <div className="space-y-2 max-w-2xl">
            <h1 className="text-[30px] font-bold">Public Resources &amp; Guides</h1>
            <p className="text-[14px] text-[var(--color-text-muted)]">
              Product documentation and educational workflow guides. Regulatory references inside ApnaExim are informational only and do not constitute legal or customs advice.
            </p>
          </div>
          <input
            type="search"
            aria-label="Search guides"
            placeholder="Search guides..."
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            className="h-9 w-64 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] text-[13px]"
          />
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {filtered.map((g) => (
            <article key={g.title} className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-1.5">
              <div className="text-[11px] font-semibold uppercase text-[var(--color-accent)]">{g.category}</div>
              <h2 className="text-[15px] font-semibold">{g.title}</h2>
              <p className="text-[13px] text-[var(--color-text-muted)]">{g.summary}</p>
            </article>
          ))}
        </div>
      </section>
    </PublicLayout>
  );
}
