import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/States';
import { AppShell } from '@/layouts/AppShell';
import { formatTimestamp } from '@/lib/utils';

interface AuditRow {
  id: string;
  action: string;
  resource_type: string;
  occurred_at: string;
}

export default function DashboardIndex({
  stats,
  recent_audit,
}: {
  stats: {
    branches: number;
    members: number;
    audit_events: number;
    pending_approvals: number;
  };
  recent_audit: AuditRow[];
}) {
  const rows = [
    { label: 'Active branches', value: stats.branches },
    { label: 'Active members', value: stats.members },
    { label: 'Pending approvals', value: stats.pending_approvals },
    { label: 'Recorded audit events', value: stats.audit_events },
  ];

  return (
    <AppShell title="Workspace overview" breadcrumbs={[{ label: 'Dashboard' }]}>
      <Head title="Dashboard" />

      <section aria-label="Workspace summary" className="grid grid-cols-2 lg:grid-cols-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] divide-y lg:divide-y-0 lg:divide-x divide-[var(--color-border)]">
        {rows.map((item) => (
          <div key={item.label} className="p-4 space-y-1">
            <p className="text-[12px] text-[var(--color-text-muted)]">{item.label}</p>
            <p className="text-[22px] leading-[28px] font-semibold tabular-nums text-[var(--color-text)]">
              {item.value}
            </p>
          </div>
        ))}
      </section>

      <section className="space-y-3">
        <div className="flex items-center justify-between">
          <h2 className="text-[15px] font-semibold">Recent audit activity</h2>
          <Link href="/settings/audit-logs" className="text-[13px] text-[var(--color-accent)] hover:underline">
            View all logs
          </Link>
        </div>

        {recent_audit.length === 0 ? (
          <EmptyState
            title="No workspace activity recorded yet"
            description="Complete organization onboarding to record your first configuration and branch entries."
            action={
              <Link href="/onboarding">
                <Button size="sm">Open onboarding</Button>
              </Link>
            }
          />
        ) : (
          <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Resource</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Recorded at</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {recent_audit.map((entry) => (
                  <tr key={entry.id} className="hover:bg-[var(--color-surface-subtle)]">
                    <td className="py-2.5 px-4 font-medium">{entry.action}</td>
                    <td className="py-2.5 px-4 text-[var(--color-text-muted)]">{entry.resource_type}</td>
                    <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                      {formatTimestamp(entry.occurred_at)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </AppShell>
  );
}
