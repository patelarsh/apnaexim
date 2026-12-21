import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface BatchRow {
  id: string;
  internal_batch_number: string;
  supplier_batch_number: string | null;
  product_name: string | null;
  warehouse_name: string | null;
  quality_status: string;
  available_qty: string;
  reserved_qty: string;
  unit_cost_base: string;
  total_value_base: string;
  expiry_date: string | null;
}

interface MovementRow {
  id: string;
  movement_number: string;
  movement_type: string;
  product_name: string | null;
  internal_batch_number: string | null;
  quantity: string;
  unit_cost_base: string;
  total_cost_base: string;
  running_qty_after: string;
  created_at: string;
}

interface ValuationRow {
  id: string;
  product_name: string | null;
  event_type: string;
  qty_delta: string;
  old_unit_cost: string;
  new_unit_cost: string;
  cogs_amount: string;
  reason: string | null;
  created_at: string;
}

interface Props {
  tab: string;
  warehouses: Array<{ id: string; code: string; name: string; city: string | null; country_code: string }>;
  batches: BatchRow[];
  movements: MovementRow[];
  valuationLogs: ValuationRow[];
  products: Array<{ id: string; sku: string; name: string }>;
}

const TABS = [
  ['batches', 'Batches & Traceability'],
  ['warehouses', 'Warehouses'],
  ['movements', 'Immutable Ledger'],
  ['valuation', 'Inventory Valuation'],
] as const;

function qcTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (status === 'approved') return 'success';
  if (['pending_inspection', 'conditional'].includes(status)) return 'warning';
  if (['held', 'quarantined', 'rejected'].includes(status)) return 'error';
  return 'neutral';
}

