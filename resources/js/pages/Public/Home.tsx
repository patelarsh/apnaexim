import { Head, Link } from '@inertiajs/react';
import { PublicLayout } from '@/layouts/PublicLayout';

interface PlanPreview {
  code: string;
  name: string;
  monthly_price: string | null;
  annual_price: string | null;
  currency_code: string;
  trial_days: number;
}

export default function PublicHome({
  plans = [],
}: {
  plans?: PlanPreview[];
}) {
  return (
    <PublicLayout>
      <Head title="ApnaExim — Global Trade. Simplified.">
        <meta
          name="description"
          content="ApnaExim is an integrated export-import SaaS platform by Spaceon for documentation, costing, shipments, inventory, operational finance, and Indian EXIM compliance."
        />
      </Head>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-16 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div className="lg:col-span-6 space-y-5">
          <p className="text-[12px] font-semibold uppercase tracking-wider text-[var(--color-accent)]">
            A product by Spaceon
          </p>
          <h1 className="text-[34px] sm:text-[42px] leading-[1.15] font-bold tracking-tight">
            Global Trade. Simplified.
          </h1>
          <p className="text-[16px] leading-[1.6] text-[var(--color-text-muted)]">
            An integrated export-import workspace covering master data, Incoterms 2020 costing, 41 commercial and shipping document templates, container logistics, batch traceability, operational finance, and configurable Indian EXIM compliance.
          </p>
          <div className="flex flex-wrap gap-3 pt-2">
            <Link
              href="/register"
              className="inline-flex items-center justify-center h-10 px-5 rounded-[6px] text-[14px] font-medium bg-[var(--color-accent)] text-white hover:bg-[var(--color-accent-hover)]"
            >
              Start free trial
            </Link>
            <Link
              href="/contact"
              className="inline-flex items-center justify-center h-10 px-5 rounded-[6px] text-[14px] font-medium border border-[var(--color-border)] bg-[var(--color-surface)] hover:bg-[var(--color-bg)]"
            >
              Request a demo
            </Link>
          </div>
        </div>
        <div className="lg:col-span-6">
          <div className="border border-[var(--color-border)] rounded-[8px] overflow-hidden bg-[var(--color-surface)]">
            <img
              src="/screenshots/phase4-reporting-center.png"
              alt="ApnaExim Executive Reporting Center showing live order, receivable, and compliance summaries"
              className="w-full h-auto block"
              loading="eager"
            />
          </div>
        </div>
      </section>

      <section className="border-t border-[var(--color-border)] bg-[var(--color-surface)]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-14 space-y-8">
          <div className="max-w-2xl space-y-2">
            <h2 className="text-[24px] font-semibold">End-to-end export and import workflow</h2>
            <p className="text-[14px] text-[var(--color-text-muted)]">
              Built for exporters, importers, merchant exporters, manufacturers, spice and agricultural traders, and EXIM documentation teams.
            </p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 text-[13px]">
            {[
              { title: 'Commercial & 41 PDF Templates', desc: 'Inquiry to Costing, Quotation, Proforma Invoice, Sales Contract, Export Order, Commercial Invoice, Packing List, and immutable Chromium PDFs.' },
              { title: 'Shipments, Containers & Procurement', desc: 'ISO 6346 container validation, VGM worksheets, partial shipments, purchase orders, import duties, and BigDecimal landed cost allocation.' },
              { title: 'Warehouse, Batches & Quality COA', desc: 'Immutable stock ledger, FEFO/FIFO picking, supplier-to-export batch traceability, configurable spice quality specs, and quarantine holds.' },
              { title: 'Operational Finance & Realization', desc: 'AR/AP with maker-checker approvals, 3-way PO/GRN/invoice match, FX snapshots, bank reconciliation, LC tracking, and e-BRC/IDPMS records.' },
              { title: 'Indian EXIM Compliance', desc: 'IEC, GSTIN, LUT, CRES, APEDA registrations, effective-dated regulatory rule versioning with official source URLs, and compliance calendar.' },
              { title: 'Portals, Tally XML & Security', desc: 'Isolated Buyer/Supplier/Forwarder portals, Tally XML voucher export, scoped API v1, PostgreSQL FORCE RLS, and mandatory admin MFA.' },
            ].map((item) => (
              <div key={item.title} className="border border-[var(--color-border)] bg-[var(--color-bg)] rounded-[8px] p-5 space-y-2">
                <h3 className="text-[15px] font-semibold">{item.title}</h3>
                <p className="text-[var(--color-text-muted)] leading-[1.55]">{item.desc}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-14 space-y-6">
        <h2 className="text-[24px] font-semibold">Inside the application</h2>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          <figure className="border border-[var(--color-border)] rounded-[8px] overflow-hidden bg-[var(--color-surface)]">
            <img src="/screenshots/phase4-finance.png" alt="Operational Finance AR and AP ledger interface" className="w-full h-auto block" loading="lazy" />
            <figcaption className="px-4 py-2.5 text-[12px] text-[var(--color-text-muted)] border-t border-[var(--color-border)]">
              Operational Finance: multi-currency AR/AP, maker-checker payment posting, and 3-way matching.
            </figcaption>
          </figure>
          <figure className="border border-[var(--color-border)] rounded-[8px] overflow-hidden bg-[var(--color-surface)]">
            <img src="/screenshots/phase4-compliance.png" alt="Indian EXIM Compliance registrations and effective-dated rules" className="w-full h-auto block" loading="lazy" />
            <figcaption className="px-4 py-2.5 text-[12px] text-[var(--color-text-muted)] border-t border-[var(--color-border)]">
              Indian EXIM Compliance: IEC/GSTIN/LUT/CRES tracking and effective-dated regulatory rules.
            </figcaption>
          </figure>
        </div>
      </section>

      {plans.length > 0 && (
        <section className="border-t border-[var(--color-border)] bg-[var(--color-surface)]">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 py-14 space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="text-[24px] font-semibold">Configurable subscription plans</h2>
              <Link href="/pricing" className="text-[13px] font-medium text-[var(--color-accent)] hover:underline">
                View full plan comparison
              </Link>
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {plans.map((p) => (
                <div key={p.code} className="border border-[var(--color-border)] bg-[var(--color-bg)] rounded-[8px] p-4 space-y-2">
                  <div className="font-semibold text-[15px]">{p.name}</div>
                  <div className="text-[18px] font-semibold tabular-nums">
                    {p.monthly_price ? `${p.currency_code} ${p.monthly_price}/mo` : 'Configurable / Contact Sales'}
                  </div>
                  <div className="text-[12px] text-[var(--color-text-muted)]">{p.trial_days}-day trial available</div>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}
    </PublicLayout>
  );
}
