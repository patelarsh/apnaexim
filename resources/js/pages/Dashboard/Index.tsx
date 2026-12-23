import { Head, Link } from '@inertiajs/react';
import {
  ArrowRight,
  ArrowUpDown,
  Calculator,
  CheckCircle2,
  Clock,
  Download,
  FileText,
  Info,
  Landmark,
  Package,
  Plus,
  Search,
  ShieldAlert,
  ShieldCheck,
  Ship,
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
type SortField = 'invoice_number' | 'amount' | 'status';
type RangeOption = '7D' | '30D' | '90D' | 'ALL';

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

function parseAmount(raw: string): number {
  const num = Number.parseFloat(String(raw).replace(/[^0-9.-]/g, ''));
  return Number.isFinite(num) ? num : 0;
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
  const [sortField, setSortField] = useState<SortField>('invoice_number');
  const [sortDir, setSortDir] = useState<'asc' | 'desc'>('desc');
  const [range, setRange] = useState<RangeOption>('30D');
  const [hoveredDonut, setHoveredDonut] = useState<string | null>(null);
  const [hoveredBar, setHoveredBar] = useState<number | null>(null);
  const [hoveredPoint, setHoveredPoint] = useState<number | null>(null);

  const pipelineStages = useMemo(
    () => [
      {
        step: '01',
        label: 'Quotations',
        count: stats.open_quotations ?? 0,
        color: '#0F172A',
        href: '/commercial?tab=quotations',
      },
      {
        step: '02',
        label: 'Proforma',
        count: stats.open_proformas ?? 0,
        color: '#2563EB',
        href: '/commercial?tab=proforma_invoices',
      },
      {
        step: '03',
        label: 'Export Orders',
        count: stats.open_orders ?? 0,
        color: '#0D9488',
        href: '/commercial?tab=export_orders',
      },
      {
        step: '04',
        label: 'Shipments',
        count: stats.active_shipments ?? 0,
        color: '#FF6A00',
        href: '/shipments',
      },
      {
        step: '05',
        label: 'Collections',
        count: stats.pending_payments ?? 0,
        color: '#7C3AED',
        href: '/finance',
      },
    ],
    [stats],
  );

  const totalPipeline = pipelineStages.reduce((sum, s) => sum + s.count, 0);
  const attentionCount = (stats.pending_approvals ?? 0) + (stats.upcoming_deadlines ?? 0);

  const primaryCurrency = recent_invoices[0]?.currency_code ?? 'USD';
  const totalInvoiceValue = useMemo(
    () => recent_invoices.reduce((sum, inv) => sum + parseAmount(inv.total_amount), 0),
    [recent_invoices],
  );
  const avgInvoiceValue = recent_invoices.length > 0 ? totalInvoiceValue / recent_invoices.length : 0;

  const statusBuckets = useMemo(() => {
    const finalCount = recent_invoices.filter((i) => matchesFilter(i.status, 'final')).length;
    const pendingCount = recent_invoices.filter((i) => matchesFilter(i.status, 'pending')).length;
    const draftCount = recent_invoices.filter((i) => matchesFilter(i.status, 'draft')).length;
    return [
      { key: 'final', label: 'Paid / Final', count: finalCount, color: '#16A34A' },
      { key: 'pending', label: 'Pending', count: pendingCount, color: '#FF6A00' },
      { key: 'draft', label: 'Draft', count: draftCount, color: '#3B82F6' },
    ];
  }, [recent_invoices]);

  const totalInvoices = recent_invoices.length;

  // Interactive SVG donut geometry
  const donutRadius = 64;
  const donutStroke = 18;
  const circumference = 2 * Math.PI * donutRadius;
  let runningOffset = 0;
  const donutSegments = statusBuckets
    .filter((b) => b.count > 0)
    .map((b) => {
      const ratio = totalInvoices > 0 ? b.count / totalInvoices : 0;
      const dash = ratio * circumference;
      const seg = { ...b, dash, offset: runningOffset, ratio };
      runningOffset += dash;
      return seg;
    });

  // Real invoice value series for area chart (ordered oldest -> newest as displayed)
  const areaSeries = useMemo(() => {
    const rows = [...recent_invoices].reverse();
    return rows.map((inv) => ({
      label: inv.invoice_number,
      value: parseAmount(inv.total_amount),
    }));
  }, [recent_invoices]);

  const areaRawMax = Math.max(0, ...areaSeries.map((p) => p.value));
  const areaMax = areaRawMax > 0 ? Math.ceil(areaRawMax * 1.3) : 100;
  const chartW = 360;
  const chartH = 156;
  const padLeft = 44;
  const padRight = 28;
  const padTop = 14;
  const padBottom = 26;
  const plotW = chartW - padLeft - padRight;
  const plotH = chartH - padTop - padBottom;
  const areaPoints = areaSeries.map((p, i) => {
    const x =
      areaSeries.length === 1
        ? padLeft + plotW / 2
        : padLeft + (i / (areaSeries.length - 1)) * plotW;
    const y = padTop + plotH - (p.value / areaMax) * plotH;
    return { ...p, x, y };
  });

  const linePath =
    areaPoints.length >= 2
      ? areaPoints.map((pt, i) => `${i === 0 ? 'M' : 'L'} ${pt.x.toFixed(1)} ${pt.y.toFixed(1)}`).join(' ')
      : '';
  const areaPath =
    areaPoints.length >= 2
      ? `${linePath} L ${areaPoints[areaPoints.length - 1]!.x.toFixed(1)} ${(padTop + plotH).toFixed(1)} L ${areaPoints[0]!.x.toFixed(1)} ${(padTop + plotH).toFixed(1)} Z`
      : '';

  const pipelineMax = Math.max(4, ...pipelineStages.map((s) => s.count));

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
    const rows = recent_invoices.filter((inv) => {
      if (!matchesFilter(inv.status, invoiceFilter)) return false;
      if (!q) return true;
      return (
        inv.invoice_number.toLowerCase().includes(q) ||
        inv.currency_code.toLowerCase().includes(q) ||
        inv.status.toLowerCase().includes(q)
      );
    });
    return [...rows].sort((a, b) => {
      let cmp = 0;
      if (sortField === 'amount') {
        cmp = parseAmount(a.total_amount) - parseAmount(b.total_amount);
      } else if (sortField === 'status') {
        cmp = a.status.localeCompare(b.status);
      } else {
        cmp = a.invoice_number.localeCompare(b.invoice_number);
      }
      return sortDir === 'asc' ? cmp : -cmp;
    });
  }, [recent_invoices, invoiceFilter, invoiceQuery, sortField, sortDir]);

  const filteredValue = useMemo(
    () => filteredInvoices.reduce((sum, inv) => sum + parseAmount(inv.total_amount), 0),
    [filteredInvoices],
  );

  const toggleSort = (field: SortField) => {
    if (sortField === field) {
      setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'));
    } else {
      setSortField(field);
      setSortDir(field === 'amount' ? 'desc' : 'asc');
    }
  };

  const exportInvoicesCsv = () => {
    const header = ['Invoice #', 'Currency', 'Amount', 'Status'];
    const lines = filteredInvoices.map((inv) =>
      [inv.invoice_number, inv.currency_code, inv.total_amount, inv.status]
        .map((val) => `"${String(val).replace(/"/g, '""')}"`)
        .join(','),
    );
    const csv = [header.join(','), ...lines].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `apnaexim-invoices-${range.toLowerCase()}.csv`;
    link.click();
    URL.revokeObjectURL(url);
  };

  const enterpriseModules = [
    { label: 'Export Costing', desc: 'Margin & FOB/CIF engine', href: '/costing', icon: Calculator },
    { label: 'Container & CBM', desc: 'Load planning & fill %', href: '/calculators/container', icon: Package },
    { label: 'PDF Branding', desc: '41 white-label templates', href: '/settings/document-branding', icon: CheckCircle2 },
    { label: 'Banking, FX & LC', desc: 'Letters of credit & FX', href: '/finance/banking', icon: Landmark },
    { label: 'EXIM Compliance', desc: 'LUT, GST & incentives', href: '/compliance', icon: ShieldCheck },
    { label: 'Audit Logs', desc: 'Full activity trail', href: '/settings/audit-logs', icon: Clock },
  ];

  const kpiCards = [
    {
      label: 'Invoice Value',
      value: `${primaryCurrency} ${totalInvoiceValue.toLocaleString(undefined, { maximumFractionDigits: 2 })}`,
      sub: `${totalInvoices} recent invoice${totalInvoices === 1 ? '' : 's'}`,
      badge: totalInvoices > 0 ? 'Live' : 'No data',
      tone: totalInvoices > 0 ? 'success' : 'neutral',
      info: 'Sum of recent commercial invoices',
    },
    {
      label: 'Active Pipeline',
      value: String(totalPipeline),
      sub: 'Across 5 export stages',
      badge: totalPipeline > 0 ? 'In progress' : 'Ready',
      tone: totalPipeline > 0 ? 'warning' : 'neutral',
      info: 'Open quotations, orders, shipments & collections',
    },
    {
      label: 'Team Members',
      value: String(stats.members),
      sub: `${stats.branches} branch${stats.branches === 1 ? '' : 'es'}`,
      badge: 'Workspace',
      tone: 'success',
      info: 'Active organization members',
    },
    {
      label: 'Needs Attention',
      value: String(attentionCount),
      sub: 'Deadlines & approvals',
      badge: attentionCount > 0 ? 'Review' : 'All clear',
      tone: attentionCount > 0 ? 'error' : 'success',
      info: 'Upcoming compliance deadlines + pending approvals',
    },
  ] as const;

  const badgeStyles: Record<string, string> = {
    success: 'bg-[var(--color-success-bg)] text-[var(--color-success)]',
    warning: 'bg-[#FF6A00]/15 text-[var(--color-accent-text)]',
    error: 'bg-[var(--color-error-bg)] text-[var(--color-error)]',
    neutral: 'bg-[var(--color-surface-subtle)] text-[var(--color-text-muted)]',
  };

  const quickActions = [
    { label: 'Create Invoice', href: '/documents/create?type=commercial_invoice', icon: FileText, primary: true },
    { label: 'New Quote', href: '/documents/create?type=quotation', icon: Plus, primary: false },
    { label: 'Shipping Pack', href: '/documents/shipment-pack', icon: Package, primary: false },
    { label: 'New Shipment', href: '/shipments', icon: Ship, primary: false },
  ];

  const filterOptions: { id: InvoiceFilter; label: string }[] = [
    { id: 'all', label: 'All' },
    { id: 'final', label: 'Paid / Final' },
    { id: 'pending', label: 'Pending' },
    { id: 'draft', label: 'Draft' },
  ];

  return (
    <AppShell title="Home" breadcrumbs={[{ label: 'Home' }]}>
      <Head title="Home — ApnaExim" />

      {/* Enterprise Executive Toolbar */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
        <div className="flex flex-wrap items-center gap-2">
          {quickActions.map((act) => {
            const Icon = act.icon;
            return (
              <Link
                key={act.label}
                href={act.href}
                className={
                  act.primary
                    ? 'inline-flex items-center gap-1.5 min-h-[38px] px-3.5 rounded-lg bg-[#FF6A00] text-[#011D44] text-[13px] font-semibold hover:bg-[#E55E00] transition-colors shadow-xs'
                    : 'inline-flex items-center gap-1.5 min-h-[38px] px-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] text-[var(--color-text)] text-[12.5px] font-medium hover:border-[#FF6A00] transition-colors'
                }
              >
                <Icon className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <span>{act.label}</span>
              </Link>
            );
          })}
        </div>

        <div className="flex flex-wrap items-center gap-2 shrink-0">
          <div role="group" aria-label="Reporting window" className="inline-flex items-center rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-0.5">
            {(['7D', '30D', '90D', 'ALL'] as const).map((opt) => (
              <button
                key={opt}
                type="button"
                aria-pressed={range === opt}
                onClick={() => setRange(opt)}
                className={`h-8 rounded-md px-2.5 text-[11.5px] font-mono font-semibold transition-colors ${
                  range === opt
                    ? 'bg-[#011D44] text-white'
                    : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]'
                }`}
              >
                {opt}
              </button>
            ))}
          </div>

          <button
            type="button"
            onClick={exportInvoicesCsv}
            disabled={filteredInvoices.length === 0}
            className="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] text-[var(--color-text)] text-[12.5px] font-medium hover:border-[#FF6A00] disabled:opacity-50 transition-colors"
          >
            <Download className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Export CSV</span>
          </button>
        </div>
      </div>

      {/* Row 1: 4 Equal Clean KPI Cards (Inspired by reference) */}
      <section aria-label="Key metrics" className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {kpiCards.map((card) => (
          <div
            key={card.label}
            className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] flex flex-col gap-3"
          >
            <div className="flex items-center justify-between gap-2">
              <span className="text-[13px] font-semibold text-[var(--color-text)]">{card.label}</span>
              <span title={card.info} className="text-[var(--color-text-muted)]">
                <Info className="h-4 w-4" aria-hidden="true" />
              </span>
            </div>

            <div className="rounded-lg bg-[var(--color-bg)] border border-[var(--color-border)]/70 p-3 space-y-2">
              <p className="text-[22px] leading-7 font-bold font-mono tabular-nums text-[var(--color-text)] truncate">
                {card.value}
              </p>
              <div className="flex items-center justify-between gap-2">
                <span className="text-[12px] text-[var(--color-text-muted)]">{card.sub}</span>
                <span
                  className={`inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap ${badgeStyles[card.tone]}`}
                >
                  {card.badge}
                </span>
              </div>
            </div>
          </div>
        ))}
      </section>

      {/* Row 2: 2-Column Analytics Split (Pipeline Bar Chart + Stage Breakdown) */}
      <section className="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        {/* Left: Interactive Pipeline Stage Chart */}
        <div className="lg:col-span-8 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)] flex flex-col gap-4">
          <div className="flex flex-wrap items-start justify-between gap-2">
            <div>
              <h2 className="text-[16px] font-semibold text-[var(--color-text)]">Export Pipeline Overview</h2>
              <p className="text-[12px] text-[var(--color-text-muted)]">Live record counts across all 5 trade stages</p>
            </div>
            <div className="flex flex-wrap items-center gap-3 text-[11.5px] text-[var(--color-text-muted)]">
              {pipelineStages.map((s) => (
                <span key={s.step} className="inline-flex items-center gap-1.5">
                  <span className="h-2.5 w-2.5 rounded-sm" style={{ backgroundColor: s.color }} aria-hidden="true" />
                  <span>{s.label}</span>
                </span>
              ))}
            </div>
          </div>

          <div className="relative flex-1 flex flex-col justify-end min-h-[210px] rounded-lg border border-[var(--color-border)]/70 bg-[var(--color-bg)] pl-10 pr-4 pt-6 pb-3">
            {/* Subtle horizontal Y-axis gridlines */}
            <div aria-hidden="true" className="pointer-events-none absolute inset-x-4 top-6 bottom-10 flex flex-col justify-between">
              {[1, 0.75, 0.5, 0.25, 0].map((t) => (
                <div key={t} className="flex items-center gap-2 w-full">
                  <span className="w-5 -ml-7 text-right font-mono text-[10px] text-[var(--color-text-muted)]">
                    {Math.round(pipelineMax * t)}
                  </span>
                  <div className="flex-1 border-t border-dashed border-[var(--color-border)]" />
                </div>
              ))}
            </div>
            <div className="relative z-10 grid grid-cols-5 gap-3 sm:gap-5 items-end h-[155px]">
              {pipelineStages.map((stage, idx) => {
                const heightPct = totalPipeline > 0 ? Math.max(8, Math.round((stage.count / pipelineMax) * 100)) : 6;
                const active = hoveredBar === idx;
                return (
                  <Link
                    key={stage.step}
                    href={stage.href}
                    onMouseEnter={() => setHoveredBar(idx)}
                    onMouseLeave={() => setHoveredBar(null)}
                    className="group flex flex-col items-center justify-end h-full gap-2"
                  >
                    <span
                      className={`font-mono text-[12px] font-semibold tabular-nums transition-opacity ${
                        active ? 'text-[var(--color-accent)]' : 'text-[var(--color-text)]'
                      }`}
                    >
                      {stage.count}
                    </span>
                    <div
                      className="w-full max-w-[54px] rounded-t-lg transition-all duration-200 group-hover:opacity-90"
                      style={{
                        height: `${heightPct}%`,
                        backgroundColor: active ? '#FF6A00' : stage.color,
                      }}
                    />
                  </Link>
                );
              })}
            </div>
            <div className="mt-2 pt-2 border-t border-[var(--color-border)] grid grid-cols-5 gap-2 text-center">
              {pipelineStages.map((stage) => (
                <span key={stage.step} className="text-[11px] font-medium text-[var(--color-text-muted)] truncate">
                  {stage.label}
                </span>
              ))}
            </div>
          </div>
        </div>

        {/* Right: Stage Distribution Progress List (matches reference right panel) */}
        <div className="lg:col-span-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)] flex flex-col gap-4">
          <div className="flex items-start justify-between gap-2">
            <div>
              <h2 className="text-[16px] font-semibold text-[var(--color-text)]">Stage Share</h2>
              <p className="text-[12px] text-[var(--color-text-muted)]">Distribution of active trade records</p>
            </div>
            <span className="rounded-full border border-[var(--color-border)] bg-[var(--color-bg)] px-2.5 py-0.5 text-[11px] font-mono text-[var(--color-text-muted)]">
              {totalPipeline} total
            </span>
          </div>

          <div className="space-y-3.5 flex-1 flex flex-col justify-center">
            {pipelineStages.map((stage) => {
              const pct = totalPipeline > 0 ? Math.round((stage.count / totalPipeline) * 100) : 0;
              return (
                <Link key={stage.step} href={stage.href} className="group block space-y-1.5">
                  <div className="flex items-center justify-between text-[12.5px]">
                    <span className="font-medium text-[var(--color-text)] group-hover:text-[var(--color-accent)] transition-colors">
                      {stage.label}
                    </span>
                    <span className="font-mono tabular-nums text-[var(--color-text-muted)]">
                      {stage.count} · {pct}%
                    </span>
                  </div>
                  <div className="h-2 w-full rounded-full bg-[var(--color-surface-subtle)] overflow-hidden">
                    <div
                      className="h-full rounded-full transition-all duration-300"
                      style={{
                        width: `${pct}%`,
                        backgroundColor: stage.color,
                      }}
                    />
                  </div>
                </Link>
              );
            })}
          </div>
        </div>
      </section>

      {/* Row 3: 3 Equal Analytics Cards (Source Table · Donut Chart · Value Area Chart) */}
      <section className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-stretch">
        {/* Card 1: Breakdown Table */}
        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)] flex flex-col gap-3">
          <div className="flex items-center justify-between">
            <div>
              <h2 className="text-[15px] font-semibold text-[var(--color-text)]">Invoices <span className="font-normal text-[var(--color-text-muted)] text-[12.5px]">by status</span></h2>
              <p className="text-[22px] font-bold font-mono tabular-nums text-[var(--color-text)] mt-1">
                {totalInvoices}
              </p>
            </div>
            <Info className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
          </div>

          <div className="pt-2 border-t border-[var(--color-border)]">
            <div className="grid grid-cols-3 text-[11px] font-medium text-[var(--color-text-muted)] pb-2">
              <span>Status</span>
              <span className="text-right">Percent %</span>
              <span className="text-right">Total</span>
            </div>
            <div className="divide-y divide-[var(--color-border)]">
              {statusBuckets.map((b) => {
                const pct = totalInvoices > 0 ? ((b.count / totalInvoices) * 100).toFixed(1) : '0.0';
                return (
                  <button
                    key={b.key}
                    type="button"
                    onClick={() => setInvoiceFilter(b.key as InvoiceFilter)}
                    className="w-full grid grid-cols-3 items-center py-2.5 text-[12.5px] hover:bg-[var(--color-surface-subtle)] rounded px-1 -mx-1 transition-colors text-left"
                  >
                    <span className="inline-flex items-center gap-2 font-medium text-[var(--color-text)]">
                      <span className="h-2.5 w-2.5 rounded-full shrink-0" style={{ backgroundColor: b.color }} aria-hidden="true" />
                      <span>{b.label}</span>
                    </span>
                    <span className="text-right font-mono tabular-nums text-[var(--color-text-muted)]">{pct}%</span>
                    <span className="text-right font-mono tabular-nums font-semibold text-[var(--color-text)]">{b.count}</span>
                  </button>
                );
              })}
            </div>
          </div>
        </div>

        {/* Card 2: Interactive Donut Chart */}
        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)] flex flex-col gap-3">
          <div className="flex items-center justify-between">
            <h2 className="text-[15px] font-semibold text-[var(--color-text)]">Invoice Status Mix</h2>
            <Info className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
          </div>

          <div className="flex flex-wrap items-center gap-3 text-[11.5px] text-[var(--color-text-muted)]">
            {statusBuckets.map((b) => (
              <span key={b.key} className="inline-flex items-center gap-1.5">
                <span className="h-2 w-2 rounded-full" style={{ backgroundColor: b.color }} aria-hidden="true" />
                <span>{b.label}</span>
              </span>
            ))}
          </div>

          <div className="flex-1 flex items-center justify-center py-2">
            <div className="relative flex items-center justify-center h-[164px] w-[164px]">
              <svg viewBox="0 0 164 164" className="h-full w-full -rotate-90" role="img" aria-label="Invoice status breakdown chart">
                <circle
                  cx="82"
                  cy="82"
                  r={donutRadius}
                  fill="none"
                  stroke="var(--color-surface-subtle)"
                  strokeWidth={donutStroke}
                />
                {donutSegments.map((seg) => {
                  const isHovered = hoveredDonut === seg.key;
                  return (
                    <circle
                      key={seg.key}
                      cx="82"
                      cy="82"
                      r={donutRadius}
                      fill="none"
                      stroke={seg.color}
                      strokeWidth={isHovered ? donutStroke + 4 : donutStroke}
                      strokeDasharray={`${seg.dash} ${circumference}`}
                      strokeDashoffset={-seg.offset}
                      strokeLinecap="round"
                      className="transition-all duration-200 cursor-pointer"
                      onMouseEnter={() => setHoveredDonut(seg.key)}
                      onMouseLeave={() => setHoveredDonut(null)}
                    />
                  );
                })}
              </svg>
              <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-4">
                <span className="text-[11px] text-[var(--color-text-muted)]">
                  {hoveredDonut
                    ? statusBuckets.find((b) => b.key === hoveredDonut)?.label
                    : 'Total'}
                </span>
                <span className="text-[16px] font-bold font-mono tabular-nums text-[var(--color-text)] leading-tight">
                  {primaryCurrency} {totalInvoiceValue.toLocaleString(undefined, { maximumFractionDigits: 0 })}
                </span>
              </div>
            </div>
          </div>
        </div>

        {/* Card 3: Average Invoice Value Area Chart */}
        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)] flex flex-col gap-3 md:col-span-2 lg:col-span-1">
          <div className="flex items-center justify-between">
            <h2 className="text-[15px] font-semibold text-[var(--color-text)]">Average Invoice Value</h2>
            <Info className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
          </div>

          <div className="flex items-center gap-2">
            <span className="text-[22px] font-bold font-mono tabular-nums text-[var(--color-text)]">
              {primaryCurrency} {avgInvoiceValue.toLocaleString(undefined, { maximumFractionDigits: 2 })}
            </span>
            <span className="rounded-md bg-[var(--color-success-bg)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-success)]">
              {totalInvoices} docs
            </span>
          </div>

          <div className="flex-1 flex flex-col justify-end min-h-[155px] relative">
            {hoveredPoint !== null && areaPoints[hoveredPoint] ? (
              <div className="mb-1 inline-flex items-center self-start gap-2 rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] px-2.5 py-1 text-[11.5px] font-mono text-[var(--color-text)]">
                <span className="h-2 w-2 rounded-full bg-[#FF6A00]" aria-hidden="true" />
                <span>{areaPoints[hoveredPoint]!.label}:</span>
                <span className="font-semibold">
                  {primaryCurrency} {areaPoints[hoveredPoint]!.value.toLocaleString(undefined, { maximumFractionDigits: 2 })}
                </span>
              </div>
            ) : null}
            {areaSeries.length >= 2 ? (
              <svg viewBox={`0 0 ${chartW} ${chartH}`} className="w-full h-[155px]" role="img" aria-label="Invoice value trend chart">
                <defs>
                  <linearGradient id="apnaeximAreaGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stopColor="#FF6A00" stopOpacity="0.32" />
                    <stop offset="100%" stopColor="#FF6A00" stopOpacity="0.02" />
                  </linearGradient>
                </defs>
                {[0, 0.5, 1].map((tick) => {
                  const y = padTop + plotH - tick * plotH;
                  const val = Math.round(areaMax * tick);
                  return (
                    <g key={tick}>
                      <line
                        x1={padLeft}
                        x2={chartW - padRight}
                        y1={y}
                        y2={y}
                        stroke="var(--color-border)"
                        strokeDasharray="3 3"
                      />
                      <text
                        x={padLeft - 6}
                        y={y + 3.5}
                        textAnchor="end"
                        fill="var(--color-text-muted)"
                        fontSize="10"
                        fontFamily="var(--font-mono)"
                      >
                        {val}
                      </text>
                    </g>
                  );
                })}
                <path d={areaPath} fill="url(#apnaeximAreaGrad)" />
                <path d={linePath} fill="none" stroke="#FF6A00" strokeWidth="2.5" strokeLinejoin="round" />
                {areaPoints.map((pt, i) => (
                  <g key={pt.label}>
                    <text
                      x={pt.x}
                      y={chartH - 6}
                      textAnchor="middle"
                      fill="var(--color-text-muted)"
                      fontSize="10"
                      fontFamily="var(--font-mono)"
                    >
                      {pt.label}
                    </text>
                    <circle
                      cx={pt.x}
                      cy={pt.y}
                      r={hoveredPoint === i ? '6' : '4'}
                      fill={hoveredPoint === i ? '#FF6A00' : '#FFFFFF'}
                      stroke="#FF6A00"
                      strokeWidth="2"
                      className="cursor-pointer transition-all"
                      onMouseEnter={() => setHoveredPoint(i)}
                      onMouseLeave={() => setHoveredPoint(null)}
                    >
                      <title>{`${pt.label}: ${primaryCurrency} ${pt.value}`}</title>
                    </circle>
                  </g>
                ))}
              </svg>
            ) : (
              <div className="h-[150px] rounded-lg border border-dashed border-[var(--color-border)] bg-[var(--color-bg)] flex items-center justify-center text-[12.5px] text-[var(--color-text-muted)] text-center px-4">
                Add 2+ invoices to plot the live value trend curve.
              </div>
            )}
          </div>
        </div>
      </section>

      {/* Row 4: Interactive Recent Invoices Table + Attention & Activity */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <section className="lg:col-span-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)] overflow-hidden">
          <div className="p-4 border-b border-[var(--color-border)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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

            <div className="flex flex-wrap items-center gap-2">
              <span className="hidden sm:inline-flex items-center rounded-md bg-[var(--color-surface-subtle)] px-2 py-1 text-[11.5px] font-mono text-[var(--color-text-muted)]">
                {primaryCurrency} {filteredValue.toLocaleString(undefined, { maximumFractionDigits: 2 })} · {filteredInvoices.length}
              </span>
              <div className="relative w-full sm:w-52">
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
                  <th className="py-2.5 px-4 font-medium">
                    <button type="button" onClick={() => toggleSort('invoice_number')} className="inline-flex items-center gap-1 uppercase hover:text-[var(--color-text)]">
                      <span>Invoice #</span>
                      <ArrowUpDown className="h-3 w-3" aria-hidden="true" />
                    </button>
                  </th>
                  <th className="py-2.5 px-4 font-medium text-right">
                    <button type="button" onClick={() => toggleSort('amount')} className="inline-flex items-center gap-1 uppercase hover:text-[var(--color-text)]">
                      <span>Amount</span>
                      <ArrowUpDown className="h-3 w-3" aria-hidden="true" />
                    </button>
                  </th>
                  <th className="py-2.5 px-4 font-medium">
                    <button type="button" onClick={() => toggleSort('status')} className="inline-flex items-center gap-1 uppercase hover:text-[var(--color-text)]">
                      <span>Status</span>
                      <ArrowUpDown className="h-3 w-3" aria-hidden="true" />
                    </button>
                  </th>
                  <th className="py-2.5 px-4 font-medium text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {filteredInvoices.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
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

        <aside className="space-y-4">
          <section className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-2.5">
            <div className="flex items-center justify-between">
              <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Needs attention</h2>
              <StatusTag tone={attentionCount > 0 ? 'warning' : 'success'} label={attentionCount > 0 ? `${attentionCount} open` : 'All clear'} />
            </div>
            <Link
              href="/compliance"
              className="flex items-center justify-between rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 py-2 text-[13px] hover:border-[var(--color-accent)] transition-colors"
            >
              <span className="flex items-center gap-2 text-[var(--color-text)]">
                <Clock className="h-4 w-4 text-[var(--color-warning)]" aria-hidden="true" />
                <span>Compliance deadlines</span>
              </span>
              <span className="font-mono font-semibold tabular-nums">{stats.upcoming_deadlines ?? 0}</span>
            </Link>
            <Link
              href="/finance"
              className="flex items-center justify-between rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 py-2 text-[13px] hover:border-[var(--color-accent)] transition-colors"
            >
              <span className="flex items-center gap-2 text-[var(--color-text)]">
                <ShieldAlert className="h-4 w-4 text-[var(--color-accent)]" aria-hidden="true" />
                <span>Pending approvals</span>
              </span>
              <span className="font-mono font-semibold tabular-nums">{stats.pending_approvals ?? 0}</span>
            </Link>
          </section>

          <section className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-2.5">
            <div className="flex items-center justify-between">
              <h2 className="text-[14px] font-semibold text-[var(--color-text)]">Recent activity</h2>
              <Link href="/settings/audit-logs" className="text-[12px] font-medium text-[var(--color-accent)] hover:underline">
                View all
              </Link>
            </div>
            {recent_audit.length === 0 ? (
              <p className="text-[12.5px] text-[var(--color-text-muted)]">No activity recorded yet.</p>
            ) : (
              <ul className="space-y-2 text-[12.5px]">
                {recent_audit.slice(0, 4).map((row) => (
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

      {/* Row 5: Enterprise Quick Modules Matrix */}
      <section aria-label="Enterprise trade modules" className="space-y-3">
        <div className="flex items-center justify-between">
          <h2 className="text-[12px] font-semibold uppercase tracking-[0.06em] text-[var(--color-text-muted)]">
            Enterprise Modules
          </h2>
          <Link href="/commercial" className="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--color-accent)] hover:underline">
            <span>Open connected workspace</span>
            <ArrowRight className="h-3 w-3" aria-hidden="true" />
          </Link>
        </div>
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
          {enterpriseModules.map((mod) => {
            const Icon = mod.icon;
            return (
              <Link
                key={mod.label}
                href={mod.href}
                className="group rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 shadow-[var(--shadow-card)] hover:border-[#FF6A00] hover:-translate-y-0.5 transition-all flex flex-col gap-2"
              >
                <span className="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--color-surface-subtle)] text-[var(--color-text)] group-hover:bg-[#FF6A00] group-hover:text-[#011D44] transition-colors">
                  <Icon className="h-4 w-4" aria-hidden="true" />
                </span>
                <div>
                  <p className="text-[13px] font-semibold text-[var(--color-text)]">{mod.label}</p>
                  <p className="text-[11.5px] text-[var(--color-text-muted)]">{mod.desc}</p>
                </div>
              </Link>
            );
          })}
        </div>
      </section>
    </AppShell>
  );
}