export default function InventoryIndex({ tab, warehouses, batches, movements, valuationLogs, products }: Props) {
  const [activeTab, setActiveTab] = useState(tab || 'batches');

  const whForm = useForm({ code: '', name: '', city: '', country_code: 'IN' });
  const batchForm = useForm({
    product_id: products[0]?.id || '',
    warehouse_id: warehouses[0]?.id || '',
    supplier_batch_number: '',
    expiry_date: '',
    quantity: '500',
    unit_cost_base: '215',
    quality_status: 'pending_inspection',
  });

  return (
    <AppShell title="Warehouse, Batch Traceability & Valuation" breadcrumbs={[{ label: 'Inventory' }]}>
      <Head title="Inventory & Batches - ApnaExim" />

      <div className="flex flex-wrap gap-1.5 border-b border-[var(--color-border)] pb-3" role="tablist">
        {TABS.map(([key, label]) => (
          <button
            key={key}
            type="button"
            role="tab"
            aria-selected={activeTab === key}
            onClick={() => setActiveTab(key)}
            className={cn(
              'px-3 h-9 rounded-[6px] text-[13px] font-medium border transition-colors',
              activeTab === key
                ? 'bg-[var(--color-primary)] text-white border-[var(--color-primary)]'
                : 'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)]',
            )}
          >
            {label}
          </button>
        ))}
      </div>

      {activeTab === 'batches' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Batch #</th>
                  <th className="py-2.5 px-3 font-medium">Product</th>
                  <th className="py-2.5 px-3 font-medium">Warehouse</th>
                  <th className="py-2.5 px-3 font-medium text-right">Avail / Res</th>
                  <th className="py-2.5 px-3 font-medium text-right">Unit Cost</th>
                  <th className="py-2.5 px-3 font-medium">QC Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {batches.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No inventory batches received yet.
                    </td>
                  </tr>
                ) : (
                  batches.map((b) => (
                    <tr key={b.id}>
                      <td className="py-2.5 px-3 font-medium">{b.internal_batch_number}</td>
                      <td className="py-2.5 px-3">{b.product_name || '—'}</td>
                      <td className="py-2.5 px-3">{b.warehouse_name || '—'}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums">
                        {b.available_qty} / {b.reserved_qty}
                      </td>
                      <td className="py-2.5 px-3 text-right tabular-nums">{b.unit_cost_base}</td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone={qcTone(b.quality_status)} label={b.quality_status.replace(/_/g, ' ')} />
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              batchForm.post('/inventory/batches');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Receive inventory batch</h2>
            <Field id="b_prod" label="Product" required>
              <Select
                id="b_prod"
                value={batchForm.data.product_id}
                onChange={(e) => batchForm.setData('product_id', e.target.value)}
              >
                <option value="">Select product</option>
                {products.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.sku} - {p.name}
                  </option>
                ))}
              </Select>
            </Field>
            <Field id="b_wh" label="Warehouse" required>
              <Select
                id="b_wh"
                value={batchForm.data.warehouse_id}
                onChange={(e) => batchForm.setData('warehouse_id', e.target.value)}
              >
                <option value="">Select warehouse</option>
                {warehouses.map((w) => (
                  <option key={w.id} value={w.id}>
                    {w.code} - {w.name}
                  </option>
                ))}
              </Select>
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="b_qty" label="Quantity" required>
                <Input
                  id="b_qty"
                  type="number"
                  step="0.01"
                  value={batchForm.data.quantity}
                  onChange={(e) => batchForm.setData('quantity', e.target.value)}
                />
              </Field>
              <Field id="b_cost" label="Unit cost (base)" required>
                <Input
                  id="b_cost"
                  type="number"
                  step="0.01"
                  value={batchForm.data.unit_cost_base}
                  onChange={(e) => batchForm.setData('unit_cost_base', e.target.value)}
                />
              </Field>
            </div>
            <Field id="b_sup" label="Supplier batch #">
              <Input
                id="b_sup"
                value={batchForm.data.supplier_batch_number}
                onChange={(e) => batchForm.setData('supplier_batch_number', e.target.value)}
              />
            </Field>
            <Field id="b_exp" label="Expiry / Best-before">
              <Input
                id="b_exp"
                type="date"
                value={batchForm.data.expiry_date}
                onChange={(e) => batchForm.setData('expiry_date', e.target.value)}
              />
            </Field>
            <Button type="submit" disabled={batchForm.processing || warehouses.length === 0 || products.length === 0} className="w-full">
              Receive Batch
            </Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'warehouses' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Code</th>
                  <th className="py-2.5 px-3 font-medium">Name</th>
                  <th className="py-2.5 px-3 font-medium">City</th>
                  <th className="py-2.5 px-3 font-medium">Country</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {warehouses.map((w) => (
                  <tr key={w.id}>
                    <td className="py-2.5 px-3 font-medium">{w.code}</td>
                    <td className="py-2.5 px-3">{w.name}</td>
                    <td className="py-2.5 px-3">{w.city || '—'}</td>
                    <td className="py-2.5 px-3">{w.country_code}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              whForm.post('/inventory/warehouses', { onSuccess: () => whForm.reset() });
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Add warehouse</h2>
            <Field id="wh_code" label="Code" required>
              <Input id="wh_code" value={whForm.data.code} onChange={(e) => whForm.setData('code', e.target.value)} placeholder="UNJ-01" required />
            </Field>
            <Field id="wh_name" label="Name" required>
              <Input id="wh_name" value={whForm.data.name} onChange={(e) => whForm.setData('name', e.target.value)} placeholder="Unjha Spice Godown" required />
            </Field>
            <Field id="wh_city" label="City">
              <Input id="wh_city" value={whForm.data.city} onChange={(e) => whForm.setData('city', e.target.value)} placeholder="Unjha" />
            </Field>
            <Button type="submit" disabled={whForm.processing} className="w-full">
              Create Warehouse
            </Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'movements' ? (
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2.5 px-3 font-medium">Movement #</th>
                <th className="py-2.5 px-3 font-medium">Type</th>
                <th className="py-2.5 px-3 font-medium">Batch</th>
                <th className="py-2.5 px-3 font-medium text-right">Qty</th>
                <th className="py-2.5 px-3 font-medium text-right">Total Cost</th>
                <th className="py-2.5 px-3 font-medium text-right">Balance After</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {movements.map((m) => (
                <tr key={m.id}>
                  <td className="py-2.5 px-3 font-medium">{m.movement_number}</td>
                  <td className="py-2.5 px-3 capitalize">{m.movement_type.replace(/_/g, ' ')}</td>
                  <td className="py-2.5 px-3">{m.internal_batch_number || '—'}</td>
                  <td className="py-2.5 px-3 text-right tabular-nums">{m.quantity}</td>
                  <td className="py-2.5 px-3 text-right tabular-nums">{m.total_cost_base}</td>
                  <td className="py-2.5 px-3 text-right tabular-nums">{m.running_qty_after}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : null}

      {activeTab === 'valuation' ? (
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2.5 px-3 font-medium">Product</th>
                <th className="py-2.5 px-3 font-medium">Event</th>
                <th className="py-2.5 px-3 font-medium text-right">Qty Delta</th>
                <th className="py-2.5 px-3 font-medium text-right">New Unit Cost</th>
                <th className="py-2.5 px-3 font-medium text-right">COGS</th>
                <th className="py-2.5 px-3 font-medium">Reason</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {valuationLogs.map((v) => (
                <tr key={v.id}>
                  <td className="py-2.5 px-3">{v.product_name || '—'}</td>
                  <td className="py-2.5 px-3 capitalize">{v.event_type.replace(/_/g, ' ')}</td>
                  <td className="py-2.5 px-3 text-right tabular-nums">{v.qty_delta}</td>
                  <td className="py-2.5 px-3 text-right tabular-nums">{v.new_unit_cost}</td>
                  <td className="py-2.5 px-3 text-right tabular-nums">{v.cogs_amount}</td>
                  <td className="py-2.5 px-3 text-[var(--color-text-muted)]">{v.reason || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : null}
    </AppShell>
  );
}
