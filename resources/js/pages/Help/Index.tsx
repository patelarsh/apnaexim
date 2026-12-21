import { Head } from '@inertiajs/react';
import { AppShell } from '@/layouts/AppShell';

export default function HelpIndex({
  articles = [],
}: {
  articles?: Array<{ category: string; title: string; summary: string }>;
}) {
  return (
    <AppShell title="ApnaExim Help Center" breadcrumbs={[{ label: 'Help Center' }]}>
      <Head title="Help Center" />
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        {articles.map((a) => (
          <article key={a.title} className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-1.5">
            <div className="text-[11px] font-semibold uppercase tracking-wide text-[var(--color-accent)]">{a.category}</div>
            <h2 className="text-[14px] font-semibold">{a.title}</h2>
            <p className="text-[13px] text-[var(--color-text-muted)]">{a.summary}</p>
          </article>
        ))}
      </div>
    </AppShell>
  );
}
