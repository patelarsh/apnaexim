import { Head, Link } from '@inertiajs/react';
import { PublicLayout } from '@/layouts/PublicLayout';

const SOLUTIONS = [
  { title: 'Spices & Agricultural Exports', desc: 'Configurable moisture, volatile oil, aflatoxin, and purity specs, FEFO batch traceability from farm/supplier GRN to container stuffing, and Spices Board CRES / phytosanitary checklists.' },
  { title: 'Food & Processed Food Exports', desc: 'Shelf-life and best-before batch tracking, FSSAI/APEDA registration expiry alerts, and quarantine hold enforcement before dispatch.' },
  { title: 'Merchant Exporters', desc: 'Back-to-back supplier POs linked to customer export orders, multi-supplier consolidation into FCL/LCL shipments, and order-level contribution analysis.' },
  { title: 'Manufacturing Exporters', desc: 'Cleaning, sorting, grading, and repacking workflows with input-output batch traceability, yield/wastage tracking, and LUT/IGST export records.' },
  { title: 'Importers & Distributors', desc: 'Import orders, Bill of Entry & duty component records, BigDecimal landed cost allocation by qty/weight/volume/value, and IDPMS settlement tracking.' },
  { title: 'Textile, Garment & Engineering Exporters', desc: 'Multi-packaging carton/pallet CBM calculations, custom product attributes, partial shipments, and Letter of Credit discrepancy checklists.' },
  { title: 'General Trading & EXIM Consultants', desc: 'Multi-organization switching, isolated client workspaces, Buyer/Supplier portals, and centralized document numbering and sharing.' },
];

export default function PublicSolutions() {
  return (
    <PublicLayout>
      <Head title="Industry Solutions — ApnaExim" />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <div className="max-w-3xl space-y-2">
          <h1 className="text-[30px] font-bold">Industry Solutions</h1>
          <p className="text-[15px] text-[var(--color-text-muted)]">
            Configurable product attributes, quality parameters, and document checklists adapt to your commodity and destination market without hardcoded assumptions.
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {SOLUTIONS.map((s) => (
            <article key={s.title} className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 space-y-2">
              <h2 className="text-[16px] font-semibold">{s.title}</h2>
              <p className="text-[13px] text-[var(--color-text-muted)] leading-[1.55]">{s.desc}</p>
            </article>
          ))}
        </div>

        <Link href="/register" className="inline-flex items-center justify-center h-10 px-5 rounded-[6px] text-[14px] font-medium bg-[var(--color-accent)] text-[var(--color-accent-fg)]">
          Start a free trial workspace
        </Link>
      </section>
    </PublicLayout>
  );
}
