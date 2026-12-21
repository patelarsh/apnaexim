import { Head } from '@inertiajs/react';
import { AdminShell } from '@/layouts/AdminShell';

export default function AdminOverview({
  totals,
}: {
  totals: {
    tenants: number;
    active_subscriptions: number;
    trial_tenants: number;
    cancelled_subscriptions?: number;
    pending_support_grants: number;
    failed_jobs?: number;
    mrr_inr?: string;
    arr_inr?: string;
    app_version?: string;
  };
}) {
  const items = [
    { label: 'Total organizations', value: totals.tenants },
    { label: 'Active subscriptions', value: totals.active_subscriptions },
    { label: 'Trial workspaces', value: totals.trial_tenants },
    { label: 'Cancelled subscriptions', value: totals.cancelled_subscriptions ?? 0 },
    { label: 'MRR (INR)', value: totals.mrr_inr ?? '0.00' },
    { label: 'ARR (INR)', value: totals.arr_inr ?? '0.00' },
    { label: 'Failed queue jobs', value: totals.failed_jobs ?? 0 },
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
      <p className="mt-3 text-[12px] text-[var(--color-text-muted)]">
        App version: <span className="font-mono">{totals.app_version ?? '1.0.0-local'}</span> — Localhost environment (includes synthetic demonstration tenants if seeded).
      </p>
    </AdminShell>
  );
}
