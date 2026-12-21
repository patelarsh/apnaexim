import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AppShell } from '@/layouts/AppShell';
import { formatTimestamp } from '@/lib/utils';

interface AuditRow {
  id: string;
  action: string;
  resource_type: string;
  resource_id: string | null;
  ip_address: string | null;
  occurred_at: string;
}

export default function SettingsAuditLogs({ logs }: { logs: AuditRow[] }) {
  return (
    <AppShell
      title="Audit logs"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Audit Logs' }]}
    >
      <Head title="Audit Logs" />
      {logs.length === 0 ? (
        <EmptyState
          title="No audit events recorded yet"
          description="Every login, permission change, onboarding update, branch change, and support access action is recorded here with sensitive fields redacted."
        />
      ) : (
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Resource</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">IP</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Recorded at</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {logs.map((row) => (
                <tr key={row.id}>
                  <td className="py-2.5 px-4 font-medium">{row.action}</td>
                  <td className="py-2.5 px-4 text-[var(--color-text-muted)]">{row.resource_type}</td>
                  <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{row.ip_address || '-'}</td>
                  <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                    {formatTimestamp(row.occurred_at)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </AppShell>
  );
}
