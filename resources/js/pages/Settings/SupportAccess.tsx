import { Head, router } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/States';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { formatTimestamp } from '@/lib/utils';

interface GrantRow {
  id: string;
  reason: string;
  status: string;
  expires_at: string | null;
  created_at: string;
  requested_by_name: string | null;
}

export default function SettingsSupportAccess({ grants }: { grants: GrantRow[] }) {
  return (
    <AppShell
      title="Support access grants"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Support Access' }]}
    >
      <Head title="Support Access" />
      {grants.length === 0 ? (
        <EmptyState
          title="No active support access requests"
          description="Spaceon support staff never receive unrestricted access to your workspace. Any diagnostic request requires your explicit approval, expires automatically within 60 minutes, and is recorded in Audit Logs."
        />
      ) : (
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Requested by</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Reason</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Expires</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {grants.map((g) => (
                <tr key={g.id}>
                  <td className="py-2.5 px-4 font-medium">{g.requested_by_name || 'Platform Support'}</td>
                  <td className="py-2.5 px-4">{g.reason}</td>
                  <td className="py-2.5 px-4">
                    <StatusTag
                      tone={g.status === 'approved' ? 'warning' : g.status === 'requested' ? 'neutral' : 'error'}
                      label={g.status}
                    />
                  </td>
                  <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                    {formatTimestamp(g.expires_at)}
                  </td>
                  <td className="py-2.5 px-4 flex gap-2">
                    {g.status === 'requested' ? (
                      <Button
                        size="sm"
                        onClick={() => router.post(`/settings/support-access/${g.id}/approve`, { duration_minutes: 30 })}
                      >
                        Approve 30m
                      </Button>
                    ) : null}
                    {g.status === 'requested' || g.status === 'approved' ? (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => router.post(`/settings/support-access/${g.id}/revoke`)}
                      >
                        Revoke
                      </Button>
                    ) : null}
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
