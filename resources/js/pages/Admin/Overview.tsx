import { Head } from '@inertiajs/react';
import { AdminShell } from '@/layouts/AdminShell';

export default function AdminOverview({
  totals,
}: {
  totals: {
    tenants: number;
    active_subscriptions: number;
    trial_tenants: number;
    pending_support_grants: number;
  };
}) {
  const items = [
    { label: 'Total organizations', value: totals.tenants },
    { label: 'Active subscriptions', value: totals.active_subscriptions },
    { label: 'Trial workspaces', value: totals.trial_tenants },
    { label: 'Pending support grants', value: totals.pending_support_grants },
  ];

  return (
    <AdminShell title="Platform overview">
      <Head title="Admin Overview" />
      <section className="grid grid-cols-2 lg:grid-cols-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] divide-y lg:divide-y-0 lg:divide-x divide-[var(--color-border)]">
        {items.map((item) => (
          <div key={item.label} className="p-4 space-y-1">
            <p className="text-[12px] text-[var(--color-text-muted)]">{item.label}</p>
            <p className="text-[22px] leading-[28px] font-semibold tabular-nums">{item.value}</p>
          </div>
        ))}
      </section>
    </AdminShell>
  );
}
