import { Head, Link } from '@inertiajs/react';
import { PublicLayout } from '@/layouts/PublicLayout';

const LEGAL_DOCS: Record<string, { title: string; body: string }> = {
  'terms-of-service': {
    title: 'Terms of Service (Draft)',
    body: 'This draft Terms of Service outlines tenant access, acceptable commercial use, and platform boundaries for ApnaExim (a product by Spaceon). Final governing law, corporate registration details, and liability caps require owner and qualified legal counsel review before publication.',
  },
  'privacy-policy': {
    title: 'Privacy Policy (Draft)',
    body: 'ApnaExim processes organization, partner, and operational trade records strictly within tenant-isolated PostgreSQL schemas with private MinIO/OCI object storage. Data export and account closure workflows are available in Settings > Billing. Final DPDP/GDPR disclosures require legal review.',
  },
  'cookie-policy': {
    title: 'Cookie Policy (Draft)',
    body: 'ApnaExim uses strictly necessary session, CSRF, and theme-preference cookies/storage. No third-party advertising trackers are loaded.',
  },
  'refund-policy': {
    title: 'Subscription, Cancellation & Refund Policy (Draft)',
    body: 'Subscriptions may be cancelled or reactivated from Settings > Billing. Final commercial refund windows and GST invoicing terms are pending owner approval and legal review.',
  },
  'acceptable-use': {
    title: 'Acceptable Use Policy (Draft)',
    body: 'Users must not attempt cross-tenant access, SSRF probing, automated credential stuffing, or fabrication of statutory trade documents.',
  },
  'data-retention': {
    title: 'Data Processing & Retention Policy (Draft)',
    body: 'Posted financial and stock movement records are immutable for audit integrity. Account closure requests respect statutory retention and legal holds.',
  },
  'ai-disclosure': {
    title: 'AI Usage & Data Processing Disclosure (Draft)',
    body: 'Optional AI assistance is disabled by default, requires explicit organization opt-in and consent, redacts PII/GSTINs, and requires human confirmation for every suggestion or OCR extraction.',
  },
  'regulatory-disclaimer': {
    title: 'Regulatory Information Disclaimer (Draft)',
    body: 'HS codes, Incoterms, GST/LUT entries, compliance checklists, and realization trackers in ApnaExim are operational tools and do not constitute legal, customs, or tax advice. Qualified professional review is required.',
  },
};

export default function PublicLegal({ slug = 'terms-of-service' }: { slug?: string }) {
  const doc = LEGAL_DOCS[slug] ?? LEGAL_DOCS['terms-of-service'];

  return (
    <PublicLayout>
      <Head title={`${doc?.title ?? 'Legal'} — ApnaExim`} />
      <section className="max-w-5xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-4 gap-8">
        <aside className="space-y-1.5 text-[13px]">
          <div className="font-semibold mb-2">Draft Legal Documents</div>
          {Object.entries(LEGAL_DOCS).map(([key, item]) => (
            <Link
              key={key}
              href={`/legal/${key}`}
              className={`block px-2.5 py-1.5 rounded-[6px] ${key === slug ? 'bg-[var(--color-surface)] font-semibold border border-[var(--color-border)]' : 'text-[var(--color-text-muted)] hover:underline'}`}
            >
              {item.title.replace(' (Draft)', '')}
            </Link>
          ))}
        </aside>
        <article className="md:col-span-3 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-6 space-y-4">
          <div className="text-[12px] font-medium px-3 py-1.5 rounded bg-[var(--color-warning-bg)] text-[var(--color-warning)]">
            Draft document — requires owner and qualified legal counsel review before commercial launch.
          </div>
          <h1 className="text-[24px] font-bold">{doc?.title}</h1>
          <p className="text-[14px] leading-[1.7] text-[var(--color-text-muted)]">{doc?.body}</p>
        </article>
      </section>
    </PublicLayout>
  );
}
