import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, Circle } from 'lucide-react';
import { AppShell } from '@/layouts/AppShell';

interface StageItem {
  key: string;
  label: string;
  done: boolean;
  ref?: string | null;
  href: string;
}

interface Props {
  recordType: string;
  recordId: string;
  documentNumber: string;
  partner: { id: string; company_name: string; country_code: string; preferred_currency: string } | null;
  stages: StageItem[];
  nextAction: StageItem;
}

export default function CommercialWorkspace({ documentNumber, partner, stages, nextAction }: Props) {
  const completedCount = stages.filter((s) => s.done).length;

  return (
    <AppShell
      title={`Export Workspace · ${documentNumber}`}
      breadcrumbs={[{ label: 'Sales', href: '/commercial' }, { label: documentNumber }]}
    >
      <Head title={`Workspace ${documentNumber}`} />

      <div className="space-y-5 max-w-5xl">
        <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 flex flex-wrap items-center justify-between gap-4">
          <div>
            <div className="text-[12px] text-[var(--color-text-muted)]">Connected Export Lifecycle</div>
            <h2 className="text-[16px] font-semibold">
              {documentNumber} {partner ? `— ${partner.company_name} (${partner.country_code})` : ''}
            </h2>
            <div className="text-[12px] text-[var(--color-text-muted)] mt-0.5">
              {completedCount} of {stages.length} stages completed
            </div>
          </div>
          <Link
            href={nextAction.href}
            className="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-[6px] bg-[var(--color-accent)] text-[var(--color-accent-fg)] text-[13px] font-medium hover:opacity-95"
          >
            Next: {nextAction.label} <ArrowRight className="h-4 w-4" />
          </Link>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          {stages.map((st, idx) => (
            <Link
              key={st.key}
              href={st.href}
              className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-3.5 flex items-start justify-between gap-3 hover:border-[var(--color-accent)]"
            >
              <div className="flex items-start gap-2.5">
                {st.done ? (
                  <CheckCircle2 className="h-4 w-4 text-[var(--color-success)] mt-0.5 shrink-0" />
                ) : (
                  <Circle className="h-4 w-4 text-[var(--color-text-muted)] mt-0.5 shrink-0" />
                )}
                <div>
                  <div className="text-[11px] text-[var(--color-text-muted)]">Stage {idx + 1}</div>
                  <div className="text-[13px] font-semibold">{st.label}</div>
                  {st.ref && <div className="text-[11px] font-mono text-[var(--color-accent)] mt-0.5">{st.ref}</div>}
                </div>
              </div>
              <span className="text-[11px] text-[var(--color-text-muted)]">{st.done ? 'Open' : 'Start'} →</span>
            </Link>
          ))}
        </div>
      </div>
    </AppShell>
  );
}
