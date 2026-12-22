import { Head, Link } from '@inertiajs/react';
import { FileText, Plus, Ship, CreditCard, Users, Package } from 'lucide-react';
import { AppShell } from '@/layouts/AppShell';
import { formatTimestamp } from '@/lib/utils';

interface AuditRow {
  id: string;
  action: string;
  resource_type: string;
  occurred_at: string;
}

interface RecentInvoice {
  id: string;
  invoice_number: string;
  currency_code: string;
  total_amount: string;
  status: string;
}

export default function DashboardIndex({
  stats,
  recent_audit,
  recent_invoices = [],
}: {
  stats: {
    branches: number;
    members: number;
    audit_events: number;
    pending_approvals: number;
    open_orders?: number;
    active_shipments?: number;
    pending_payments?: number;
    upcoming_deadlines?: number;
  };
  recent_audit: AuditRow[];
  recent_invoices?: RecentInvoice[];
}) {
  const quickActions = [
    { label: 'Create Invoice', href: '/documents/create?type=commercial_invoice', icon: FileText, primary: true },
    { label: 'Create Quotation', href: '/documents/create?type=quotation', icon: Plus, primary: false },
    { label: 'Create Packing List', href: '/documents/create?type=packing_list', icon: Package, primary: false },
    { label: 'Prepare Shipping Docs', href: '/documents/shipment-pack', icon: Package, primary: false },
    { label: 'Create Shipment', href: '/shipments', icon: Ship, primary: false },
    { label: 'Record Payment', href: '/finance', icon: CreditCard, primary: false },
    { label: 'Add Customer', href: '/partners', icon: Users, primary: false },
  ];

  const kpis = [
    { label: 'Open export orders', value: stats.open_orders ?? 0, href: '/commercial' },
    { label: 'Active shipments', value: stats.active_shipments ?? 0, href: '/shipments' },
    { label: 'Pending payments', value: stats.pending_payments ?? 0, href: '/finance' },
    { label: 'Upcoming deadlines', value: stats.upcoming_deadlines ?? 0, href: '/compliance' },
  ];

  return (
    <AppShell title="Home" breadcrumbs={[{ label: 'Home' }]}>
      <Head title="Home — ApnaExim" />

      {/* Quick Action Bar */}
      <section aria-label="Quick actions" className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[4px] p-3.5 space-y-2.5">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="text-[11px] font-semibold uppercase tracking-[0.05em] text-[var(--color-text-muted)]">Quick Actions</h2>
          <span className="text-[11px] text-[var(--color-text-muted)]">Press <kbd className="font-mono px-1 py-0.5 border border-[var(--color-border)] rounded bg-[var(--color-bg)]">?</kbd> for keyboard shortcuts</span>
        </div>
        <div className="flex flex-wrap gap-2">
          {quickActions.map((act) => {
            const Icon = act.icon;
            return (
              <Link
                key={act.label}
                href={act.href}
                className={
                  act.primary
                    ? 'inline-flex items-center justify-center gap-1.5 min-h-[32px] px-3 rounded-[6px] bg-[var(--color-accent)] text-[var(--color-accent-fg)] text-[13px] font-medium shadow-xs hover:bg-[var(--color-accent-hover)] transition-colors'
                    : 'inline-flex items-center justify-center gap-1.5 min-h-[32px] px-3 rounded-[6px] border border-[var(--color-border-control)] bg-[var(--color-surface)] text-[var(--color-text)] text-[13px] font-medium shadow-xs hover:bg-[var(--color-surface-subtle)] transition-colors'
                }
              >
                <Icon className="h-3.5 w-3.5" aria-hidden="true" />
                <span>{act.label}</span>
              </Link>
            );
          })}
        </div>
      </section>

      {/* Live Business Summary */}
      <section aria-label="Business summary" className="grid grid-cols-2 lg:grid-cols-4 gap-px border border-[var(--color-border)] bg-[var(--color-border)] rounded-[4px] overflow-hidden">
        {kpis.map((item) => (
          <Link key={item.label} href={item.href} className="px-4 py-3 space-y-0.5 bg-[var(--color-surface)] hover:bg-[var(--color-surface-subtle)] transition-colors">
            <p className="text-[11px] font-medium uppercase tracking-[0.04em] text-[var(--color-text-muted)]">{item.label}</p>
            <p className="text-[22px] leading-[28px] font-semibold font-mono tabular-nums text-[var(--color-text)]">
              {item.value}
            </p>
          </Link>
        ))}
      </section>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[4px] overflow-hidden">
          <div className="px-4 py-3 border-b border-[var(--color-border)] flex items-center justify-between">
            <h2 className="text-[14px] font-semibold">Recent invoices</h2>
            <Link href="/documents/create?type=commercial_invoice" className="text-[12px] text-[var(--color-accent)] hover:underline">
              + New invoice
            </Link>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2 px-3 font-medium">Number</th>
                <th className="py-2 px-3 font-medium">Amount</th>
                <th className="py-2 px-3 font-medium">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {recent_invoices.length === 0 ? (
                <tr>
                  <td colSpan={3} className="py-6 px-3 text-center text-[var(--color-text-muted)]">
                    No invoices yet.{' '}
                    <Link href="/documents/create?type=commercial_invoice" className="text-[var(--color-accent)] hover:underline">
                      Create your first invoice
                    </Link>
                  </td>
                </tr>
              ) : (
                recent_invoices.map((inv) => (
                  <tr key={inv.id} className="hover:bg-[var(--color-surface-subtle)]">
                    <td className="py-2 px-3 font-mono">
                      <Link href={`/commercial/commercial_invoices/${inv.id}`} className="text-[var(--color-accent)] hover:underline">
                        {inv.invoice_number}
                      </Link>
                    </td>
                    <td className="py-2 px-3 tabular-nums">{inv.currency_code} {inv.total_amount}</td>
                    <td className="py-2 px-3 capitalize">{inv.status}</td>
                  </tr>
                ))
              )}
            </tbody>
            </table>
          </div>
        </section>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[4px] overflow-hidden">
          <div className="px-4 py-3 border-b border-[var(--color-border)] flex items-center justify-between">
            <h2 className="text-[14px] font-semibold">Recent activity</h2>
            <Link href="/settings/audit-logs" className="text-[12px] text-[var(--color-accent)] hover:underline">
              View all logs
            </Link>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2 px-3 font-medium">Action</th>
                <th className="py-2 px-3 font-medium">Resource</th>
                <th className="py-2 px-3 font-medium">When</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {recent_audit.length === 0 ? (
                <tr>
                  <td colSpan={3} className="py-6 px-3 text-center text-[var(--color-text-muted)]">
                    No activity recorded yet.
                  </td>
                </tr>
              ) : (
                recent_audit.slice(0, 6).map((row) => (
                  <tr key={row.id}>
                    <td className="py-2 px-3 font-mono text-[12px]">{row.action}</td>
                    <td className="py-2 px-3 text-[var(--color-text-muted)]">{row.resource_type}</td>
                    <td className="py-2 px-3 text-[12px] text-[var(--color-text-muted)] tabular-nums">{formatTimestamp(row.occurred_at)}</td>
                  </tr>
                ))
              )}
            </tbody>
            </table>
          </div>
        </section>
      </div>
    </AppShell>
  );
}
