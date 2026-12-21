import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Input } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface Props {
  kpis: {
    pending_export_orders: number;
    upcoming_shipments: number;
    delayed_shipments: number;
    open_purchase_orders: number;
    available_inventory_qty: string;
    reserved_inventory_qty: string;
    quality_held_batches: number;
    expiring_batches_60d: number;
  };
  valuationSummary: Array<{
    internal_batch_number: string;
    sku: string | null;
    product_name: string | null;
    available_qty: string;
    reserved_qty: string;
    unit_cost_base: string;
    total_value_base: string;
    quality_status: string;
    expiry_date: string | null;
  }>;
  freightVariance: Array<{
    shipment_number: string | null;
    expense_type: string;
    estimated_amount: string;
    expense_amount: string;
    expense_currency: string;
  }>;
  notifications: Array<{
    id: string;
    title: string;
    body: string;
    created_at: string;
  }>;
  traceQuery: string;
  traceResult: {
    batch: {
      internal_batch_number: string;
      product_name: string | null;
      supplier_name: string | null;
      quality_status: string;
      available_qty: string;
    };
    movements: Array<{ id: string; movement_number: string; movement_type: string; quantity: string; created_at: string }>;
    inspections: Array<{ id: string; inspection_number: string; status: string; coa_reference: string | null }>;
    processing: Array<{ id: string; processing_number: string; operation_type: string; yield_percent: string }>;
  } | null;
}

