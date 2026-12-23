import { Head, Link } from '@inertiajs/react';
import { PublicLayout } from '@/layouts/PublicLayout';

export default function PublicAbout() {
  return (
    <PublicLayout>
      <Head title="About ApnaExim & Spaceon" />
      <section className="max-w-4xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <h1 className="text-[30px] font-bold">About ApnaExim</h1>
        <p className="text-[15px] leading-[1.7] text-[var(--color-text-muted)]">
          <strong>ApnaExim</strong> — <em>Global Trade. Simplified.</em> — is an export-import operations, documentation, logistics, inventory, operational finance, and compliance SaaS platform.
        </p>
        <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 space-y-2">
          <h2 className="text-[17px] font-semibold">A product by Spaceon</h2>
          <p className="text-[14px] text-[var(--color-text-muted)] leading-[1.6]">
            ApnaExim is engineered by Spaceon with a focus on strict multi-tenant PostgreSQL isolation, deterministic BigDecimal financial arithmetic, immutable audit trails, and honest integration boundaries. Corporate registration numbers, office addresses, and official support contact channels are configured prior to commercial launch.
          </p>
        </div>
        <Link href="/contact" className="inline-flex items-center justify-center h-9 px-4 rounded-[6px] text-[13px] font-medium bg-[var(--color-accent)] text-[var(--color-accent-fg)]">
          Contact Spaceon / ApnaExim
        </Link>
      </section>
    </PublicLayout>
  );
}
