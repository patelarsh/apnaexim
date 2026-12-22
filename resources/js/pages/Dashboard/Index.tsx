import { Head, Link } from '@inertiajs/react';
import {
  ArrowRight,
  Calculator,
  CheckCircle2,
  Clock,
  CreditCard,
  FileText,
  Package,
  Plus,
  ShieldAlert,
  Ship,
  Users,
} from 'lucide-react';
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

function invoiceTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (['finalized', 'paid', 'issued'].includes(status)) return 'success';
  if (['cancelled', 'void'].includes(status)) return 'error';
  if (['partially_paid', 'pending_approval'].includes(status)) return 'warning';
  return 'neutral';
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
  const pipelineStages = [
    {
      step: '01',
      label: 'Quotations',
      count: stats.open_quotations ?? 0,
      hint: 'Active buyer quotes',
      href: '/commercial?tab=quotations',
    },
    {
      step: '02',
      label: 'Proforma',
      count: stats.open_proformas ?? 0,
      hint: 'Awaiting buyer PO',
      href: '/commercial?tab=proforma_invoices',
    },
    {
      step: '03',
      label: 'Export Orders',
      count: stats.open_orders ?? 0,
      hint: 'Confirmed orders',
      href: '/commercial?tab=export_orders',
    },
    {
      step: '04',
      label: 'Shipments',
      count: stats.active_shipments ?? 0,
      hint: 'In transit / packing',
      href: '/shipments',
    },
    {
      step: '05',
      label: 'Collections',
      count: stats.pending_payments ?? 0,
      hint: 'Pending realization',
      href: '/finance',
    },
  ];

  const quickActions = [
    { label: 'Create Invoice', href: '/documents/create?type=commercial_invoice', icon: FileText, primary: true, shortcut: 'Alt+I' },
    { label: 'Create Quotation', href: '/documents/create?type=quotation', icon: Plus, primary: false },
    { label: 'Prepare Shipping Docs', href: '/documents/shipment-pack', icon: Package, primary: false },
    { label: 'New Shipment', href: '/shipments', icon: Ship, primary: false },
    { label: 'Record Payment', href: '/finance', icon: CreditCard, primary: false },
    { label: 'Add Partner', href: '/partners', icon: Users, primary: false },
  ];

  const attentionCount = (stats.pending_approvals ?? 0) + (stats.upcoming_deadlines ?? 0);

  return (
    <AppShell title="Home" breadcrumbs={[{ label: 'Home' }]}>
      <Head title="Home — ApnaExim" />

      {/* Action-First Header Strip */}
      <section
        aria-label="Quick actions"
        className="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
      >
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 className="text-[15px] font-semibold tracking-tight text-[var(--color-text)]">
              Start a trade action
            </h2>
            <p className="text-[12.5px] text-[var(--color-text-muted)]">
              Create documents directly in one screen or jump straight to your next shipment step.
            </p>
          </div>
          <span className="hidden sm:inline-flex items-center gap-1.5 text-[11.5px] text-[var(--color-text-muted)]">
            <span>Shortcuts:</span>
            <kbd className="font-mono px-1.5 py-0.5 border border-[var(--color-border)] rounded bg-[var(--color-bg)]">Ctrl+K</kbd>
            <span>search</span>
            <kbd className="font-mono px-1.5 py-0.5 border border-[var(--color-border)] rounded bg-[var(--color-bg)]">?</kbd>
            <span>help</span>
          </span>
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
                    ? 'inline-flex items-center justify-center gap-2 min-h-[36px] px-3.5 rounded-lg bg-[var(--color-accent)] text-[var(--color-accent-fg)] text-[13px] font-medium shadow-xs hover:bg-[var(--color-accent-hover)] transition-colors'
                    : 'inline-flex items-center justify-center gap-2 min-h-[36px] px-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] text-[var(--color-text)] text-[13px] font-medium hover:bg-[var(--color-surface-subtle)] transition-colors'
                }
              >
                <Icon className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <span>{act.label}</span>
                {act.shortcut ? (
                  <kbd className="hidden md:inline font-mono text-[10px] opacity-80 px-1 py-0.2 rounded bg-black/15">
                    {act.shortcut}
                  </kbd>
                ) : null}
              </Link>
            );
          })}
        </div>
      </section>

      {/* 5-Stage Guided Export Pipeline */}
      <section aria-label="Export trade pipeline" className="space-y-2">
        <div className="flex items-center justify-between">
          <h2 className="text-[12px] font-semibold uppercase tracking-[0.06em] text-[var(--color-text-muted)]">
            Export Trade Pipeline
          </h2>
          <Link href="/commercial/workspace" className="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--color-accent)] hover:underline">
            <span>Open connected workspace</span>
            <ArrowRight className="h-3 w-3" />
          </Link>
        </div>

        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          {pipelineStages.map((stage) => (
            <Link
              key={stage.label}
              href={stage.href}
              className="group rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 shadow-[var(--shadow-card)] hover:border-[var(--color-accent)] transition-colors flex flex-col justify-between gap-2"
            >
              <div className="flex items-center justify-between">
                <span className="font-mono text-[11px] font-medium text-[var(--color-text-muted)]">
                  {stage.step}
                </span>
                <ArrowRight className="h-3.5 w-3.5 text-[var(--color-text-muted)] opacity-0 group-hover:opacity-100 group-hover:text-[var(--color-accent)] transition-opacity" />
              </div>
              <div>
                <p className="text-[24px] leading-7 font-semibold font-mono tabular-nums text-[var(--color-text)]">
                  {stage.count}
                </p>
                <p className="text-[13px] font-medium text-[var(--color-text)] mt-0.5">{stage.label}</p>
                <p className="text-[11.5px] text-[var(--color-text-muted)]">{stage.hint}</p>
              </div>
            </Link>
          ))}
        </div>
      </section>

      {/* Main 2-Column Workspace */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <section className="lg:col-span-2 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)] overflow-hidden">
          <div className="px-4 py-3 border-b border-[var(--color-border)] flex items-center justify-between">
            <div>
              <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Recent commercial invoices</h2>
              <p className="text-[12px] text-[var(--color-text-muted)]">Latest billing documents and PDF status</p>
            </div>
            <Link
              href="/documents/create?type=commercial_invoice"
              className="inline-flex items-center gap-1 text-[12.5px] font-medium text-[var(--color-accent)] hover:underline"
            >
              <Plus className="h-3.5 w-3.5" />
              <span>New invoice</span>
            </Link>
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
                {recent_invoices.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No invoices yet.{' '}
                      <Link href="/documents/create?type=commercial_invoice" className="text-[var(--color-accent)] font-medium hover:underline">
                        Create your first invoice →
                      </Link>
                    </td>
                  </tr>
                ) : (
                  recent_invoices.map((inv) => (
                    <tr key={inv.id} className="hover:bg-[var(--color-surface-subtle)] transition-colors">
                      <td className="py-2.5 px-4 font-mono font-medium">
                        <Link href={`/commercial/commercial_invoices/${inv.id}`} className="text-[var(--color-accent)] hover:underline">
                          {inv.invoice_number}
                        </Link>
                      </td>
                      <td className="py-2.5 px-4 text-right font-mono tabular-nums text-[var(--color-text)]">
                        {inv.currency_code} {inv.total_amount}
                      </td>
                      <td className="py-2.5 px-4">
                        <StatusTag tone={invoiceTone(inv.status)} label={inv.status.replace(/_/g, ' ')} />
                      </td>
                      <td className="py-2.5 px-4 text-right space-x-3">
                        <Link
                          href={`/commercial/commercial_invoices/${inv.id}`}
                          className="text-[12px] font-medium text-[var(--color-text-muted)] hover:text-[var(--color-text)]"
                        >
                          Open
                        </Link>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </section>

        {/* Right Column: Action Queue & Tools */}
        <aside className="space-y-4">
          <section className="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Needs attention</h2>
              <StatusTag tone={attentionCount > 0 ? 'warning' : 'success'} label={attentionCount > 0 ? `${attentionCount} open` : 'All clear'} />
            </div>

            <div className="space-y-2 text-[13px]">
              <Link
                href="/compliance"
                className="flex items-center justify-between rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] px-3 py-2.5 hover:border-[var(--color-accent)] transition-colors"
              >
                <span className="flex items-center gap-2 text-[var(--color-text)]">
                  <Clock className="h-4 w-4 text-[var(--color-warning)]" />
                  <span>Compliance deadlines</span>
                </span>
                <span className="font-mono font-semibold tabular-nums">{stats.upcoming_deadlines ?? 0}</span>
              </Link>

              <Link
                href="/finance"
                className="flex items-center justify-between rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] px-3 py-2.5 hover:border-[var(--color-accent)] transition-colors"
              >
                <span className="flex items-center gap-2 text-[var(--color-text)]">
                  <ShieldAlert className="h-4 w-4 text-[var(--color-accent)]" />
                  <span>Pending approvals</span>
                </span>
                <span className="font-mono font-semibold tabular-nums">{stats.pending_approvals ?? 0}</span>
              </Link>
            </div>
          </section>

          <section className="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3">
            <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Calculators & Setup</h2>
            <div className="grid grid-cols-1 gap-1.5 text-[13px]">
              <Link
                href="/costing"
                className="flex items-center justify-between rounded-md px-2.5 py-2 hover:bg-[var(--color-surface-subtle)] transition-colors"
              >
                <span className="flex items-center gap-2">
                  <Calculator className="h-4 w-4 text-[var(--color-text-muted)]" />
                  <span>Export Costing Engine</span>
                </span>
                <ArrowRight className="h-3.5 w-3.5 text-[var(--color-text-muted)]" />
              </Link>
              <Link
                href="/calculators/container"
                className="flex items-center justify-between rounded-md px-2.5 py-2 hover:bg-[var(--color-surface-subtle)] transition-colors"
              >
                <span className="flex items-center gap-2">
                  <Package className="h-4 w-4 text-[var(--color-text-muted)]" />
                  <span>Container & CBM Calculator</span>
                </span>
                <ArrowRight className="h-3.5 w-3.5 text-[var(--color-text-muted)]" />
              </Link>
              <Link
                href="/settings/document-branding"
                className="flex items-center justify-between rounded-md px-2.5 py-2 hover:bg-[var(--color-surface-subtle)] transition-colors"
              >
                <span className="flex items-center gap-2">
                  <CheckCircle2 className="h-4 w-4 text-[var(--color-text-muted)]" />
                  <span>PDF Company Branding</span>
                </span>
                <ArrowRight className="h-3.5 w-3.5 text-[var(--color-text-muted)]" />
              </Link>
            </div>

            {recent_audit[0] ? (
              <div className="pt-2 border-t border-[var(--color-border)] flex items-center justify-between text-[12px] text-[var(--color-text-muted)]">
                <span>Last activity: {formatTimestamp(recent_audit[0].occurred_at)}</span>
                <Link href="/settings/audit-logs" className="text-[var(--color-accent)] hover:underline">
                  Audit logs
                </Link>
              </div>
            ) : null}
          </section>
        </aside>
      </div>
    </AppShell>
  );
}