export default function OperationsReports({
  kpis,
  valuationSummary,
  freightVariance,
  notifications,
  traceQuery,
  traceResult,
}: Props) {
  const [batchSearch, setBatchSearch] = useState(traceQuery || '');

  const runTrace = (e: React.FormEvent) => {
    e.preventDefault();
    router.get('/operations/reports', { batch: batchSearch }, { preserveState: true });
  };

  return (
    <AppShell title="Operational Dashboards, Reports & Reminders" breadcrumbs={[{ label: 'Operations & Reports' }]}>
      <Head title="Operations & Reports - ApnaExim" />

      <div className="flex flex-wrap items-center justify-between gap-3">
        <p className="text-[13px] text-[var(--color-text-muted)]">
          Live operational metrics computed directly from workspace database records.
        </p>
        <div className="flex flex-wrap gap-2">
          <Button type="button" variant="secondary" onClick={() => router.post('/operations/reminders/scan')}>
            Scan Operational Reminders
          </Button>
          <a
            href="/operations/reports/export"
            className="inline-flex h-9 items-center gap-1.5 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
          >
            <Download className="h-4 w-4" aria-hidden="true" />
            Export Valuation CSV
          </a>
        </div>
      </div>

      <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
        {[
          ['Pending Export Orders', kpis.pending_export_orders],
          ['Active Shipments', kpis.upcoming_shipments],
          ['Delayed Shipments', kpis.delayed_shipments],
          ['Open Purchase Orders', kpis.open_purchase_orders],
          ['Available Stock Qty', kpis.available_inventory_qty],
          ['Reserved Stock Qty', kpis.reserved_inventory_qty],
          ['Quality-Held Batches', kpis.quality_held_batches],
          ['Expiring Batches (60d)', kpis.expiring_batches_60d],
        ].map(([label, val]) => (
          <div key={String(label)} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5">
            <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">{label}</div>
            <div className="mt-1 text-[20px] font-semibold tabular-nums">{val}</div>
          </div>
        ))}
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <div className="xl:col-span-2 space-y-5">
          <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3">
            <h2 className="text-[15px] font-semibold">Batch Traceability Explorer</h2>
            <form onSubmit={runTrace} className="flex gap-2">
              <Input
                value={batchSearch}
                onChange={(e) => setBatchSearch(e.target.value)}
                placeholder="Enter internal batch # (e.g. BAT-2026-0001)..."
                aria-label="Search batch number"
              />
              <Button type="submit" variant="secondary">
                Trace Batch
              </Button>
            </form>

            {traceResult ? (
              <div className="pt-2 space-y-3 text-[13px] border-t border-[var(--color-border)]">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-semibold">{traceResult.batch.internal_batch_number}</span>
                  <span>· {traceResult.batch.product_name}</span>
                  {traceResult.batch.supplier_name ? <span>· Supplier: {traceResult.batch.supplier_name}</span> : null}
                  <StatusTag tone="neutral" label={traceResult.batch.quality_status} />
                </div>
                <div className="text-[12px] text-[var(--color-text-muted)]">
                  Movements: {traceResult.movements.length} · Inspections: {traceResult.inspections.length} · Processing runs: {traceResult.processing.length}
                </div>
              </div>
            ) : traceQuery ? (
              <p className="text-[13px] text-[var(--color-text-muted)]">No batch found matching &ldquo;{traceQuery}&rdquo;.</p>
            ) : null}
          </div>

          <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <div className="px-4 py-3 border-b border-[var(--color-border)] text-[14px] font-semibold">
              Inventory Valuation &amp; Expiry Schedule
            </div>
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2 px-3 font-medium">Batch #</th>
                  <th className="py-2 px-3 font-medium">Product</th>
                  <th className="py-2 px-3 font-medium text-right">Avail</th>
                  <th className="py-2 px-3 font-medium text-right">Unit Cost</th>
                  <th className="py-2 px-3 font-medium text-right">Total Value</th>
                  <th className="py-2 px-3 font-medium">Expiry</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {valuationSummary.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
                      No inventory batches recorded.
                    </td>
                  </tr>
                ) : (
                  valuationSummary.map((v) => (
                    <tr key={v.internal_batch_number}>
                      <td className="py-2 px-3 font-medium">{v.internal_batch_number}</td>
                      <td className="py-2 px-3">{v.product_name || '—'}</td>
                      <td className="py-2 px-3 text-right tabular-nums">{v.available_qty}</td>
                      <td className="py-2 px-3 text-right tabular-nums">{v.unit_cost_base}</td>
                      <td className="py-2 px-3 text-right tabular-nums">{v.total_value_base}</td>
                      <td className="py-2 px-3 tabular-nums">{v.expiry_date || '—'}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          {freightVariance.length > 0 ? (
            <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
              <div className="px-4 py-3 border-b border-[var(--color-border)] text-[14px] font-semibold">
                Shipment Freight Estimated vs Actual
              </div>
              <table className="w-full text-left border-collapse text-[13px]">
                <thead>
                  <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                    <th className="py-2 px-3 font-medium">Shipment #</th>
                    <th className="py-2 px-3 font-medium">Expense</th>
                    <th className="py-2 px-3 font-medium text-right">Estimated</th>
                    <th className="py-2 px-3 font-medium text-right">Actual</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[var(--color-border)]">
                  {freightVariance.map((f, idx) => (
                    <tr key={`${f.shipment_number}-${idx}`}>
                      <td className="py-2 px-3 font-medium">{f.shipment_number || '—'}</td>
                      <td className="py-2 px-3 capitalize">{f.expense_type.replace(/_/g, ' ')}</td>
                      <td className="py-2 px-3 text-right tabular-nums">
                        {f.expense_currency} {f.estimated_amount}
                      </td>
                      <td className="py-2 px-3 text-right tabular-nums">
                        {f.expense_currency} {f.expense_amount}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : null}
        </div>

        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3">
          <h2 className="text-[15px] font-semibold">Operational Reminders</h2>
          {notifications.length === 0 ? (
            <p className="text-[13px] text-[var(--color-text-muted)]">
              No active operational reminders. Click &ldquo;Scan Operational Reminders&rdquo; to evaluate delays, expiring batches, and pending approvals.
            </p>
          ) : (
            <ul className="divide-y divide-[var(--color-border)] text-[13px]">
              {notifications.map((n) => (
                <li key={n.id} className="py-2.5 space-y-0.5">
                  <div className="font-medium">{n.title}</div>
                  <div className="text-[12px] text-[var(--color-text-muted)]">{n.body}</div>
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </AppShell>
  );
}
