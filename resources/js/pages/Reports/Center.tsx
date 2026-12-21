import { Head, Link, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Input } from '@/components/ui/Field';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface Props {
  view: string;
  filters: { from: string; to: string; currency: string };
  mdSummary: {
    export_order_value: string;
    import_order_count: number;
    sales_invoice_value: string;
    procurement_expenditure: string;
    outstanding_receivables: string;
    outstanding_payables: string;
    projected_cash_flow: string;
    open_compliance_deadlines: number;
  };
  financeSummary: {
    pending_payment_approvals: number;
    unmatched_bank_transactions: number;
    open_export_realizations: number;
    active_lcs: number;
  };
  complianceSummary: {
    total_registrations: number;
    expiring_registrations_30d: number;
    pending_screenings: number;
    open_incentive_claims: number;
  };
  currencyExposure: Array<{ currency_code: string; invoice_count: number; total_amount: string }>;
  countryExport: Array<{ country: string; order_count: number; total_amount: string }>;
}

export default function ReportCenter({
  view,
  filters,
  mdSummary,
  financeSummary,
  complianceSummary,
  currencyExposure,
  countryExport,
}: Props) {
  const [roleTab, setRoleTab] = useState(view || 'md');
  const [from, setFrom] = useState(filters.from || '');
  const [to, setTo] = useState(filters.to || '');
  const [currency, setCurrency] = useState(filters.currency || '');

  const apply = (e: React.FormEvent) => {
    e.preventDefault();
    router.get('/reports/center', { view: roleTab, from, to, currency }, { preserveState: true });
  };

  return (
    <AppShell title="Executive Dashboards & Reporting Center" breadcrumbs={[{ label: 'Reporting Center' }]}>
      <Head title="Reporting Center - ApnaExim" />

      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap gap-1.5" role="tablist">
          {(
            [
              ['md', 'Managing Director'],
              ['finance', 'Finance'],
              ['compliance', 'Compliance'],
            ] as const
          ).map(([k, lbl]) => (
            <button
              key={k}
              type="button"
              role="tab"
              aria-selected={roleTab === k}
              onClick={() => setRoleTab(k)}
              className={cn(
                'px-3 h-9 rounded-[6px] text-[13px] font-medium border transition-colors',
                roleTab === k
                  ? 'bg-[var(--color-primary)] text-white border-[var(--color-primary)]'
                  : 'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)]',
              )}
            >
              {lbl}
            </button>
          ))}
        </div>

        <div className="flex flex-wrap gap-2">
          <a
            href="/reports/center/export?report=ar_outstanding"
            className="inline-flex h-9 items-center gap-1.5 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
          >
            <Download className="h-4 w-4" aria-hidden="true" />
            Export AR CSV
          </a>
          <a
            href="/reports/center/export?report=compliance_status"
            className="inline-flex h-9 items-center gap-1.5 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
          >
            <Download className="h-4 w-4" aria-hidden="true" />
            Export Compliance CSV
          </a>
        </div>
      </div>

      <form onSubmit={apply} className="flex flex-wrap items-end gap-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3">
        <div className="w-40">
          <Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} aria-label="From date" />
        </div>
        <div className="w-40">
          <Input type="date" value={to} onChange={(e) => setTo(e.target.value)} aria-label="To date" />
        </div>
        <div className="w-32">
          <Input value={currency} maxLength={3} onChange={(e) => setCurrency(e.target.value.toUpperCase())} placeholder="Currency" aria-label="Filter currency" />
        </div>
        <Button type="submit" variant="secondary">Apply Filters</Button>
      </form>

      {roleTab === 'md' ? (
        <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
          {[
            ['Export Order Value', mdSummary.export_order_value, '/commercial?tab=export_orders'],
            ['Sales Invoice Value', mdSummary.sales_invoice_value, '/commercial?tab=commercial_invoices'],
            ['Procurement Spend', mdSummary.procurement_expenditure, '/procurement'],
            ['Import Orders', mdSummary.import_order_count, '/procurement?tab=imports'],
            ['Open Receivables', mdSummary.outstanding_receivables, '/finance'],
            ['Open Payables', mdSummary.outstanding_payables, '/finance?tab=payables'],
            ['Projected Cash Flow', mdSummary.projected_cash_flow, '/finance/profitability'],
            ['Compliance Deadlines', mdSummary.open_compliance_deadlines, '/compliance?tab=calendar'],
          ].map(([lbl, val, href]) => (
            <Link key={String(lbl)} href={String(href)} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 hover:bg-[var(--color-surface-subtle)]">
              <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">{lbl}</div>
              <div className="mt-1 text-[18px] font-semibold tabular-nums">{val}</div>
            </Link>
          ))}
        </div>
      ) : null}

      {roleTab === 'finance' ? (
        <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
          {[
            ['Pending Payment Approvals', financeSummary.pending_payment_approvals, '/finance?tab=payments'],
            ['Unmatched Bank Tx', financeSummary.unmatched_bank_transactions, '/finance/banking'],
            ['Open e-BRC Realizations', financeSummary.open_export_realizations, '/finance/profitability?tab=realization'],
            ['Active LCs', financeSummary.active_lcs, '/finance/banking?tab=lc'],
          ].map(([lbl, val, href]) => (
            <Link key={String(lbl)} href={String(href)} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 hover:bg-[var(--color-surface-subtle)]">
              <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">{lbl}</div>
              <div className="mt-1 text-[18px] font-semibold tabular-nums">{val}</div>
            </Link>
          ))}
        </div>
      ) : null}

      {roleTab === 'compliance' ? (
        <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
          {[
            ['Registrations', complianceSummary.total_registrations, '/compliance?tab=registrations'],
            ['Expiring (30d)', complianceSummary.expiring_registrations_30d, '/compliance?tab=registrations'],
            ['Unverified Screenings', complianceSummary.pending_screenings, '/compliance?tab=screening'],
            ['Open Incentive Claims', complianceSummary.open_incentive_claims, '/compliance?tab=incentives'],
          ].map(([lbl, val, href]) => (
            <Link key={String(lbl)} href={String(href)} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 hover:bg-[var(--color-surface-subtle)]">
              <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">{lbl}</div>
              <div className="mt-1 text-[18px] font-semibold tabular-nums">{val}</div>
            </Link>
          ))}
        </div>
      ) : null}

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <div className="px-4 py-3 border-b border-[var(--color-border)] text-[14px] font-semibold">Currency Exposure (Invoices)</div>
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2 px-3 font-medium">Currency</th>
                <th className="py-2 px-3 font-medium text-right">Invoices</th>
                <th className="py-2 px-3 font-medium text-right">Total</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {currencyExposure.map((c) => (
                <tr key={c.currency_code}>
                  <td className="py-2 px-3 font-medium">{c.currency_code}</td>
                  <td className="py-2 px-3 text-right tabular-nums">{c.invoice_count}</td>
                  <td className="py-2 px-3 text-right tabular-nums">{c.total_amount}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <div className="px-4 py-3 border-b border-[var(--color-border)] text-[14px] font-semibold">Country-wise Export Orders</div>
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2 px-3 font-medium">Destination</th>
                <th className="py-2 px-3 font-medium text-right">Orders</th>
                <th className="py-2 px-3 font-medium text-right">Total</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {countryExport.map((c) => (
                <tr key={c.country}>
                  <td className="py-2 px-3 font-medium">{c.country}</td>
                  <td className="py-2 px-3 text-right tabular-nums">{c.order_count}</td>
                  <td className="py-2 px-3 text-right tabular-nums">{c.total_amount}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </AppShell>
  );
}
