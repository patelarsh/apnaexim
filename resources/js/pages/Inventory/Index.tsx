import { Head, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
  Button,
  DataTable,
  Field,
  Input,
  PageHeader,
  Select,
  StatusTag,
  Tabs,
  type DataColumn,
  type TabOption,
} from '@/components/ui';
import { AppShell } from '@/layouts/AppShell';

interface WarehouseRow {
  id: string;
  code: string;
  name: string;
  city: string | null;
  country_code: string;
}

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
  warehouses: WarehouseRow[];
  batches: BatchRow[];
  movements: MovementRow[];
  valuationLogs: ValuationRow[];
  products: Array<{ id: string; sku: string; name: string }>;
}

type InventoryTab = 'batches' | 'warehouses' | 'movements' | 'valuation';

function qcTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (status === 'approved') return 'success';
  if (['pending_inspection', 'conditional'].includes(status)) return 'warning';
  if (['held', 'quarantined', 'rejected'].includes(status)) return 'error';
  return 'neutral';
}

export default function InventoryIndex({ tab, warehouses, batches, movements, valuationLogs, products }: Props) {
  const initialTab: InventoryTab =
    tab === 'warehouses' || tab === 'movements' || tab === 'valuation' ? tab : 'batches';
  const [activeTab, setActiveTab] = useState<InventoryTab>(initialTab);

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

  const tabOptions = useMemo<TabOption<InventoryTab>[]>(
    () => [
      { id: 'batches', label: 'Batches & Traceability', count: batches.length },
      { id: 'warehouses', label: 'Warehouses', count: warehouses.length },
      { id: 'movements', label: 'Immutable Ledger', count: movements.length },
      { id: 'valuation', label: 'Inventory Valuation', count: valuationLogs.length },
    ],
    [batches.length, warehouses.length, movements.length, valuationLogs.length],
  );

  const batchColumns = useMemo<DataColumn<BatchRow>[]>(
    () => [
      {
        key: 'internal_batch_number',
        header: 'Batch #',
        sortValue: (b) => b.internal_batch_number,
        cell: (b) => <span className="font-mono font-semibold">{b.internal_batch_number}</span>,
      },
      {
        key: 'product_name',
        header: 'Product',
        sortValue: (b) => b.product_name ?? '',
        cell: (b) => <span>{b.product_name || '—'}</span>,
      },
      {
        key: 'warehouse_name',
        header: 'Warehouse',
        sortValue: (b) => b.warehouse_name ?? '',
        hideOnMobile: true,
        cell: (b) => <span className="text-[var(--color-text-muted)]">{b.warehouse_name || '—'}</span>,
      },
      {
        key: 'available_qty',
        header: 'Avail / Res',
        align: 'right',
        sortValue: (b) => Number(b.available_qty),
        cell: (b) => (
          <span className="tabular-nums">
            {b.available_qty} / {b.reserved_qty}
          </span>
        ),
      },
      {
        key: 'unit_cost_base',
        header: 'Unit Cost',
        align: 'right',
        hideOnMobile: true,
        sortValue: (b) => Number(b.unit_cost_base),
        cell: (b) => <span className="tabular-nums">{b.unit_cost_base}</span>,
      },
      {
        key: 'quality_status',
        header: 'QC Status',
        sortValue: (b) => b.quality_status,
        cell: (b) => <StatusTag tone={qcTone(b.quality_status)} label={b.quality_status.replace(/_/g, ' ')} />,
      },
    ],
    [],
  );

  const whColumns = useMemo<DataColumn<WarehouseRow>[]>(
    () => [
      {
        key: 'code',
        header: 'Code',
        sortValue: (w) => w.code,
        cell: (w) => <span className="font-mono font-semibold">{w.code}</span>,
      },
      {
        key: 'name',
        header: 'Name',
        sortValue: (w) => w.name,
        cell: (w) => <span>{w.name}</span>,
      },
      {
        key: 'city',
        header: 'City',
        sortValue: (w) => w.city ?? '',
        cell: (w) => <span className="text-[var(--color-text-muted)]">{w.city || '—'}</span>,
      },
      {
        key: 'country_code',
        header: 'Country',
        sortValue: (w) => w.country_code,
        cell: (w) => <span className="font-mono">{w.country_code}</span>,
      },
    ],
    [],
  );

  const movementColumns = useMemo<DataColumn<MovementRow>[]>(
    () => [
      {
        key: 'movement_number',
        header: 'Movement #',
        sortValue: (m) => m.movement_number,
        cell: (m) => <span className="font-mono font-semibold">{m.movement_number}</span>,
      },
      {
        key: 'movement_type',
        header: 'Type',
        sortValue: (m) => m.movement_type,
        cell: (m) => <span className="capitalize">{m.movement_type.replace(/_/g, ' ')}</span>,
      },
      {
        key: 'internal_batch_number',
        header: 'Batch',
        hideOnMobile: true,
        cell: (m) => <span className="font-mono text-[var(--color-text-muted)]">{m.internal_batch_number || '—'}</span>,
      },
      {
        key: 'quantity',
        header: 'Qty',
        align: 'right',
        sortValue: (m) => Number(m.quantity),
        cell: (m) => <span className="tabular-nums">{m.quantity}</span>,
      },
      {
        key: 'total_cost_base',
        header: 'Total Cost',
        align: 'right',
        hideOnMobile: true,
        sortValue: (m) => Number(m.total_cost_base),
        cell: (m) => <span className="tabular-nums">{m.total_cost_base}</span>,
      },
      {
        key: 'running_qty_after',
        header: 'Balance After',
        align: 'right',
        sortValue: (m) => Number(m.running_qty_after),
        cell: (m) => <span className="tabular-nums font-semibold">{m.running_qty_after}</span>,
      },
    ],
    [],
  );

  const valuationColumns = useMemo<DataColumn<ValuationRow>[]>(
    () => [
      {
        key: 'product_name',
        header: 'Product',
        sortValue: (v) => v.product_name ?? '',
        cell: (v) => <span className="font-medium">{v.product_name || '—'}</span>,
      },
      {
        key: 'event_type',
        header: 'Event',
        sortValue: (v) => v.event_type,
        cell: (v) => <span className="capitalize">{v.event_type.replace(/_/g, ' ')}</span>,
      },
      {
        key: 'qty_delta',
        header: 'Qty Delta',
        align: 'right',
        sortValue: (v) => Number(v.qty_delta),
        cell: (v) => <span className="tabular-nums">{v.qty_delta}</span>,
      },
      {
        key: 'new_unit_cost',
        header: 'New Unit Cost',
        align: 'right',
        sortValue: (v) => Number(v.new_unit_cost),
        cell: (v) => <span className="tabular-nums">{v.new_unit_cost}</span>,
      },
      {
        key: 'cogs_amount',
        header: 'COGS',
        align: 'right',
        hideOnMobile: true,
        sortValue: (v) => Number(v.cogs_amount),
        cell: (v) => <span className="tabular-nums font-semibold">{v.cogs_amount}</span>,
      },
      {
        key: 'reason',
        header: 'Reason',
        hideOnMobile: true,
        cell: (v) => <span className="text-[var(--color-text-muted)]">{v.reason || '—'}</span>,
      },
    ],
    [],
  );

  return (
    <AppShell title="Warehouse, Batch Traceability & Valuation" breadcrumbs={[{ label: 'Inventory' }]}>
      <Head title="Inventory & Batches — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="Inventory"
          title="Warehouse & Batch Traceability"
          description="Track stock lots, godowns, immutable movements, and weighted-average valuation."
        />

        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-card)]">
          <Tabs
            options={tabOptions}
            value={activeTab}
            onChange={setActiveTab}
            ariaLabel="Inventory sections"
            className="w-full"
          />
        </div>

        {activeTab === 'batches' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={batches}
                columns={batchColumns}
                getRowKey={(b) => b.id}
                emptyState="No inventory batches received yet."
                mobileCard={(b) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        <p className="font-mono text-[14px] font-semibold">{b.internal_batch_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] truncate">
                          {b.product_name || '—'} · {b.warehouse_name || '—'}
                        </p>
                      </div>
                      <StatusTag tone={qcTone(b.quality_status)} label={b.quality_status.replace(/_/g, ' ')} />
                    </div>
                    <div className="flex items-center justify-between text-[12px] tabular-nums text-[var(--color-text-muted)]">
                      <span>Avail {b.available_qty} / Res {b.reserved_qty}</span>
                      <span className="font-semibold text-[var(--color-text)]">Cost {b.unit_cost_base}</span>
                    </div>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                batchForm.post('/inventory/batches');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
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
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={warehouses}
                columns={whColumns}
                getRowKey={(w) => w.id}
                emptyState="No warehouses added yet."
                mobileCard={(w) => (
                  <div className="flex items-center justify-between gap-2">
                    <div>
                      <p className="font-mono text-[14px] font-semibold">{w.code}</p>
                      <p className="text-[12.5px] text-[var(--color-text-muted)]">{w.name}</p>
                    </div>
                    <span className="font-mono text-[12px] text-[var(--color-text-muted)]">
                      {w.city ? `${w.city}, ` : ''}{w.country_code}
                    </span>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                whForm.post('/inventory/warehouses', { onSuccess: () => whForm.reset() });
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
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
          <DataTable
            rows={movements}
            columns={movementColumns}
            getRowKey={(m) => m.id}
            emptyState="No inventory movements recorded yet."
            mobileCard={(m) => (
              <div className="space-y-1.5">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <p className="font-mono text-[14px] font-semibold">{m.movement_number}</p>
                    <p className="text-[12px] text-[var(--color-text-muted)] capitalize">
                      {m.movement_type.replace(/_/g, ' ')} · {m.internal_batch_number || '—'}
                    </p>
                  </div>
                  <span className="tabular-nums font-semibold text-[13px]">{m.quantity}</span>
                </div>
                <div className="flex items-center justify-between text-[11.5px] tabular-nums text-[var(--color-text-muted)]">
                  <span>Cost {m.total_cost_base}</span>
                  <span>Balance {m.running_qty_after}</span>
                </div>
              </div>
            )}
          />
        ) : null}

        {activeTab === 'valuation' ? (
          <DataTable
            rows={valuationLogs}
            columns={valuationColumns}
            getRowKey={(v) => v.id}
            emptyState="No inventory valuation logs yet."
            mobileCard={(v) => (
              <div className="space-y-1.5">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <p className="text-[14px] font-semibold">{v.product_name || '—'}</p>
                    <p className="text-[12px] text-[var(--color-text-muted)] capitalize">{v.event_type.replace(/_/g, ' ')}</p>
                  </div>
                  <span className="tabular-nums font-semibold text-[13px]">{v.new_unit_cost}</span>
                </div>
                <div className="flex items-center justify-between text-[11.5px] tabular-nums text-[var(--color-text-muted)]">
                  <span>Delta {v.qty_delta}</span>
                  <span>COGS {v.cogs_amount}</span>
                </div>
              </div>
            )}
          />
        ) : null}
      </div>
    </AppShell>
  );
}
