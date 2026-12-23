import { Head, Link } from '@inertiajs/react';
import {
  Activity,
  ArrowRight,
  ArrowUpRight,
  Building2,
  Calculator,
  CheckCircle2,
  Clock,
  CreditCard,
  FileText,
  Package,
  Plus,
  Search,
  ShieldAlert,
  Ship,
  Users,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { StatusTag } from '@/components/ui/StatusTag';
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

type InvoiceFilter = 'all' | 'final' | 'pending' | 'draft';

function invoiceTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (['finalized', 'paid', 'issued'].includes(status)) return 'success';
  if (['cancelled', 'void'].includes(status)) return 'error';
  if (['partially_paid', 'pending_approval'].includes(status)) return 'warning';
  return 'neutral';
}

function matchesFilter(status: string, filter: InvoiceFilter): boolean {
  if (filter === 'all') return true;
  if (filter === 'final') return ['finalized', 'paid', 'issued'].includes(status);
  if (filter === 'pending') return ['partially_paid', 'pending_approval'].includes(status);
  return ['draft', 'open'].includes(status);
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
    open_quotations?: number;
    open_proformas?: number;
    open_orders?: number;
    active_shipments?: number;
    pending_payments?: number;
    upcoming_deadlines?: number;
  };
  recent_audit: AuditRow[];
  recent_invoices?: RecentInvoice[];
}) {
  const [invoiceQuery, setInvoiceQuery] = useState('');
  const [invoiceFilter, setInvoiceFilter] = useState<InvoiceFilter>('all');
  const [hoveredStage, setHoveredStage] = useState<number | null>(null);

  const pipelineStages = useMemo(
    () => [
      {
        step: '01',
        label: 'Quotations',
        count: stats.open_quotations ?? 0,
        hint: 'Active buyer quotes',
        href: '/commercial?tab=quotations',
        icon: FileText,
      },
      {
        step: '02',
        label: 'Proforma',
        count: stats.open_proformas ?? 0,
        hint: 'Awaiting buyer PO',
        href: '/commercial?tab=proforma_invoices',
        icon: CheckCircle2,
      },
      {
        step: '03',
        label: 'Export Orders',
        count: stats.open_orders ?? 0,
        hint: 'Confirmed orders',
        href: '/commercial?tab=export_orders',
        icon: Package,
      },
      {
        step: '04',
        label: 'Shipments',
        count: stats.active_shipments ?? 0,
        hint: 'In transit / packing',
        href: '/shipments',
        icon: Ship,
      },
      {
        step: '05',
        label: 'Collections',
        count: stats.pending_payments ?? 0,
        hint: 'Pending realization',
        href: '/finance',
        icon: CreditCard,
      },
    ],
    [stats],
  );

  const totalPipeline = pipelineStages.reduce((sum, s) => sum + s.count, 0);
  const attentionCount = (stats.pending_approvals ?? 0) + (stats.upcoming_deadlines ?? 0);

  const quickActions = [
    { label: 'Create Invoice', href: '/documents/create?type=commercial_invoice', icon: FileText, primary: true, shortcut: 'Alt+I' },
    { label: 'New Quote', href: '/documents/create?type=quotation', icon: Plus, primary: false },
    { label: 'Shipping Pack', href: '/documents/shipment-pack', icon: Package, primary: false },
    { label: 'New Shipment', href: '/shipments', icon: Ship, primary: false },
    { label: 'Record Payment', href: '/finance', icon: CreditCard, primary: false },
    { label: 'Add Partner', href: '/partners', icon: Users, primary: false },
  ];

  const filterCounts = useMemo(
    () => ({
      all: recent_invoices.length,
      final: recent_invoices.filter((i) => matchesFilter(i.status, 'final')).length,
      pending: recent_invoices.filter((i) => matchesFilter(i.status, 'pending')).length,
      draft: recent_invoices.filter((i) => matchesFilter(i.status, 'draft')).length,
    }),
    [recent_invoices],
  );

  const filteredInvoices = useMemo(() => {
    const q = invoiceQuery.trim().toLowerCase();
    return recent_invoices.filter((inv) => {
      if (!matchesFilter(inv.status, invoiceFilter)) return false;
      if (!q) return true;
      return (
        inv.invoice_number.toLowerCase().includes(q) ||
        inv.currency_code.toLowerCase().includes(q) ||
        inv.status.toLowerCase().includes(q)
      );
    });
  }, [recent_invoices, invoiceFilter, invoiceQuery]);

  const filterOptions: { id: InvoiceFilter; label: string }[] = [
    { id: 'all', label: 'All' },
    { id: 'final', label: 'Paid / Final' },
    { id: 'pending', label: 'Pending' },
    { id: 'draft', label: 'Draft' },
  ];

  return (
    <AppShell title="Home" breadcrumbs={[{ label: 'Home' }]}>
      <Head title="Home — ApnaExim" />

      {/* Brand Navy Executive Command Hero */}
      <section
        aria-label="Quick actions and workspace overview"
        className="rounded-xl bg-[#011D44] text-white p-4 sm:p-5 shadow-md space-y-4 border border-white/10"
      >
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="space-y-1">
            <div className="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#FF8A33]">
              <span className="h-1.5 w-1.5 rounded-full bg-[#FF6A00]" aria-hidden="true" />
              <span>Trade Command Center</span>
            </div>
            <h2 className="text-[20px] sm:text-[22px] font-semibold tracking-tight text-white">
              {totalPipeline > 0
                ? `${totalPipeline} active record${totalPipeline === 1 ? '' : 's'} moving across your pipeline`
                : 'Ready to launch your next export shipment'}
            </h2>
            <p className="text-[13px] text-slate-300 max-w-2xl">
              Create white-label invoices directly, track shipments in one place, or jump anywhere with{' '}
              <kbd className="font-mono text-[11px] px-1.5 py-0.5 rounded bg-white/10 text-white">Ctrl+K</kbd>.
            </p>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 shrink-0">
            {[
              { label: 'Branches', value: stats.branches, icon: Building2 },
              { label: 'Team', value: stats.members, icon: Users },
              { label: 'Audit Logs', value: stats.audit_events, icon: Activity },
              { label: 'Attention', value: attentionCount, icon: ShieldAlert },
            ].map((kpi) => {
              const Icon = kpi.icon;
              return (
                <div
                  key={kpi.label}
                  className="rounded-lg bg-white/6 border border-white/10 px-3 py-2.5 min-w-[92px]"
                >
                  <div className="flex items-center justify-between text-[11px] text-slate-300">
                    <span>{kpi.label}</span>
                    <Icon className="h-3.5 w-3.5 text-[#FF8A33]" aria-hidden="true" />
                  </div>
                  <p className="mt-1 text-[18px] leading-6 font-semibold font-mono tabular-nums text-white">
                    {kpi.value}
                  </p>
                </div>
              );
            })}
          </div>
        </div>

        <div className="flex flex-wrap gap-2 pt-1 border-t border-white/10">
          {quickActions.map((act) => {
            const Icon = act.icon;
            return (
              <Link
                key={act.label}
                href={act.href}
                className={
                  act.primary
                    ? 'inline-flex items-center justify-center gap-2 min-h-[42px] md:min-h-[38px] px-4 rounded-lg bg-[#FF6A00] text-[#011D44] text-[13px] font-semibold hover:bg-[#FF8229] transition-colors'
                    : 'inline-flex items-center justify-center gap-2 min-h-[42px] md:min-h-[38px] px-3.5 rounded-lg bg-white/8 border border-white/15 text-white text-[13px] font-medium hover:bg-white/15 transition-colors'
                }
              >
                <Icon className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <span>{act.label}</span>
                {act.shortcut ? (
                  <kbd className="hidden md:inline font-mono text-[10px] px-1.5 py-0.5 rounded bg-black/15">
                    {act.shortcut}
                  </kbd>
                ) : null}
              </Link>
            );
          })}
        </div>
      </section>

      {/* Interactive 5-Stage Guided Export Pipeline */}
      <section aria-label="Export trade pipeline" className="space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 className="text-[12px] font-semibold uppercase tracking-[0.06em] text-[var(--color-text-muted)]">
              Export Trade Pipeline
            </h2>
          </div>
          <Link
            href="/commercial"
            className="inline-flex items-center gap-1 text-[12.5px] font-medium text-[var(--color-accent)] hover:underline"
          >
            <span>Open connected workspace</span>
            <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
          </Link>
        </div>

        {/* Proportional Flow Bar */}
        <div
          aria-hidden="true"
          className="hidden sm:flex h-2 w-full rounded-full overflow-hidden bg-[var(--color-surface-subtle)] border border-[var(--color-border)] gap-0.5 p-0.5"
        >
          {pipelineStages.map((stage, idx) => {
            const share = totalPipeline > 0 ? Math.max(8, (stage.count / totalPipeline) * 100) : 20;
            const active = hoveredStage === idx;
            return (
              <div
                key={stage.step}
                style={{ width: `${share}%` }}
                className={`h-full rounded-full transition-all duration-200 ${
                  stage.count > 0 || active
                    ? active
                      ? 'bg-[#FF6A00]'
                      : 'bg-[#011D44] dark:bg-[#FF6A00]/80'
                    : 'bg-[var(--color-border)]'
                }`}
              />
            );
          })}
        </div>

        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          {pipelineStages.map((stage, idx) => {
            const Icon = stage.icon;
            const pct = totalPipeline > 0 ? Math.round((stage.count / totalPipeline) * 100) : 0;
            return (
              <Link
                key={stage.label}
                href={stage.href}
                onMouseEnter={() => setHoveredStage(idx)}
                onMouseLeave={() => setHoveredStage(null)}
                onFocus={() => setHoveredStage(idx)}
                onBlur={() => setHoveredStage(null)}
                className="group relative rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 shadow-[var(--shadow-card)] hover:border-[var(--color-accent)] hover:-translate-y-0.5 transition-all flex flex-col justify-between gap-3"
              >
                <div className="flex items-center justify-between">
                  <span className="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[var(--color-surface-subtle)] text-[var(--color-text)] group-hover:bg-[#FF6A00] group-hover:text-[#011D44] transition-colors">
                    <Icon className="h-3.5 w-3.5" aria-hidden="true" />
                  </span>
                  <span className="inline-flex items-center gap-1 font-mono text-[11px] font-medium text-[var(--color-text-muted)]">
                    <span>{stage.step}</span>
                    <ArrowUpRight className="h-3 w-3 opacity-0 group-hover:opacity-100 text-[var(--color-accent)] transition-opacity" aria-hidden="true" />
                  </span>
                </div>
                <div>
                  <div className="flex items-baseline justify-between gap-2">
                    <p className="text-[26px] leading-8 font-semibold font-mono tabular-nums text-[var(--color-text)]">
                      {stage.count}
                    </p>
                    {totalPipeline > 0 ? (
                      <span className="text-[11px] font-mono text-[var(--color-text-muted)]">
                        {pct}%
                      </span>
                    ) : null}
                  </div>
                  <p className="text-[13px] font-semibold text-[var(--color-text)] mt-0.5">{stage.label}</p>
                  <p className="text-[11.5px] text-[var(--color-text-muted)]">{stage.hint}</p>
                </div>
              </Link>
            );
          })}
        </div>
      </section>

      {/* Main 2-Column Workspace */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <section className="lg:col-span-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)] overflow-hidden">
          <div className="p-4 border-b border-[var(--color-border)] space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 className="text-[15px] font-semibold text-[var(--color-text)]">Recent commercial invoices</h2>
                <p className="text-[12px] text-[var(--color-text-muted)]">Filter by status or search invoice number</p>
              </div>
              <Link
                href="/documents/create?type=commercial_invoice"
                className="inline-flex items-center gap-1.5 min-h-[36px] px-3 rounded-lg bg-[var(--color-accent)] text-[var(--color-accent-fg)] text-[12.5px] font-semibold hover:bg-[var(--color-accent-hover)] transition-colors"
              >
                <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                <span>New invoice</span>
              </Link>
            </div>

            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
              <div
                role="tablist"
                aria-label="Filter invoices by status"
                className="inline-flex flex-wrap items-center gap-1 rounded-lg bg-[var(--color-surface-subtle)] p-1"
              >
                {filterOptions.map((opt) => {
                  const active = invoiceFilter === opt.id;
                  return (
                    <button
                      key={opt.id}
                      type="button"
                      role="tab"
                      aria-selected={active}
                      onClick={() => setInvoiceFilter(opt.id)}
                      className={`inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-[12px] font-medium transition-colors ${
                        active
                          ? 'bg-[var(--color-surface)] text-[var(--color-text)] shadow-xs'
                          : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]'
                      }`}
                    >
                      <span>{opt.label}</span>
                      <span className="font-mono text-[10.5px] opacity-75">{filterCounts[opt.id]}</span>
                    </button>
                  );
                })}
              </div>

              <div className="relative w-full sm:w-56">
                <Search className="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[var(--color-text-muted)]" aria-hidden="true" />
                <input
                  type="search"
                  value={invoiceQuery}
                  onChange={(e) => setInvoiceQuery(e.target.value)}
                  placeholder="Search invoice #..."
                  aria-label="Search recent invoices"
                  className="h-9 w-full rounded-lg border border-[var(--color-border-control)] bg-[var(--color-bg)] pl-8 pr-3 text-[12.5px] text-[var(--color-text)] placeholder:text-[var(--color-text-muted)] focus:outline-none focus:border-[var(--color-accent)]"
                />
              </div>
            </div>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)] text-[11.5px] uppercase tracking-[0.04em] text-[var(--color-text-muted)]">
                <tr>
                  <th className="py-2.5 px-4 font-medium">Invoice #</th>
                  <th className="py-2.5 px-4 font-medium text-right">Amount</th>
                  <th className="py-2.5 px-4 font-medium">Status</th>
                  <th className="py-2.5 px-4 font-medium text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {filteredInvoices.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="py-10 px-4 text-center text-[var(--color-text-muted)]">
                      {recent_invoices.length === 0 ? (
                        <>
                          No invoices yet.{' '}
                          <Link href="/documents/create?type=commercial_invoice" className="text-[var(--color-accent)] font-medium hover:underline">
                            Create your first invoice →
                          </Link>
                        </>
                      ) : (
                        <>
                          No invoices match your filter.{' '}
                          <button
                            type="button"
                            onClick={() => {
                              setInvoiceFilter('all');
                              setInvoiceQuery('');
                            }}
                            className="text-[var(--color-accent)] font-medium hover:underline"
                          >
                            Reset filters
                          </button>
                        </>
                      )}
                    </td>
                  </tr>
                ) : (
                  filteredInvoices.map((inv) => (
                    <tr key={inv.id} className="hover:bg-[var(--color-surface-subtle)] transition-colors">
                      <td className="py-3 px-4 font-mono font-medium">
                        <Link href={`/commercial/commercial_invoices/${inv.id}`} className="text-[var(--color-accent)] hover:underline">
                          {inv.invoice_number}
                        </Link>
                      </td>
                      <td className="py-3 px-4 text-right font-mono tabular-nums text-[var(--color-text)]">
                        {inv.currency_code} {inv.total_amount}
                      </td>
                      <td className="py-3 px-4">
                        <StatusTag tone={invoiceTone(inv.status)} label={inv.status.replace(/_/g, ' ')} />
                      </td>
                      <td className="py-3 px-4 text-right">
                        <Link
                          href={`/commercial/commercial_invoices/${inv.id}`}
                          className="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--color-text-muted)] hover:text-[var(--color-accent)]"
                        >
                          <span>Open</span>
                          <ArrowRight className="h-3 w-3" aria-hidden="true" />
                        </Link>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </section>

        {/* Right Column: Attention Queue, Calculators & Activity Feed */}
        <aside className="space-y-4">
          <section className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Needs attention</h2>
              <StatusTag tone={attentionCount > 0 ? 'warning' : 'success'} label={attentionCount > 0 ? `${attentionCount} open` : 'All clear'} />
            </div>

            <div className="space-y-2 text-[13px]">
              <Link
                href="/compliance"
                className="flex items-center justify-between rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 py-2.5 hover:border-[var(--color-accent)] transition-colors"
              >
                <span className="flex items-center gap-2 text-[var(--color-text)]">
                  <Clock className="h-4 w-4 text-[var(--color-warning)]" aria-hidden="true" />
                  <span>Compliance deadlines</span>
                </span>
                <span className="font-mono font-semibold tabular-nums">{stats.upcoming_deadlines ?? 0}</span>
              </Link>

              <Link
                href="/finance"
                className="flex items-center justify-between rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 py-2.5 hover:border-[var(--color-accent)] transition-colors"
              >
                <span className="flex items-center gap-2 text-[var(--color-text)]">
                  <ShieldAlert className="h-4 w-4 text-[var(--color-accent)]" aria-hidden="true" />
                  <span>Pending approvals</span>
                </span>
                <span className="font-mono font-semibold tabular-nums">{stats.pending_approvals ?? 0}</span>
              </Link>
            </div>
          </section>

          <section className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3">
            <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Calculators &amp; Setup</h2>
            <div className="grid grid-cols-1 gap-1.5 text-[13px]">
              <Link
                href="/costing"
                className="flex items-center justify-between rounded-lg px-2.5 py-2 hover:bg-[var(--color-surface-subtle)] transition-colors"
              >
                <span className="flex items-center gap-2">
                  <Calculator className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
                  <span>Export Costing Engine</span>
                </span>
                <ArrowRight className="h-3.5 w-3.5 text-[var(--color-text-muted)]" aria-hidden="true" />
              </Link>
              <Link
                href="/calculators/container"
                className="flex items-center justify-between rounded-lg px-2.5 py-2 hover:bg-[var(--color-surface-subtle)] transition-colors"
              >
                <span className="flex items-center gap-2">
                  <Package className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
                  <span>Container &amp; CBM Calculator</span>
                </span>
                <ArrowRight className="h-3.5 w-3.5 text-[var(--color-text-muted)]" aria-hidden="true" />
              </Link>
              <Link
                href="/settings/document-branding"
                className="flex items-center justify-between rounded-lg px-2.5 py-2 hover:bg-[var(--color-surface-subtle)] transition-colors"
              >
                <span className="flex items-center gap-2">
                  <CheckCircle2 className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
                  <span>PDF Company Branding</span>
                </span>
                <ArrowRight className="h-3.5 w-3.5 text-[var(--color-text-muted)]" aria-hidden="true" />
              </Link>
            </div>
          </section>

          <section className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Recent activity</h2>
              <Link href="/settings/audit-logs" className="text-[12px] font-medium text-[var(--color-accent)] hover:underline">
                View all
              </Link>
            </div>

            {recent_audit.length === 0 ? (
              <p className="text-[12.5px] text-[var(--color-text-muted)]">No activity recorded yet.</p>
            ) : (
              <ul className="space-y-2.5 text-[12.5px]">
                {recent_audit.slice(0, 5).map((row) => (
                  <li key={row.id} className="flex items-start justify-between gap-2 pb-2 border-b last:border-b-0 last:pb-0 border-[var(--color-border)]">
                    <div className="min-w-0">
                      <p className="font-medium text-[var(--color-text)] truncate">{row.action.replace(/[._]/g, ' ')}</p>
                      <p className="text-[11px] text-[var(--color-text-muted)] truncate">{row.resource_type}</p>
                    </div>
                    <span className="shrink-0 font-mono text-[10.5px] text-[var(--color-text-muted)]">
                      {formatTimestamp(row.occurred_at)}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </section>
        </aside>
      </div>
    </AppShell>
  );
}
